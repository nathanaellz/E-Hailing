/* Crab admin — voucher form (admin/voucher_edit.php).
 *  - Percentage / RM switch: shows "%" or "RM" next to the amount, and the maximum-discount field only for %.
 *  - Availability: "Start now", quick durations (1 day … 3 months) and a readout of how long it runs.
 *  - "Generate" makes a random code; codes are upper-cased as you type.
 *  - Live preview with an example fare. Same maths as voucher_discount() in includes/vouchers.php.
 * The server checks everything again when saving.                                                  */
(function () {
    'use strict';
    var form = document.querySelector('[data-voucher-form]');
    if (!form) return;
    function f(name) { return form.querySelector('[data-v="' + name + '"]'); }
    function p(name) { return form.querySelector('[data-p="' + name + '"]'); }
    function money(n) { return 'RM ' + n.toFixed(2); }
    function num(el) { var v = parseFloat(el.value); return isNaN(v) ? null : v; }

    var code = f('code'), title = f('title'), value = f('value'), max = f('max'), min = f('min'), service = f('service');
    var start = f('start'), end = f('end'), example = form.querySelector('[data-example]');
    var readout = form.querySelector('[data-duration]');

    function type() { var r = form.querySelector('[data-v="type"]:checked'); return r ? r.value : 'percent'; }

    /* ---------- dates ---------- */
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function toLocal(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }
    function parse(el) { var d = el.value ? new Date(el.value) : null; return d && !isNaN(d) ? d : null; }
    function nice(d) {
        return d.toLocaleString('en-MY', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' });
    }
    function duration(ms) {
        var mins = Math.round(ms / 60000), d = Math.floor(mins / 1440), h = Math.floor((mins % 1440) / 60), m = mins % 60, out = [];
        if (d) out.push(d + ' day' + (d === 1 ? '' : 's'));
        if (h) out.push(h + ' hour' + (h === 1 ? '' : 's'));
        if (m && !d) out.push(m + ' min');
        return out.join(' ') || '0 min';
    }
    function showDuration() {
        var a = parse(start), b = parse(end);
        form.querySelectorAll('[data-days]').forEach(function (btn) {
            var on = a && b && Math.abs(b - a - btn.getAttribute('data-days') * 86400000) < 60000;
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        readout.classList.remove('is-bad');
        if (!a || !b) { readout.textContent = ''; return; }
        if (b <= a) { readout.textContent = 'The end must be after the start.'; readout.classList.add('is-bad'); return; }
        readout.innerHTML = '';
        readout.append('Available for ');
        var s = document.createElement('strong'); s.textContent = duration(b - a); readout.append(s);
        readout.append(' · ' + nice(a) + ' → ' + nice(b));
        var now = new Date();
        if (b <= now) readout.append(' (already ended)');
        else if (a > now) readout.append(' (starts in ' + duration(a - now) + ')');
    }
    form.querySelectorAll('[data-days]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var a = parse(start) || new Date();
            if (!start.value) start.value = toLocal(a);
            end.value = toLocal(new Date(a.getTime() + btn.getAttribute('data-days') * 86400000));
            showDuration();
        });
    });
    var nowBtn = form.querySelector('[data-start-now]');
    if (nowBtn) nowBtn.addEventListener('click', function () {
        var a = parse(start), b = parse(end), now = new Date();
        var keep = a && b && b > a ? b - a : 7 * 86400000;   // keep the same length
        start.value = toLocal(now);
        end.value = toLocal(new Date(now.getTime() + keep));
        showDuration();
    });
    start.addEventListener('input', showDuration);
    end.addEventListener('input', showDuration);

    /* ---------- code ---------- */
    code.addEventListener('input', function () {
        var pos = code.selectionStart;
        code.value = code.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        try { code.setSelectionRange(pos, pos); } catch (e) { /* ignore */ }
    });
    form.querySelector('[data-generate-code]').addEventListener('click', function () {
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', out = 'CRAB';   // no 0/O or 1/I mix-ups
        for (var i = 0; i < 6; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
        code.value = out;
        preview();
    });

    /* ---------- type, preview ---------- */
    function label() {
        var v = num(value);
        if (v === null) return '—';
        if (type() === 'percent') {
            var m = num(max);
            return (+v.toFixed(2)) + '% off' + (m ? ' (up to ' + money(m) + ')' : '');
        }
        return money(v) + ' off';
    }
    function preview() {
        var pct = type() === 'percent';
        form.querySelector('[data-affix-pre]').hidden = pct;
        form.querySelector('[data-affix-post]').hidden = !pct;
        form.querySelector('[data-percent-only]').hidden = !pct;

        p('label').textContent = label();
        p('title').textContent = title.value || 'Voucher title';
        p('code').textContent = code.value || 'CODE';
        var cond = [];
        if (num(min)) cond.push('Min. fare ' + money(num(min)));
        if (service.value) cond.push(service.options[service.selectedIndex].text);
        p('conditions').textContent = cond.length ? ' · ' + cond.join(' · ') : '';

        var fare = num(example), v = num(value), note = '';
        if (fare === null || v === null || fare <= 0) {
            p('discount').textContent = '—'; p('pays').textContent = '—'; p('note').textContent = '';
            return;
        }
        var d = 0;
        if (num(min) && fare < num(min)) note = 'Not valid on this fare — it needs at least ' + money(num(min)) + '.';
        else {
            d = pct ? Math.round(fare * v) / 100 : v;
            if (pct && num(max)) d = Math.min(d, num(max));
            d = Math.round(Math.min(d, fare) * 100) / 100;
            if (pct && num(max) && Math.round(fare * v) / 100 > num(max)) note = 'Capped at the maximum of ' + money(num(max)) + '.';
            if (d >= fare) note = 'This trip would be free for the passenger.';
        }
        p('discount').textContent = '−' + money(d);
        p('pays').textContent = money(fare - d);
        p('note').textContent = note;
    }
    form.addEventListener('input', preview);
    form.addEventListener('change', preview);
    preview();
    showDuration();
})();
