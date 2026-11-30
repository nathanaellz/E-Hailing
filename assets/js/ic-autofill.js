/* Crab — fill in date of birth and gender from a MyKad number (driver sign-up, driver profile, admin edit).
 * A MyKad number is YYMMDD-PB-###G: the first 6 digits are the birth date, the last digit is odd for
 * male and even for female. Fields are only filled while empty or still holding a value filled in
 * from the IC, so nothing the person typed themselves is overwritten. The server checks they match. */
(function () {
    'use strict';

    // "900514-10-1283" → {dob: "1990-05-14", gender: "male"} or null
    function fromIc(raw) {
        var d = (raw || '').replace(/\D/g, '');
        if (d.length !== 12) return null;
        var yy = +d.slice(0, 2), mm = +d.slice(2, 4), dd = +d.slice(4, 6);
        var year = (yy <= new Date().getFullYear() % 100 ? 2000 : 1900) + yy;
        var date = new Date(year, mm - 1, dd);
        if (date.getFullYear() !== year || date.getMonth() !== mm - 1 || date.getDate() !== dd) return null;
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        return { dob: year + '-' + pad(mm) + '-' + pad(dd), gender: +d.slice(-1) % 2 ? 'male' : 'female' };
    }

    document.querySelectorAll('[data-ic]').forEach(function (ic) {
        var form = ic.form;
        if (!form) return;
        var dob = form.querySelector('[data-ic-dob]'), gender = form.querySelector('[data-ic-gender]');

        // Remember which values already came from the IC (so they follow it if the IC is corrected)
        var start = fromIc(ic.value);
        if (start && dob && dob.value === start.dob) dob.setAttribute('data-auto', start.dob);
        if (start && gender && gender.value === start.gender) gender.setAttribute('data-auto', start.gender);

        function fill() {
            var got = fromIc(ic.value);
            if (!got) return;
            [[dob, got.dob], [gender, got.gender]].forEach(function (pair) {
                var el = pair[0], val = pair[1];
                if (!el || !(el.value === '' || el.value === el.getAttribute('data-auto'))) return;
                el.value = val;
                el.setAttribute('data-auto', val);
            });
        }
        ic.addEventListener('input', fill);
        ic.addEventListener('change', fill);
        fill();
    });
})();
