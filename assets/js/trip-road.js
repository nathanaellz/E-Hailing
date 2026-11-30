/* Crab trip "road" progress (see includes/trip_road.php).
 * Not live tracking: a street seen from above works as a loading bar. The car drives along
 * the left lane and the red route line fills in behind it. Each run takes the given duration
 * (5 s) whatever the real distance, and it LOOPS while this part of the trip is in progress:
 *   to_pickup : start of the road -> pick-up bay
 *   to_dropoff: pick-up bay       -> drop-off bay (end of the road)
 * During the loop the progress only goes 0 -> 99%. It shows 100% (and stops) only when the stop
 * is really reached:
 *   - driver: pressing "Start trip" / "Complete trip" — the car glides to the stop, shows 100%,
 *     then the form is sent;
 *   - passenger: booking.js sees that the driver pressed it and sends "crab:road-finish".
 * Emergency (assets/js/emergency.js sends a "crab:sos" event on the card): the car stops where
 * it is, its hazard lights flash and an ambulance drives up behind it, arriving exactly when
 * the (pretend) help arrives.                                                                  */
(function () {
    'use strict';

    function ease(t) { return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2; }   // ease-in-out
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var HOLD = 600;       // ms the car waits at the stop before the next run of the loop
    var FADE = 220;       // ms to fade the car out (end of the run) and back in (start of the next)
    var FINISH = 700;     // ms for the car to glide to the stop when it is really reached
    var SUBMIT_DELAY = 600;   // ms the driver sees 100% before the form is sent

    document.querySelectorAll('[data-trip-road]').forEach(function (root) {
        var car = root.querySelector('[data-road-car]');
        var fill = root.querySelector('[data-road-progress]');
        var casing = root.querySelector('[data-road-casing]');
        var amb = root.querySelector('[data-ambulance]');
        var percent = root.querySelector('[data-road-percent]');
        var status = root.querySelector('[data-road-status]');
        var aria = root.querySelector('[data-road-aria]');
        if (!car || !fill) return;

        var startX = parseFloat(root.getAttribute('data-start-x'));
        var endX = parseFloat(root.getAttribute('data-end-x'));
        var laneY = parseFloat(root.getAttribute('data-lane-y'));
        var pickupAt = parseFloat(root.getAttribute('data-pickup-at')) || 0.3;
        var duration = Math.min(parseInt(root.getAttribute('data-duration'), 10) || 5000, 5000);   // never more than 5 s
        var toPickup = root.getAttribute('data-phase') === 'to_pickup';
        var from = toPickup ? 0 : pickupAt;
        var to = toPickup ? pickupAt : 1;
        var goingText = status.textContent;
        var carX = startX, carFrac = from;

        function xAt(frac) { return startX + (endX - startX) * Math.max(0, Math.min(1, frac)); }

        // Place the car at a position (0..1 along the whole road) and fill the route up to it
        function setPosition(frac) {
            carFrac = frac;
            carX = xAt(frac);
            car.setAttribute('transform', 'translate(' + carX.toFixed(1) + ' ' + laneY + ')');
            fill.setAttribute('x2', carX.toFixed(1));
            casing.setAttribute('x2', carX.toFixed(1));
        }

        // Progress of THIS part of the trip, 0..1 (shown as 0..100%)
        function setPercent(p) {
            var pct = Math.round(p * 100);
            percent.textContent = pct + '%';
            aria.setAttribute('aria-valuenow', pct);
        }

        /* ---------- The loop: 0 -> 99%, short stop, fade, again ---------- */
        var state = 'idle';       // 'loop' | 'stopped' (emergency / reduced motion) | 'finishing' | 'done'
        var raf = null, cycleStart = null;

        function loopFrame(now) {
            raf = null;
            if (state !== 'loop') return;
            if (cycleStart === null) cycleStart = now;
            var elapsed = now - cycleStart;
            if (elapsed >= duration + HOLD) {             // next run
                cycleStart = now;
                elapsed = 0;
                root.classList.remove('road-rewind');      // fade back in at the start
            } else if (elapsed >= duration + HOLD - FADE) {
                root.classList.add('road-rewind');         // fade out while waiting at the stop
            }
            var k = ease(Math.min(1, elapsed / duration));
            setPosition(from + (to - from) * k);
            setPercent(Math.min(0.99, k));                 // 100% only when the stop is really reached
            raf = requestAnimationFrame(loopFrame);
        }
        function startLoop() {
            if (reduceMotion) {                            // no movement: the car waits half-way
                state = 'stopped';
                setPosition(from + (to - from) / 2);
                setPercent(0.5);
                return;
            }
            state = 'loop';
            cycleStart = null;
            if (raf === null) raf = requestAnimationFrame(loopFrame);
        }
        function stopLoop() {
            if (raf !== null) { cancelAnimationFrame(raf); raf = null; }
            root.classList.remove('road-rewind');
        }

        /* ---------- Really reached the stop: glide there and show 100% ---------- */
        function finish(done) {
            if (state === 'finishing' || state === 'done') return;
            stopLoop();
            state = 'finishing';
            var startFrac = carFrac, startPct = (carFrac - from) / (to - from), t0 = null;
            function end() {
                state = 'done';
                setPosition(to);
                setPercent(1);
                status.textContent = root.getAttribute('data-done-text');
                root.classList.add('arrived');
                if (done) done();
            }
            if (reduceMotion || startFrac >= to) { end(); return; }
            requestAnimationFrame(function glide(now) {
                if (t0 === null) t0 = now;
                var k = ease(Math.min(1, (now - t0) / FINISH));
                setPosition(startFrac + (to - startFrac) * k);
                setPercent(startPct + (1 - startPct) * k);
                if (k < 1) requestAnimationFrame(glide); else end();
            });
        }
        root.addEventListener('crab:road-finish', function () { finish(); });

        // Driver: "Start trip" / "Complete trip" → show 100%, then send the form as it was pressed
        document.addEventListener('submit', function (e) {
            var btn = e.submitter, form = e.target;
            if (!btn || btn.name !== 'action' || (btn.value !== 'start' && btn.value !== 'complete')) return;
            if (!form.querySelector('[name="ride_id"]')) return;
            e.preventDefault();
            if (form.hasAttribute('data-road-sending')) return;   // double click
            form.setAttribute('data-road-sending', '');
            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = btn.name;
            field.value = btn.value;
            form.appendChild(field);
            form.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            finish(function () { setTimeout(function () { form.submit(); }, SUBMIT_DELAY); });
        });

        /* ---------- Emergency: the car stops, an ambulance drives up behind it ---------- */
        var sos = null, ambTimer = null;
        var AMB_START = -60, AMB_GAP = 74;   // starts off the left edge, stops this far behind the car's centre

        function placeAmbulance() {
            ambTimer = null;
            if (!sos) return;
            var left = Math.max(0, sos.left - (performance.now() - sos.at) / 1000);
            var p = 1 - left / sos.total;
            var target = Math.max(AMB_START, carX - AMB_GAP);
            var x = AMB_START + (target - AMB_START) * ease(Math.max(0, Math.min(1, p)));
            amb.setAttribute('transform', 'translate(' + x.toFixed(1) + ' ' + laneY + ')');
            root.classList.toggle('help-arrived', left <= 0);
            if (left > 0) ambTimer = reduceMotion ? setTimeout(placeAmbulance, 1000) : requestAnimationFrame(placeAmbulance);
        }
        function stopAmbulance() {
            if (ambTimer !== null) { reduceMotion ? clearTimeout(ambTimer) : cancelAnimationFrame(ambTimer); ambTimer = null; }
        }
        function stopForEmergency() {
            stopLoop();
            state = 'stopped';
            status.textContent = root.getAttribute('data-stopped-text');
        }

        // detail: null (no emergency) or {left: seconds until help arrives, total: seconds from call to arrival}
        root.addEventListener('crab:sos', function (e) {
            var d = e.detail;
            sos = d ? { left: d.left, total: Math.max(1, d.total), at: performance.now() } : null;
            root.classList.toggle('sos-on', !!sos);
            stopAmbulance();
            if (sos) {
                if (state === 'loop' || state === 'stopped') stopForEmergency();
                placeAmbulance();
            } else {
                root.classList.remove('help-arrived');
                if (state === 'stopped') { status.textContent = goingText; startLoop(); }
            }
        });

        /* ---------- Start ---------- */
        setPosition(from);
        setPercent(0);
        if (root.hasAttribute('data-sos-active')) {        // emergency already open: the car has stopped on the way
            setPosition(from + (to - from) / 2);
            setPercent(0.5);
            stopForEmergency();
        } else {
            startLoop();
        }
    });
})();
