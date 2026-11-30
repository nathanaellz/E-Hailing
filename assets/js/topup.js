/* Crab wallet top-up (SIMULATED payments) — see includes/topups.php.
 *  Wallet page  (passenger/wallet.php): show only the fields for the chosen way to pay,
 *               put the amount on the "Proceed to payment" button, space out the account number.
 *  Payment page (passenger/topup.php):  session countdown, the "SMS" with the code sliding in,
 *               resend cooldown, a "Processing…" screen when confirming, and the return to Crab.
 * Everything still works without JavaScript; the server checks it all again.                    */
(function () {
    'use strict';

    /* ---------- Wallet page: the top-up form ---------- */
    var form = document.querySelector('[data-topup-form]');
    if (form) {
        var methods = form.querySelectorAll('[data-topup-method]');
        var panels = form.querySelectorAll('[data-topup-panel]');
        var total = form.querySelector('[data-topup-total]');
        var custom = form.querySelector('[data-custom-amount]');

        var showPanel = function () {
            var on = form.querySelector('[data-topup-method]:checked');
            panels.forEach(function (p) { p.hidden = !on || p.getAttribute('data-topup-panel') !== on.value; });
        };
        var showTotal = function () {
            var chip = form.querySelector('.amount-chips input:checked');
            var v = custom && custom.value !== '' ? parseFloat(custom.value) : (chip ? parseFloat(chip.value) : NaN);
            total.textContent = isNaN(v) || v <= 0 ? '' : ' · RM ' + v.toFixed(2);
        };
        methods.forEach(function (m) { m.addEventListener('change', showPanel); });
        form.addEventListener('input', showTotal);
        form.addEventListener('change', showTotal);
        showPanel();
        showTotal();

        var acct = form.querySelector('[data-account-number]');
        if (acct) acct.addEventListener('input', function () {
            var d = acct.value.replace(/\D/g, '').slice(0, 16);
            acct.value = d.replace(/(\d{4})(?=\d)/g, '$1 ');
        });
    }

    /* ---------- Payment page ---------- */
    // Session countdown: when it runs out, reload to show "expired"
    var timer = document.querySelector('[data-gw-timer]');
    if (timer) {
        var left = parseInt(timer.getAttribute('data-seconds'), 10) || 0, label = timer.querySelector('strong');
        var endAt = Date.now() + left * 1000;
        var tick = function () {
            var s = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
            label.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
            timer.classList.toggle('is-low', s <= 60);
            if (s <= 0) { location.reload(); return; }
            setTimeout(tick, 500);
        };
        tick();
    }

    // The "SMS" with the code slides in a moment after the page opens, like a real text message
    var sms = document.querySelector('[data-gw-sms]');
    if (sms) {
        setTimeout(function () { sms.classList.add('is-shown'); }, 1200);
        sms.querySelector('[data-gw-sms-close]').addEventListener('click', function () { sms.classList.remove('is-shown'); });
    }

    var code = document.querySelector('[data-gw-code]');
    if (code) code.addEventListener('input', function () { code.value = code.value.replace(/\D/g, '').slice(0, 6); });

    // "Resend" waits for the cooldown
    var resend = document.querySelector('[data-gw-resend]');
    if (resend) {
        var readyAt = Date.now() + Math.max(0, parseInt(resend.getAttribute('data-sent-at'), 10) + parseInt(resend.getAttribute('data-cooldown'), 10)
                                               - parseInt(resend.getAttribute('data-now'), 10)) * 1000;
        var text = resend.textContent;
        var cool = function () {
            var s = Math.ceil((readyAt - Date.now()) / 1000);
            resend.disabled = s > 0;
            resend.textContent = s > 0 ? text + ' in ' + s + 's' : text;
            if (s > 0) setTimeout(cool, 500);
        };
        cool();
    }

    // Confirm: show "Processing your payment…" for a moment, then send the form as pressed
    var gwForm = document.querySelector('[data-gw-form]');
    var processing = document.querySelector('[data-gw-processing]');
    if (gwForm && processing) {
        gwForm.addEventListener('submit', function (e) {
            var btn = e.submitter;
            if (!btn || btn.value !== 'confirm' || !/^\d{6}$/.test(code.value)) return;   // let the server explain
            e.preventDefault();
            if (gwForm.hasAttribute('data-sending')) return;
            gwForm.setAttribute('data-sending', '');
            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'action';
            field.value = 'confirm';
            gwForm.appendChild(field);
            processing.hidden = false;
            if (sms) sms.classList.remove('is-shown');
            setTimeout(function () { gwForm.submit(); }, 1500);
        });
    }

    // After a successful payment: back to Crab automatically, like a real payment page
    var back = document.querySelector('[data-gw-return]'), count = document.querySelector('[data-gw-countdown]');
    if (back && count) {
        var n = parseInt(count.textContent, 10) || 8;
        var stop = false;
        document.addEventListener('click', function (e) { if (e.target !== back) stop = true; });
        var down = function () {
            if (stop) { document.querySelector('[data-gw-return-note]').hidden = true; return; }
            if (n <= 0) { location.href = back.href; return; }
            count.textContent = n--;
            setTimeout(down, 1000);
        };
        down();
    }
})();
