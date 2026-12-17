/* Crab ride booking: live fare estimates on the booking form, and auto-refresh while a trip is live.
 * The server re-checks and re-calculates everything, so this is only for display. */
(function () {
    'use strict';

    function money(n) { return 'RM ' + n.toFixed(2); }

    /* ---------- Booking form ---------- */
    var form = document.querySelector('[data-booking]');
    if (form) {
        var locations = JSON.parse(form.getAttribute('data-locations'));
        var fares = JSON.parse(form.getAttribute('data-fares'));
        var balance = parseFloat(form.getAttribute('data-balance')) || 0;

        function findPlace(name) {
            for (var state in locations) {
                if (locations[state][name]) return { state: state, lat: locations[state][name][0], lng: locations[state][name][1] };
            }
            return null;
        }
        // A trip point: from the map picker's hidden fields, or (fallback) the place list
        function point(field) {
            var lat = form.querySelector('[data-pp-value="' + field + '-lat"]');
            var lng = form.querySelector('[data-pp-value="' + field + '-lng"]');
            if (lat && lat.value !== '' && lng.value !== '') return { lat: parseFloat(lat.value), lng: parseFloat(lng.value) };
            var select = form.querySelector('[data-place="' + field + '"]');
            return select ? findPlace(select.value) : null;
        }
        // Same estimate as trip_distance_km() in includes/locations.php
        function distanceKm(a, b) {
            var d = Math.sqrt(Math.pow((a.lat - b.lat) * 111, 2) + Math.pow((a.lng - b.lng) * 111, 2)) * 1.3;
            return Math.max(1.5, Math.round(d * 100) / 100);
        }
        // Same estimate as trip_minutes() / trip_time() in includes/locations.php
        function tripMinutes(km) {
            return Math.round(5 + Math.min(km, 10) * 2.5 + Math.max(0, Math.min(km, 30) - 10) * 1.2 + Math.max(0, km - 30) * 0.65);
        }
        function tripTime(km) {
            var m = tripMinutes(km);
            return m < 60 ? m + ' min' : Math.floor(m / 60) + ' h' + (m % 60 ? ' ' + (m % 60) + ' min' : '');
        }
        function fare(type, km) {
            var f = fares[type], dist = Math.round(km * f.per_km * 100) / 100;
            return { base: f.base, distance: dist, total: Math.round((f.base + dist) * 100) / 100 };
        }
        function selectedType() {
            var r = form.querySelector('input[name="service_type"]:checked');
            return r ? r.value : 'car';
        }
        function setSum(key, text) { form.querySelector('[data-sum="' + key + '"]').textContent = text; }

        // Fallback list only: the destination can't be the pick-up itself (the server checks the rest: sea, distance)
        function limitDropoff() {
            var pickup = form.querySelector('[data-place="pickup"]'), dropoff = form.querySelector('[data-place="dropoff"]');
            if (!pickup || !dropoff) return;
            Array.prototype.forEach.call(dropoff.options, function (o) { o.disabled = o.value !== '' && o.value === pickup.value; });
            if (dropoff.value === pickup.value) dropoff.value = '';
        }

        /* ---------- Promo voucher (same rules as includes/vouchers.php; the server checks again) ---------- */
        var promoBox = form.querySelector('[data-promo]');
        var promo = null;   // the applied voucher {code, type, value, max, min_fare, service_type, label, …}
        // Discount on a fare for a ride type: {amount, problem}
        function promoDiscount(v, type, total) {
            if (v.service_type && v.service_type !== type) return { amount: 0, problem: v.code + ' is only for ' + fares[v.service_type].label + ' rides.' };
            if (total < v.min_fare) return { amount: 0, problem: v.code + ' needs a fare of at least ' + money(v.min_fare) + ' — this trip is ' + money(total) + '.' };
            var d = v.type === 'percent' ? Math.round(total * v.value) / 100 : v.value;
            if (v.type === 'percent' && v.max !== null) d = Math.min(d, v.max);
            return { amount: Math.round(Math.min(d, total) * 100) / 100, problem: null };
        }
        function promoSay(text, tone) {
            var msg = promoBox.querySelector('[data-promo-msg]');
            msg.textContent = text || '';
            msg.className = tone === 'bad' ? 'field-error' : 'promo-msg' + (tone ? ' is-' + tone : '');
            promoBox.querySelector('.field').classList.toggle('has-error', tone === 'bad');
        }

        function update() {
            limitDropoff();
            var a = point('pickup'), b = point('dropoff');
            var meta = form.querySelector('[data-trip-meta]');
            var warn = form.querySelector('[data-wallet-warning]');
            var discountRow = form.querySelector('[data-sum-row="discount"]');
            if (!a || !b) {
                Object.keys(fares).forEach(function (t) {
                    form.querySelector('[data-price="' + t + '"]').textContent = 'from ' + money(fares[t].base);
                });
                ['distance', 'time', 'base', 'per_km', 'total'].forEach(function (k) { setSum(k, '—'); });
                meta.textContent = 'Set your pick-up and destination to see prices';
                if (warn) warn.hidden = true;
                if (discountRow) discountRow.hidden = true;
                if (promo) promoSay(promo.code + ' applied — ' + promo.label + '. Set your trip to see your discount.', 'ok');
                return;
            }
            var km = distanceKm(a, b);
            Object.keys(fares).forEach(function (t) {
                var total = fare(t, km).total, d = promo ? promoDiscount(promo, t, total).amount : 0;
                var el = form.querySelector('[data-price="' + t + '"]');
                if (d > 0) el.innerHTML = '<s>' + money(total) + '</s> ' + money(total - d);   // money() is digits only
                else el.textContent = money(total);
            });
            var type = selectedType(), f = fare(type, km), time = 'about ' + tripTime(km);
            meta.textContent = km.toFixed(1) + ' km · ' + time;
            setSum('distance', km.toFixed(1) + ' km');
            setSum('time', time);
            setSum('base', money(f.base));
            setSum('per_km', money(f.distance) + ' (' + money(fares[type].per_km) + '/km)');
            var pay = f.total;
            if (promo) {
                var pd = promoDiscount(promo, type, f.total);
                pay = Math.round((f.total - pd.amount) * 100) / 100;
                if (pd.problem) promoSay(pd.problem, 'warn');
                else promoSay(promo.code + ' applied — you save ' + money(pd.amount) + ' on this trip.', 'ok');
                if (discountRow) {
                    discountRow.hidden = pd.amount <= 0;
                    setSum('code', promo.code);
                    setSum('discount', '−' + money(pd.amount));
                }
            } else if (discountRow) {
                discountRow.hidden = true;
            }
            setSum('total', money(pay));
            if (warn) warn.hidden = pay <= balance;
        }

        if (promoBox) {
            var offers = JSON.parse(promoBox.getAttribute('data-offers') || '[]');
            var pInput = promoBox.querySelector('[data-promo-input]');
            var pApply = promoBox.querySelector('[data-promo-apply]');
            var pRemove = promoBox.querySelector('[data-promo-remove]');
            var setPromo = function (v) {
                promo = v;
                pInput.value = v ? v.code : '';
                pInput.readOnly = !!v;
                pApply.hidden = !!v;
                pRemove.hidden = !v;
                promoBox.querySelectorAll('[data-promo-offer]').forEach(function (b) {
                    var on = !!v && b.getAttribute('data-promo-offer') === v.code;
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    b.querySelector('[data-promo-offer-state]').textContent = on ? 'Applied' : 'Use';
                });
                if (!v) promoSay('');
                update();
            };
            var apply = function () {
                var code = pInput.value.replace(/\s+/g, '').toUpperCase();
                if (!code) { promoSay('Enter a promo code.', 'bad'); return; }
                var known = offers.filter(function (o) { return o.code === code; })[0];
                if (known) { setPromo(known); return; }
                pApply.disabled = true;
                promoSay('Checking ' + code + '…');
                fetch(promoBox.getAttribute('data-check') + encodeURIComponent(code), { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (d) {
                        if (d && d.ok) setPromo(d.voucher);
                        else promoSay(d ? d.error : 'Couldn’t check the code right now — it will be checked when you book.', 'bad');
                    })
                    .catch(function () { promoSay('Couldn’t check the code right now — it will be checked when you book.', 'bad'); })
                    .then(function () { pApply.disabled = false; });
            };
            pApply.addEventListener('click', apply);
            pRemove.addEventListener('click', function () { setPromo(null); pInput.focus(); });
            pInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); if (!promo) apply(); }   // don't submit the booking
            });
            pInput.addEventListener('input', function () { if (!promo) promoSay(''); });
            promoBox.querySelectorAll('[data-promo-offer]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var code = b.getAttribute('data-promo-offer');
                    if (promo && promo.code === code) { setPromo(null); return; }
                    setPromo(offers.filter(function (o) { return o.code === code; })[0] || null);
                });
            });
            // A code kept from a failed booking: re-check it, unless the server already said why it can't be used
            var hadError = promoBox.querySelector('.field').classList.contains('has-error');
            if (pInput.value && !hadError) apply();
        }

        form.addEventListener('change', update);
        // Choosing a card in the dropdown also selects "Card"
        var cardSelect = form.querySelector('select[name="card_id"]');
        if (cardSelect) cardSelect.addEventListener('change', function () {
            form.querySelector('input[name="payment_method"][value="card"]').checked = true;
        });
        // Prevent double booking from a double click (but not when the submit was stopped, e.g. a missing pin)
        form.addEventListener('submit', function (e) {
            var btn = form.querySelector('.book-btn');
            setTimeout(function () {
                if (e.defaultPrevented) return;
                btn.disabled = true;
                btn.lastChild.textContent = ' Booking…';
            }, 0);
        });
        update();
    }

    /* ---------- Wallet page: quick amounts vs typed amount, card number spacing ---------- */
    var custom = document.querySelector('[data-custom-amount]');
    if (custom) {
        var chips = document.querySelectorAll('.amount-chips input');
        custom.addEventListener('input', function () {
            if (custom.value !== '') chips.forEach(function (c) { c.checked = false; });
        });
        chips.forEach(function (c) { c.addEventListener('change', function () { custom.value = ''; }); });
    }
    var cardNo = document.querySelector('[data-card-number]');
    if (cardNo) cardNo.addEventListener('input', function () {
        var digits = cardNo.value.replace(/\D/g, '').slice(0, 19);
        cardNo.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
    });
    var exp = document.querySelector('[data-card-expiry]');
    if (exp) exp.addEventListener('input', function () {
        var d = exp.value.replace(/\D/g, '').slice(0, 4);
        exp.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });

    /* ---------- Driver request list: reload every N seconds while visible ---------- */
    var auto = document.querySelector('[data-auto-refresh]');
    if (auto) {
        var secs = parseInt(auto.getAttribute('data-auto-refresh'), 10) || 10;
        setInterval(function () {
            var busy = document.activeElement && /^(SELECT|INPUT|TEXTAREA)$/.test(document.activeElement.tagName);
            if (!document.hidden && !busy) location.reload();
        }, secs * 1000);
    }

    /* ---------- Live trip: refresh when the status or driver changes ---------- */
    var live = document.querySelector('[data-live-trip]');
    if (live && window.fetch) {
        var status = live.getAttribute('data-status'), driver = live.getAttribute('data-driver');
        var check = function () {
            fetch(live.getAttribute('data-poll'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (!d || (d.status === status && String(d.driver) === driver)) return;
                    // An emergency call is on screen: emergency.js reloads the page when it's closed
                    if (document.querySelector('[data-sos-dialog][open]')) return;
                    // The driver pressed Start trip / Complete trip: let the trip road show 100% first
                    var road = document.querySelector('[data-trip-road]');
                    // (d.last is the trip on this page — after "Complete trip" there's no live trip any more)
                    var reached = (status === 'accepted' && (d.last === 'ongoing' || d.last === 'completed')) ||
                                  (status === 'ongoing' && d.last === 'completed');
                    if (road && reached) {
                        road.dispatchEvent(new CustomEvent('crab:road-finish'));
                        setTimeout(function () { location.reload(); }, 1600);
                    } else {
                        location.reload();
                    }
                    return true;
                })
                .catch(function () {})
                .then(function (reloading) { if (!reloading) setTimeout(check, document.hidden ? 15000 : 4000); });
        };
        setTimeout(check, 4000);
    }
})();
