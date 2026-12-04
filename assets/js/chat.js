/* Crab in-app chat: live updates (polling), send without reloading, Crab Assistant replies,
 * and reply / edit / delete on messages.
 *
 * Message bubbles are built on the server (chat_message_html in includes/chat.php, which escapes
 * everything) and inserted here, so the first render and live updates always look the same.
 * Without JavaScript the chat still works: the forms post normally and the page reloads. */
(function () {
    'use strict';
    var root = document.querySelector('[data-chat]');
    if (!root || !window.fetch) return;

    var log = root.querySelector('[data-chat-log]');
    var form = root.querySelector('[data-chat-form]');
    var input = root.querySelector('[data-chat-input]');
    var submitBtn = root.querySelector('[data-chat-submit]');
    var replyInput = root.querySelector('[data-reply-input]');
    var errorBox = root.querySelector('[data-chat-error]');
    var bar = root.querySelector('[data-compose-bar]');
    var seen = root.querySelector('[data-seen]');
    var csrf = form.querySelector('[name="csrf"]').value;
    var sendUrl = root.getAttribute('data-send');
    var lastId = parseInt(root.getAttribute('data-last'), 10) || 0;
    var otherRead = parseInt(root.getAttribute('data-other-read'), 10) || 0;
    var since = root.getAttribute('data-since') || '';
    var sending = false;
    var timer = null;
    var editingId = 0;          // the message being edited (0 = writing a new one)

    function nearBottom() { return log.scrollHeight - log.scrollTop - log.clientHeight < 120; }
    function scrollDown() { log.scrollTop = log.scrollHeight; }

    /* ---------- messages ---------- */
    function fromHtml(html) {
        var t = document.createElement('template');
        t.innerHTML = html.trim();          // server-built and escaped (chat_message_html)
        return t.content.firstElementChild;
    }
    // Insert a new message, or replace it if it's already on screen (edited / deleted)
    function put(item) {
        var el = fromHtml(item.html);
        var old = log.querySelector('.msg[data-id="' + item.id + '"]');
        if (old) { old.replaceWith(el); return el; }
        var empty = log.querySelector('[data-chat-empty]');
        if (empty) empty.remove();
        log.insertBefore(el, seen);
        if (item.id > lastId) lastId = item.id;
        retireOptions();
        return el;
    }
    // Only the newest message's assistant buttons can be used
    function retireOptions() {
        var all = log.querySelectorAll('.msg');
        var newest = all[all.length - 1];
        log.querySelectorAll('.msg-options:not(.used)').forEach(function (box) {
            if (box.closest('.msg') === newest) return;
            box.classList.add('used');
            box.querySelectorAll('form').forEach(function (f) {
                var span = document.createElement('span');
                span.className = 'chat-topic';
                span.setAttribute('aria-disabled', 'true');
                span.textContent = f.querySelector('button').textContent;
                f.replaceWith(span);
            });
        });
    }

    /* "Seen" belongs under my message only when it's the latest one in the conversation. */
    function myLastId() {
        var all = log.querySelectorAll('.msg');
        var last = all.length ? all[all.length - 1] : null;
        return last && last.classList.contains('mine') ? parseInt(last.getAttribute('data-id'), 10) : 0;
    }
    function updateSeen() {
        var mid = myLastId();
        seen.hidden = !(mid && otherRead >= mid);
    }

    function poll() {
        var stick = nearBottom();
        fetch(root.getAttribute('data-poll') + '&after=' + lastId + '&since=' + encodeURIComponent(since),
              { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                data.messages.forEach(put);
                data.changed.forEach(put);
                since = data.now || since;
                otherRead = data.otherRead;
                updateSeen();
                if (data.messages.length && stick) scrollDown();
            })
            .catch(function () { /* offline for a moment — try again next tick */ })
            .then(schedule);
    }
    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(poll, document.hidden ? 15000 : 3000);   // slow down in background tabs
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

    function showError(msg) {
        errorBox.textContent = msg || '';
        errorBox.hidden = !msg;
    }
    function post(body) {
        return fetch(sendUrl, { method: 'POST', body: body, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); });
    }

    /* ---------- Crab Assistant "typing…" ---------- */
    function typing() {
        var el = document.createElement('div');
        el.className = 'msg theirs role-bot typing';
        el.setAttribute('aria-label', 'Crab Assistant is typing');
        var b = document.createElement('div');
        b.className = 'msg-bubble';
        b.innerHTML = '<span class="typing-dots"><i></i><i></i><i></i></span>';
        el.appendChild(b);
        log.insertBefore(el, seen);
        scrollDown();
        return el;
    }

    /* ---------- sending ---------- */
    function send(body, fromComposer) {
        if (sending) return;
        sending = true;
        showError('');
        post(body)
            .then(function (res) {
                if (!res.ok) { showError(res.data.error || 'Message not sent. Please try again.'); return; }
                res.data.messages.forEach(put);
                if (fromComposer) { input.value = ''; autosize(); clearMode(); }
                updateSeen();
                scrollDown();
                if (res.data.bot && res.data.bot.length) {
                    // A short pause so the assistant's reply feels like a reply
                    var dots = typing();
                    var text = res.data.bot[0].html.replace(/<[^>]+>/g, '');
                    setTimeout(function () {
                        dots.remove();
                        res.data.bot.forEach(put);
                        updateSeen();
                        scrollDown();
                    }, Math.min(1600, 600 + text.length * 4));
                }
            })
            .catch(function () { showError('Message not sent — check your connection and try again.'); })
            .then(function () { sending = false; input.focus(); });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!input.value.trim()) { input.focus(); return; }
        if (editingId) { saveEdit(); return; }
        send(new FormData(form), true);
    });

    // The assistant's option buttons (added later, so listen on the log)
    log.addEventListener('submit', function (e) {
        var f = e.target.closest('[data-chat-option]');
        if (!f) return;
        e.preventDefault();
        send(new FormData(f), false);
    });

    /* ---------- reply / edit bar above the composer ---------- */
    function setMode(kind, msg) {
        bar.hidden = false;
        bar.className = 'chat-compose-bar ' + kind;
        bar.querySelector('[data-compose-label]').textContent = kind === 'edit' ? 'Editing message' : 'Replying to ' + msg.getAttribute('data-sender');
        bar.querySelector('[data-compose-snippet]').textContent = msg.getAttribute('data-snippet');
        input.focus();
    }
    function clearMode() {
        if (editingId) { input.value = ''; autosize(); }
        editingId = 0;
        replyInput.value = '';
        bar.hidden = true;
        submitBtn.lastElementChild.textContent = 'Send';
    }
    bar.querySelector('[data-compose-cancel]').addEventListener('click', function () { clearMode(); input.focus(); });

    function startReply(msg) {
        if (editingId) clearMode();
        replyInput.value = msg.getAttribute('data-id');
        setMode('reply', msg);
    }
    function startEdit(msg) {
        replyInput.value = '';
        editingId = parseInt(msg.getAttribute('data-id'), 10);
        input.value = msg.getAttribute('data-body') || '';
        autosize();
        setMode('edit', msg);
        submitBtn.lastElementChild.textContent = 'Save';
        input.setSelectionRange(input.value.length, input.value.length);
    }
    function saveEdit() {
        if (sending) return;
        sending = true;
        showError('');
        var body = new FormData();
        body.append('csrf', csrf); body.append('action', 'edit'); body.append('id', editingId); body.append('body', input.value);
        post(body)
            .then(function (res) {
                if (!res.ok) { showError(res.data.error || 'Couldn’t save the change.'); return; }
                put(res.data.message);
                clearMode();
            })
            .catch(function () { showError('Couldn’t save — check your connection and try again.'); })
            .then(function () { sending = false; input.focus(); });
    }
    function remove(msg) {
        if (!window.confirm('Delete this message? It will show as “This message was deleted” for everyone in the chat.')) return;
        var body = new FormData();
        body.append('csrf', csrf); body.append('action', 'delete'); body.append('id', msg.getAttribute('data-id'));
        post(body)
            .then(function (res) {
                if (!res.ok) { showError(res.data.error || 'Couldn’t delete the message.'); return; }
                if (editingId === parseInt(msg.getAttribute('data-id'), 10) || replyInput.value === msg.getAttribute('data-id')) clearMode();
                put(res.data.message);
            })
            .catch(function () { showError('Couldn’t delete — check your connection and try again.'); });
    }

    /* ---------- the ⋯ menu on each message ---------- */
    var menu = document.createElement('div');
    menu.className = 'msg-menu';
    menu.setAttribute('role', 'menu');
    menu.hidden = true;
    root.appendChild(menu);
    var menuFor = null;

    function openMenu(btn) {
        var msg = btn.closest('.msg');
        menuFor = msg;
        menu.textContent = '';
        var items = [];
        if (msg.hasAttribute('data-can-reply')) items.push(['Reply', 'reply']);
        var until = parseInt(msg.getAttribute('data-edit-until'), 10) || 0;
        if (msg.hasAttribute('data-can-edit') && Date.now() / 1000 < until) items.push(['Edit', 'edit']);
        if (msg.hasAttribute('data-can-delete')) items.push(['Delete', 'delete']);
        items.forEach(function (it) {
            var b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('role', 'menuitem');
            b.setAttribute('data-do', it[1]);
            b.textContent = it[0];
            if (it[1] === 'delete') b.className = 'danger';
            menu.appendChild(b);
        });
        menu.hidden = false;
        var r = btn.getBoundingClientRect(), box = root.getBoundingClientRect();
        var left = r.left - box.left + (msg.classList.contains('mine') ? -menu.offsetWidth + r.width : 0);
        menu.style.left = Math.max(8, Math.min(left, box.width - menu.offsetWidth - 8)) + 'px';
        var top = r.bottom - box.top + 4;
        if (top + menu.offsetHeight > box.height - 8) top = r.top - box.top - menu.offsetHeight - 4;   // open upwards near the bottom
        menu.style.top = top + 'px';
        btn.setAttribute('aria-expanded', 'true');
        menu.querySelector('button').focus();
    }
    function closeMenu() {
        if (menu.hidden) return;
        menu.hidden = true;
        var btn = menuFor && menuFor.querySelector('[data-msg-menu]');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        menuFor = null;
    }
    log.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-msg-menu]');
        if (btn) { e.stopPropagation(); if (!menu.hidden && menuFor === btn.closest('.msg')) closeMenu(); else openMenu(btn); return; }
        var jump = e.target.closest('[data-jump]');
        if (jump) {                                   // tap a quote: go to the original message
            e.preventDefault();
            var target = log.querySelector('.msg[data-id="' + jump.getAttribute('data-jump') + '"]');
            if (target) {
                target.scrollIntoView({ block: 'center', behavior: 'smooth' });
                target.classList.remove('flash'); void target.offsetWidth; target.classList.add('flash');
            }
        }
    });
    menu.addEventListener('click', function (e) {
        var b = e.target.closest('[data-do]');
        if (!b || !menuFor) return;
        var msg = menuFor, what = b.getAttribute('data-do');
        closeMenu();
        if (what === 'reply') startReply(msg);
        else if (what === 'edit') startEdit(msg);
        else remove(msg);
    });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) closeMenu(); });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (!menu.hidden) { closeMenu(); return; }
        if (!bar.hidden) clearMode();
    });
    // Close when the person scrolls the messages (not on scrolls caused by focusing the menu)
    log.addEventListener('wheel', closeMenu, { passive: true });
    log.addEventListener('touchmove', closeMenu, { passive: true });

    /* Enter sends, Shift+Enter makes a new line */
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
        }
    });

    /* Grow the box with the text (up to ~6 lines) */
    function autosize() {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 160) + 'px';
    }
    input.addEventListener('input', autosize);

    autosize();
    updateSeen();
    scrollDown();
    schedule();
})();
