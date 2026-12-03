/* "Drivers by state" map on the admin dashboard (includes/state_map.php).
 *  - Approved / Online now / All drivers: recolours the states, updates the badges and re-sorts the list.
 *  - Hovering or focusing a state (or its row in the list) highlights both and shows a tooltip.
 * Names come from the page's data attributes and are inserted with textContent. */
(function () {
    'use strict';
    document.querySelectorAll('[data-state-map]').forEach(function (card) {
        var tip = card.querySelector('.tooltip');
        var svg = card.querySelector('.sm-svg');
        var group = card.querySelector('.sm-states');
        var list = card.querySelector('.sm-list');
        var summary = card.querySelector('[data-sm-summary]');
        var tabs = card.querySelectorAll('[data-metric]');
        var links = card.querySelectorAll('.sm-link');
        var metric = card.getAttribute('data-metric') || 'approved';
        // One outline drawn on top of every state (moving the hovered state itself would re-fire pointer events)
        var outline = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        outline.setAttribute('class', 'sm-outline');
        group.parentNode.insertBefore(outline, group.nextSibling);

        function bin(n) { return n <= 0 ? 0 : n === 1 ? 1 : n === 2 ? 2 : n <= 4 ? 3 : 4; }
        function count(el, m) { return parseInt(el.getAttribute('data-' + (m || metric)), 10) || 0; }
        function phrase(n) {
            var tab = card.querySelector('[data-metric="' + metric + '"][data-one]');
            return n + ' ' + (n === 1 ? tab.getAttribute('data-one') : tab.getAttribute('data-many'));
        }
        function setBin(el, b) { el.setAttribute('class', el.getAttribute('class').replace(/\bb\d\b/, 'b' + b)); }
        function linkFor(state) { return group.querySelector('.sm-link[data-state="' + state + '"]'); }
        function rowFor(state) { return list.querySelector('li[data-state="' + state + '"]'); }

        /* ---------- switch what's counted ---------- */
        function render() {
            var withDrivers = 0;
            links.forEach(function (a) {
                var n = count(a), state = a.getAttribute('data-state');
                if (n > 0) withDrivers++;
                setBin(a.querySelector('path'), bin(n));
                a.setAttribute('aria-label', a.getAttribute('data-name') + ': ' + phrase(n));
                var badge = svg.querySelector('.sm-badge[data-for="' + state + '"]');
                badge.toggleAttribute('hidden', n === 0);
                // Same width rule as state_map_badge_width() in includes/state_map.php
                var rect = badge.querySelector('rect'), text = badge.querySelector('text'), name = badge.getAttribute('data-name') || '';
                var w = Math.round((name.length * 8.4 + String(n).length * 9.5 + (name ? 24 : 18)) * 10) / 10, x = parseFloat(text.getAttribute('x'));
                rect.setAttribute('x', x - w / 2); rect.setAttribute('width', w);
                badge.querySelector('.sm-num').textContent = n;
                var row = rowFor(state);
                row.querySelector('.sm-value').textContent = n;
                setBin(row.querySelector('.sm-swatch'), bin(n));
            });
            // Re-sort the list: most drivers first, then A–Z
            Array.prototype.slice.call(list.children).sort(function (a, b) {
                var na = count(linkFor(a.getAttribute('data-state'))), nb = count(linkFor(b.getAttribute('data-state')));
                return nb - na || a.textContent.localeCompare(b.textContent);
            }).forEach(function (li) { list.appendChild(li); });
            var many = card.querySelector('[data-metric="' + metric + '"][data-many]').getAttribute('data-many');
            summary.textContent = withDrivers + ' of ' + links.length + ' states & territories have ' + many;
        }
        tabs.forEach(function (b) {
            b.addEventListener('click', function () {
                metric = b.getAttribute('data-metric');
                tabs.forEach(function (t) { t.setAttribute('aria-selected', t === b ? 'true' : 'false'); });
                render();
            });
        });

        /* ---------- hover / focus: highlight the state and its row, show the tooltip ---------- */
        function show(state, anchorEl) {
            hide();
            var a = linkFor(state);
            if (!a) return;
            outline.setAttribute('d', a.querySelector('path').getAttribute('d'));
            outline.classList.add('on');
            a.classList.add('on');
            var row = rowFor(state); if (row) row.classList.add('on');
            card.classList.add('sm-hovering');

            var n = count(a);
            tip.textContent = '';
            var strong = document.createElement('strong'); strong.textContent = phrase(n);
            tip.appendChild(strong);
            tip.appendChild(document.createTextNode(a.getAttribute('data-name')));
            var detail = document.createElement('span'); detail.className = 'tip-sub';
            detail.textContent = count(a, 'approved') + ' approved · ' + count(a, 'online') + ' online · ' + count(a, 'pending') + ' pending';
            tip.appendChild(detail);

            var box = (anchorEl || a).getBoundingClientRect(), cardBox = card.getBoundingClientRect();
            tip.style.left = (box.left + box.width / 2 - cardBox.left) + 'px';
            tip.style.top = (box.top - cardBox.top - 6) + 'px';
            tip.hidden = false;
        }
        function hide() {
            card.querySelectorAll('.on').forEach(function (el) { el.classList.remove('on'); });
            card.classList.remove('sm-hovering');
            tip.hidden = true;
        }
        links.forEach(function (a) {
            var state = a.getAttribute('data-state');
            a.addEventListener('pointerenter', function () { show(state, a.querySelector('path')); });
            a.addEventListener('pointerleave', hide);
            a.addEventListener('focus', function () { show(state, a.querySelector('path')); });
            a.addEventListener('blur', hide);
        });
        list.querySelectorAll('li').forEach(function (li) {
            var state = li.getAttribute('data-state');
            var map = function () { show(state, linkFor(state).querySelector('path')); };
            li.addEventListener('pointerenter', map);
            li.addEventListener('pointerleave', hide);
            li.querySelector('a').addEventListener('focus', map);
            li.querySelector('a').addEventListener('blur', hide);
        });
    });
})();
