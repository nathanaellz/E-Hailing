/* Crab map picker for the booking page (passenger/book.php).
 *
 *  - Drag the map; the pin stays in the middle and lifts up a little while the map moves.
 *  - When the map stops, the address under the pin is looked up (OpenStreetMap Nominatim).
 *  - "Set pick-up here" / "Set destination here" saves the point into hidden form fields.
 *  - Search: instant matches from Crab's place list + OpenStreetMap search on Enter / Search.
 *  - "Use my current location": the browser's location (with permission) becomes the pick-up.
 *  - Saved places (Home, Work …): one tap sets the destination. Places saved without map
 *    coordinates are looked up by their address, and the pin is left for the passenger to check.
 *
 * Crab works anywhere in Malaysia. The state of a point comes from the nearest town in the list
 * from includes/states.php (same rules as the server). Trips can cross state borders but not the sea,
 * and are at most MAX_TRIP_KM. The server re-checks everything (state, route, distance, fare).
 * If Leaflet can't load, the page keeps the plain list of places (the fallback).          */
(function () {
    'use strict';
    var root = document.querySelector('[data-place-picker]');
    if (!root) return;
    if (!window.L) return;   // map library didn't load: keep the fallback lists

    var form = root.closest('form');
    var GEO = JSON.parse(root.getAttribute('data-geo'));   // {states, towns, maxTown, maxTrip} from states_for_js()
    var STATES = GEO.states;
    var PLACES = JSON.parse(root.getAttribute('data-places'));
    var NOMINATIM = 'https://nominatim.openstreetmap.org';
    var FIELDS = ['pickup', 'dropoff'];
    var WORD = { pickup: 'pick-up', dropoff: 'destination' };

    var $ = function (sel) { return root.querySelector(sel); };
    var mapEl = $('[data-pp-map]'), pin = $('[data-pp-pin]'), sheetAddr = $('[data-pp-address]'),
        sheetNote = $('[data-pp-note]'), confirmBtn = $('[data-pp-confirm]');

    // Show the map, drop the fallback lists so they are not submitted
    $('[data-pp-mapwrap]').hidden = false;
    var fallback = $('[data-pp-fallback]');
    if (fallback) fallback.remove();

    /* ---------- helpers ---------- */
    function km(aLat, aLng, bLat, bLng) { return Math.sqrt(Math.pow((aLat - bLat) * 111, 2) + Math.pow((aLng - bLng) * 111, 2)); }
    // Same as geo_km() / nearest_state_town() in includes/states.php
    function geoKm(aLat, aLng, bLat, bLng) {
        var dy = (aLat - bLat) * 111, dx = (aLng - bLng) * 111 * Math.cos((aLat + bLat) / 2 * Math.PI / 180);
        return Math.sqrt(dx * dx + dy * dy);
    }
    var townCache = {};
    function townFor(lat, lng) {   // {state, land} of the nearest town, or null (outside Malaysia / too remote)
        var key = lat.toFixed(4) + ',' + lng.toFixed(4);
        if (key in townCache) return townCache[key];
        var best = null, bestKm = GEO.maxTown;
        GEO.towns.forEach(function (t) {
            var d = geoKm(lat, lng, t[1], t[2]);
            if (d < bestKm) { bestKm = d; best = t; }
        });
        var out = best && best[0] ? { state: best[0], land: best[3] || STATES[best[0]].land } : null;
        return (townCache[key] = out);
    }
    function stateFor(lat, lng) { var t = townFor(lat, lng); return t ? t.state : null; }
    // Why a trip between two points can't be booked, or null (same as trip_route_problem() in includes/booking.php)
    function routeProblem(a, b) {
        var ta = townFor(a.lat, a.lng), tb = townFor(b.lat, b.lng);
        if (!ta || !tb) return null;
        if (ta.land !== tb.land) return 'across the sea';
        if (Math.max(1.5, km(a.lat, a.lng, b.lat, b.lng) * 1.3) > GEO.maxTrip) return 'too far';
        return null;
    }
    var OUTSIDE = 'Crab only operates in Malaysia — move the pin to a place in Malaysia.';
    function input(field, part) { return root.querySelector('[data-pp-value="' + field + '-' + part + '"]'); }
    function getPoint(field) {
        var lat = parseFloat(input(field, 'lat').value), lng = parseFloat(input(field, 'lng').value);
        return isNaN(lat) || isNaN(lng) ? null : { lat: lat, lng: lng, address: input(field, 'address').value };
    }
    function setPoint(field, p) {
        input(field, 'lat').value = p ? p.lat.toFixed(7) : '';
        input(field, 'lng').value = p ? p.lng.toFixed(7) : '';
        input(field, 'address').value = p ? p.address : '';
        var label = root.querySelector('[data-pp-label="' + field + '"]');
        label.textContent = p ? p.address : 'Choose on the map';
        label.classList.toggle('muted', !p);
        var err = root.querySelector('[data-pp-error="' + field + '"]');
        if (err && p) err.hidden = true;
        drawMarkers();
        refreshChips();
        form.dispatchEvent(new Event('change', { bubbles: true }));   // updates the prices (booking.js)
    }
    function nearestPlace(lat, lng) {
        var best = null, bestKm = 0.6;   // only call it "near X" when within 600 m
        for (var c in PLACES) for (var name in PLACES[c]) {
            var d = km(lat, lng, PLACES[c][name][0], PLACES[c][name][1]);
            if (d < bestKm) { bestKm = d; best = name; }
        }
        return best;
    }

    /* ---------- map ---------- */
    var start = getPoint('pickup') || getPoint('dropoff');
    var home = STATES[root.getAttribute('data-default-state')] || STATES.kuala_lumpur;
    var map = L.map(mapEl, { zoomControl: true, attributionControl: true })
        .setView(start ? [start.lat, start.lng] : [home.lat, home.lng], start ? 16 : home.zoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
    }).addTo(map);

    var active = getPoint('pickup') && !getPoint('dropoff') ? 'dropoff' : 'pickup';
    var markers = {};
    function drawMarkers() {
        FIELDS.forEach(function (f) {
            if (markers[f]) { map.removeLayer(markers[f]); markers[f] = null; }
            var p = getPoint(f);
            if (!p || f === active) return;   // the one being edited is shown by the centre pin
            markers[f] = L.marker([p.lat, p.lng], {
                icon: L.divIcon({ className: 'pp-marker pp-marker-' + f, html: '<span></span>', iconSize: [18, 18], iconAnchor: [9, 9] }),
                keyboard: false, interactive: false
            }).addTo(map);
        });
    }

    // quiet: just switch which point the centre pin edits (the caller moves the map itself)
    function setActive(field, fly, quiet) {
        active = field;
        root.querySelectorAll('[data-pp-tab]').forEach(function (b) {
            var on = b.getAttribute('data-pp-tab') === field;
            b.classList.toggle('active', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        pin.className = 'pp-pin pp-pin-' + field;
        confirmBtn.textContent = 'Set ' + WORD[field] + ' here';
        drawMarkers();
        if (quiet) return;
        var p = getPoint(field);
        if (fly && p) map.setView([p.lat, p.lng], Math.max(map.getZoom(), 16));
        else lookupCentre();
    }

    /* ---------- the pin lifts while the map moves ---------- */
    map.on('movestart', function () {
        pin.classList.add('lifting');
        confirmBtn.disabled = true;
        sheetAddr.textContent = 'Release to set the pin…';
        sheetNote.textContent = '';
    });
    map.on('moveend', function () {
        pin.classList.remove('lifting');
        lookupCentre();
    });

    /* ---------- address under the pin (reverse geocoding, polite + cached) ---------- */
    var current = null;           // {lat, lng, address, state}
    var pendingLabel = null;      // set when the user picked a search result: use its name, no lookup needed
    var cache = {}, lastRequest = 0, lookupTimer = null, lookupSeq = 0;

    function labelFrom(r) {
        var a = r.address || {}, parts = [];
        [r.name, [a.house_number, a.road].filter(Boolean).join(' '), a.suburb || a.neighbourhood || a.quarter || a.village,
         a.city || a.town || a.municipality || a.county || a.state].forEach(function (x) {
            if (x && parts.indexOf(x) === -1) parts.push(x);
        });
        return parts.length ? parts.join(', ') : (r.display_name || '');
    }

    function showCurrent() {
        var otherField = active === 'pickup' ? 'dropoff' : 'pickup', other = getPoint(otherField);
        var route = other && current.state ? routeProblem(current, other) : null;
        sheetAddr.textContent = current.address;
        if (!current.state) {
            sheetNote.textContent = OUTSIDE;
            confirmBtn.disabled = true;
        } else if (route === 'across the sea') {
            sheetNote.textContent = 'Your ' + WORD[otherField] + ' is across the sea from here, so it can’t be reached by car.';
            confirmBtn.disabled = true;
        } else if (route === 'too far') {
            sheetNote.textContent = 'Too far from your ' + WORD[otherField] + ' — Crab trips can be up to ' + GEO.maxTrip + ' km.';
            confirmBtn.disabled = true;
        } else {
            sheetNote.textContent = STATES[current.state].label;
            confirmBtn.disabled = false;
        }
    }

    function lookupCentre() {
        var c = map.getCenter(), lat = c.lat, lng = c.lng;
        var state = stateFor(lat, lng);
        var near = nearestPlace(lat, lng);
        var fallbackLabel = near ? 'Near ' + near : 'Pinned location (' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ')';
        current = { lat: lat, lng: lng, state: state, address: pendingLabel || fallbackLabel };
        if (pendingLabel) { pendingLabel = null; showCurrent(); return; }
        showCurrent();
        if (!state) return;   // no need to look up addresses outside Malaysia

        var key = lat.toFixed(4) + ',' + lng.toFixed(4);   // ~10 m
        if (cache[key]) { current.address = cache[key]; showCurrent(); return; }

        sheetAddr.textContent = 'Finding the address…';
        confirmBtn.disabled = true;   // wait for the address (max ~6 s, then the fallback label is used)
        clearTimeout(lookupTimer);
        var seq = ++lookupSeq;
        var wait = Math.max(500, 1100 - (Date.now() - lastRequest));   // at most ~1 request per second
        lookupTimer = setTimeout(function () {
            lastRequest = Math.max(lastRequest, Date.now());
            var ctrl = window.AbortController ? new AbortController() : null;
            if (ctrl) setTimeout(function () { ctrl.abort(); }, 6000);
            fetch(NOMINATIM + '/reverse?format=jsonv2&zoom=18&addressdetails=1&accept-language=en&lat=' + lat + '&lon=' + lng, ctrl ? { signal: ctrl.signal } : {})
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (r) {
                    if (seq !== lookupSeq) return;          // the map moved again meanwhile
                    var label = r && !r.error ? labelFrom(r) : '';
                    if (label) cache[key] = label;
                    current.address = label || fallbackLabel;
                    showCurrent();
                })
                .catch(function () { if (seq === lookupSeq) { current.address = fallbackLabel; showCurrent(); } });
        }, wait);
    }

    /* ---------- buttons ---------- */
    confirmBtn.addEventListener('click', function () {
        if (!current || confirmBtn.disabled) return;
        var field = active;
        setPoint(field, { lat: current.lat, lng: current.lng, address: current.address.slice(0, 255) });
        var other = field === 'pickup' ? 'dropoff' : 'pickup';
        if (!getPoint(other)) setActive(other, false);   // next: set the other one
        else {
            sheetNote.textContent = (field === 'pickup' ? 'Pick-up' : 'Destination') + ' set ✓';
            drawMarkers();
        }
    });

    root.querySelectorAll('[data-pp-tab]').forEach(function (b) {
        b.addEventListener('click', function () { setActive(b.getAttribute('data-pp-tab'), true); });
    });

    $('[data-pp-swap]').addEventListener('click', function () {
        var a = getPoint('pickup'), b = getPoint('dropoff');
        setPoint('pickup', b);
        setPoint('dropoff', a);
        setActive(active, true);
    });

    /* ---------- search ---------- */
    var box = $('[data-pp-search-box]'), q = $('[data-pp-search-input]'), list = $('[data-pp-results]');
    $('[data-pp-search-open]').addEventListener('click', function () {
        box.hidden = !box.hidden;
        if (!box.hidden) { q.focus(); showLocal(); }
    });
    $('[data-pp-search-close]').addEventListener('click', function () { box.hidden = true; });

    function resultItem(label, sub, lat, lng, ok) {
        var li = document.createElement('li');
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.disabled = !ok;
        var strong = document.createElement('strong'); strong.textContent = label;
        var small = document.createElement('small'); small.textContent = ok ? sub : sub + ' · outside Malaysia';
        btn.appendChild(strong); btn.appendChild(small);
        btn.addEventListener('click', function () {
            box.hidden = true;
            pendingLabel = label;   // use the result's own name — no address lookup needed
            var moved = false, onStart = function () { moved = true; };
            map.once('movestart', onStart);
            map.setView([lat, lng], 17);   // may move instantly (long jumps) or animate; either way 'moveend' runs lookupCentre
            if (!moved) { map.off('movestart', onStart); lookupCentre(); }   // already there: nothing will move
        });
        li.appendChild(btn);
        return li;
    }
    function message(text) {
        var li = document.createElement('li');
        li.className = 'pp-msg';
        li.textContent = text;
        return li;
    }

    // Crab's own place list: instant, works offline
    function showLocal() {
        var term = q.value.trim().toLowerCase();
        list.textContent = '';
        var shown = 0;
        for (var c in PLACES) for (var name in PLACES[c]) {
            if (shown >= 6) break;
            if (term && name.toLowerCase().indexOf(term) === -1) continue;
            list.appendChild(resultItem(name, STATES[c].label + ' · Popular place', PLACES[c][name][0], PLACES[c][name][1], true));
            shown++;
        }
        if (!shown && term) list.appendChild(message('Press Search to look for “' + q.value.trim() + '” on the map.'));
    }
    q.addEventListener('input', showLocal);

    var searchSeq = 0;
    function searchOnline() {
        var term = q.value.trim();
        if (term.length < 3) { showLocal(); list.appendChild(message('Type at least 3 letters to search the map.')); return; }
        showLocal();
        var loading = message('Searching the map…');
        list.appendChild(loading);
        var seq = ++searchSeq;
        var area = (current && current.state ? { lat: current.lat, lng: current.lng } : null) || home;
        var d = 0.6;   // prefer results around where the map is, but allow anywhere in Malaysia
        var viewbox = [area.lng - d, area.lat + d, area.lng + d, area.lat - d].join(',');
        var wait = Math.max(0, 1100 - (Date.now() - lastRequest));
        setTimeout(function () {
            lastRequest = Date.now();
            var ctrl = window.AbortController ? new AbortController() : null;
            if (ctrl) setTimeout(function () { ctrl.abort(); }, 8000);   // don't leave "Searching…" forever
            fetch(NOMINATIM + '/search?format=jsonv2&addressdetails=1&accept-language=en&countrycodes=my&limit=8&viewbox=' + viewbox + '&q=' + encodeURIComponent(term), ctrl ? { signal: ctrl.signal } : {})
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(function (rows) {
                    if (seq !== searchSeq) return;
                    loading.remove();
                    if (!rows.length) { list.appendChild(message('No places found for “' + term + '”. Try another name, or drag the map.')); return; }
                    rows.forEach(function (r) {
                        var lat = parseFloat(r.lat), lng = parseFloat(r.lon), state = stateFor(lat, lng);
                        var label = labelFrom(r) || r.display_name;
                        var sub = state ? STATES[state].label : (r.address && (r.address.country || r.address.state)) || 'Outside Malaysia';
                        list.appendChild(resultItem(label, sub, lat, lng, !!state));
                    });
                })
                .catch(function () {
                    if (seq !== searchSeq) return;
                    loading.textContent = 'Map search isn’t available right now — pick a popular place above or drag the map.';
                });
        }, wait);
    }
    $('[data-pp-search-go]').addEventListener('click', searchOnline);
    q.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); searchOnline(); }   // don't submit the booking form
        if (e.key === 'Escape') { box.hidden = true; }
    });

    /* ---------- quick picks: current location → pick-up, saved places → destination ---------- */
    var quick = $('[data-pp-quick]'), quickMsg = $('[data-pp-quick-msg]');
    var locateBtn = $('[data-pp-locate]'), locateText = $('[data-pp-locate-text]');
    var chips = root.querySelectorAll('[data-pp-saved]');
    quick.hidden = false;

    function say(text, tone) {
        quickMsg.textContent = text || '';
        quickMsg.hidden = !text;
        quickMsg.className = 'pp-quick-msg small' + (tone ? ' is-' + tone : '');
    }
    function savedOf(chip) { return JSON.parse(chip.getAttribute('data-pp-saved')); }

    // Saved places outside Malaysia can't be used; the one that is the current destination is highlighted
    function refreshChips() {
        if (!chips) return;
        var dest = getPoint('dropoff');
        chips.forEach(function (chip) {
            var s = savedOf(chip), has = s.lat !== null && s.lng !== null;
            var outside = has && !stateFor(s.lat, s.lng);
            chip.disabled = outside;
            if (outside) chip.title = s.address + ' — outside Malaysia';
            var on = !!dest && dest.address === s.address.slice(0, 255) && (!has || km(dest.lat, dest.lng, s.lat, s.lng) < 0.05);
            chip.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    // Why a point can't be used for `field` (outside Malaysia, across the sea / too far from the other point, same spot), or null
    function pointProblem(field, lat, lng, name) {
        var state = stateFor(lat, lng);
        if (!state) return name + ' is outside Malaysia — Crab only operates in Malaysia.';
        var otherField = field === 'pickup' ? 'dropoff' : 'pickup', other = getPoint(otherField);
        if (!other) return null;
        var route = routeProblem({ lat: lat, lng: lng }, other);
        if (route === 'across the sea') return name + ' is across the sea from your ' + WORD[otherField] + ', so it can’t be reached by car.';
        if (route === 'too far') return name + ' is too far from your ' + WORD[otherField] + ' — Crab trips can be up to ' + GEO.maxTrip + ' km.';
        if (km(lat, lng, other.lat, other.lng) < 0.2) return name + ' is right next to your ' + WORD[otherField] + ' — choose somewhere further away.';
        return null;
    }

    // Move the map (and so the centre pin) to a point. label: its known name (skips the address lookup).
    function centreOn(lat, lng, label) {
        pendingLabel = label || null;
        var moved = false, onStart = function () { moved = true; };
        map.once('movestart', onStart);
        map.setView([lat, lng], 17);
        if (!moved) { map.off('movestart', onStart); lookupCentre(); }
    }

    // Use a point for `field` — like pressing "Set … here", then carry on with whatever is still missing.
    // check: keep the pin on this point so the passenger can drag it to the exact spot.
    function usePoint(field, p, check) {
        setPoint(field, p);
        if (field === 'pickup' && !getPoint('dropoff') && !check) {
            setActive('dropoff', false, true);       // next: the destination, starting from here
            centreOn(p.lat, p.lng, null);
        } else if (field === 'dropoff' && !getPoint('pickup') && !check) {
            setActive('pickup', false);              // next: the pick-up (the destination shows as a marker)
        } else {
            setActive(field, false, true);
            centreOn(p.lat, p.lng, p.address);
        }
    }

    // Address of a point (cached, polite: shares the 1 request/second limit with the rest of the map)
    function nominatim(path) {
        var wait = Math.max(0, lastRequest + 1100 - Date.now());
        lastRequest = Date.now() + wait;             // reserve the slot
        return new Promise(function (resolve) {
            setTimeout(function () {
                var ctrl = window.AbortController ? new AbortController() : null;
                if (ctrl) setTimeout(function () { ctrl.abort(); }, 8000);
                fetch(NOMINATIM + path, ctrl ? { signal: ctrl.signal } : {})
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(resolve)
                    .catch(function () { resolve(null); });
            }, wait);
        });
    }
    function addressOf(lat, lng) {
        var key = lat.toFixed(4) + ',' + lng.toFixed(4);
        if (cache[key]) return Promise.resolve(cache[key]);
        return nominatim('/reverse?format=jsonv2&zoom=18&addressdetails=1&accept-language=en&lat=' + lat + '&lon=' + lng)
            .then(function (r) {
                var label = r && !r.error ? labelFrom(r) : '';
                if (label) cache[key] = label;
                return label || null;
            });
    }

    /* Current location → pick-up */
    function locateDone() {
        locateBtn.disabled = false;
        locateBtn.classList.remove('is-busy');
        locateText.textContent = 'Use my current location';
    }
    locateBtn.addEventListener('click', function () {
        if (!navigator.geolocation) { say('Your browser can’t share your location. Set your pick-up on the map instead.', 'bad'); return; }
        if (window.isSecureContext === false) {
            say('Your browser only shares your location on a secure (https) page. Set your pick-up on the map instead.', 'bad');
            return;
        }
        locateBtn.disabled = true;
        locateBtn.classList.add('is-busy');
        locateText.textContent = 'Finding you…';
        say('');
        navigator.geolocation.getCurrentPosition(function (pos) {
            locateDone();
            var lat = pos.coords.latitude, lng = pos.coords.longitude, acc = Math.round(pos.coords.accuracy || 0);
            var problem = pointProblem('pickup', lat, lng, 'Your current location');
            if (problem) { say(problem, 'bad'); return; }
            var near = nearestPlace(lat, lng);
            var rough = acc > 150;                   // not precise (e.g. a laptop on Wi-Fi): let them fine-tune the pin
            var lookup = addressOf(lat, lng);        // ask first, so the map's own lookup waits its turn
            usePoint('pickup', { lat: lat, lng: lng, address: near ? 'Near ' + near : 'My current location' }, rough);
            say(rough
                ? 'Pick-up set to your location, accurate to about ' + (acc >= 1000 ? (acc / 1000).toFixed(1) + ' km' : acc + ' m') + '. Drag the map to the exact spot and press “Set pick-up here” if it’s off.'
                : 'Pick-up set to your current location ✓', rough ? 'info' : 'ok');
            // Put the real street address on the pick-up once it is known (if the passenger hasn't moved it since)
            lookup.then(function (label) {
                var now = getPoint('pickup');
                if (label && now && Math.abs(now.lat - lat) < 1e-6 && Math.abs(now.lng - lng) < 1e-6) {
                    setPoint('pickup', { lat: lat, lng: lng, address: label.slice(0, 255) });
                    if (active === 'pickup' && current && km(current.lat, current.lng, lat, lng) < 0.01) { current.address = label; showCurrent(); }
                }
            });
        }, function (err) {
            locateDone();
            say(err.code === 1 ? 'Location access is blocked. Allow it for this site in your browser’s address bar, or set your pick-up on the map.'
                : err.code === 3 ? 'Finding your location took too long. Try again, or set your pick-up on the map.'
                : 'Your location isn’t available right now. Set your pick-up on the map instead.', 'bad');
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
    });

    /* Saved places → destination */
    function useSaved(s, lat, lng, approximate) {
        var problem = pointProblem('dropoff', lat, lng, s.label);
        if (problem) { say(problem, 'bad'); return; }
        usePoint('dropoff', { lat: lat, lng: lng, address: s.address.slice(0, 255) }, approximate);
        say(approximate
            ? 'Destination set to ' + s.label + '. We found it from the address — check the pin and drag the map if it’s not quite right.'
            : 'Destination set to ' + s.label + ' ✓' + (getPoint('pickup') ? '' : ' Now set your pick-up.'), approximate ? 'info' : 'ok');
    }
    // A saved place without map coordinates: find its address on the map (house numbers usually aren't on the map)
    function findAddress(address) {
        var short = address.replace(/^\s*(no\.?|lot|unit|house|blk|block)\s*[\w\-\/]+\s*,\s*/i, '');
        var tries = [short, short.replace(/\b\d{5}\b\s*/g, '')].filter(function (t, i, a) { return t && a.indexOf(t) === i; });
        return tries.reduce(function (prev, term) {
            return prev.then(function (hit) {
                if (hit) return hit;
                return nominatim('/search?format=jsonv2&accept-language=en&countrycodes=my&limit=5&q=' + encodeURIComponent(term))
                    .then(function (rows) {
                        var found = null;
                        (rows || []).some(function (r) {
                            var lat = parseFloat(r.lat), lng = parseFloat(r.lon);
                            if (stateFor(lat, lng)) { found = { lat: lat, lng: lng }; return true; }
                            return false;
                        });
                        return found;
                    });
            });
        }, Promise.resolve(null)).then(function (hit) { return { hit: hit, term: short }; });
    }
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var s = savedOf(chip);
            if (s.lat !== null && s.lng !== null) { useSaved(s, s.lat, s.lng, false); return; }
            chip.disabled = true;
            chip.classList.add('is-busy');
            say('Finding “' + s.label + '” on the map…', 'info');
            findAddress(s.address).then(function (r) {
                chip.disabled = false;
                chip.classList.remove('is-busy');
                if (r.hit) { useSaved(s, r.hit.lat, r.hit.lng, true); return; }
                say('We couldn’t pin “' + s.label + '” from its address. Pick it from the search results, or drag the map.', 'bad');
                setActive('dropoff', false, true);
                box.hidden = false;
                q.value = r.term;
                searchOnline();
            });
        });
    });
    refreshChips();

    /* ---------- don't submit without both points ---------- */
    form.addEventListener('submit', function (e) {
        var missing = FIELDS.filter(function (f) { return !getPoint(f); });
        if (!missing.length) return;
        e.preventDefault();
        missing.forEach(function (f) {
            var err = root.querySelector('[data-pp-error="' + f + '"]');
            err.textContent = 'Set your ' + WORD[f] + ' on the map.';
            err.hidden = false;
        });
        setActive(missing[0], false);
        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, true);   // runs before booking.js disables the button

    setActive(active, false);
    drawMarkers();
    setTimeout(function () { map.invalidateSize(); }, 100);   // the map box was hidden until now
})();
