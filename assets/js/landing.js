/**
 * Landing page (index.php):
 *  - fade/slide sections in as they scroll into view (cards in a group appear one after another)
 *  - count the stats band numbers up from 0 when it comes into view
 *  - close the "Register" menu when clicking elsewhere or pressing Escape
 * Everything stays visible without JavaScript, and motion is skipped for "reduce motion" users.
 */
(function () {
    var root = document.documentElement;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Register menu ---------- */
    var menu = document.querySelector('.register-menu');
    if (menu) {
        document.addEventListener('click', function (e) { if (menu.open && !menu.contains(e.target)) menu.open = false; });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
        });
    }

    if (reduce || !('IntersectionObserver' in window)) {
        root.classList.remove('reveal-on');
        return;
    }

    /* ---------- Scroll reveal ---------- */
    // [selector, effect]; items matching the same selector inside one parent are staggered
    var groups = [
        ['.section-head', 'up'],
        ['.about-grid > div:first-child', 'left'],
        ['.mission-cards article', 'right'],
        ['.ride-card', 'up'],
        ['.pay-row span', 'zoom'],
        ['.steps li', 'up'],
        ['.how-visual', 'right'],
        ['.safety-grid > div:first-child', 'left'],
        ['.safety-list li', 'up'],
        ['.city-card', 'up'],
        ['.drive-grid > div:first-child', 'left'],
        ['.req-card', 'right'],
        ['.cta-inner', 'zoom'],
        ['.footer-grid > *', 'up']
    ];
    var items = [];
    groups.forEach(function (g) {
        var seen = new Map();   // parent -> how many items of this group so far
        document.querySelectorAll(g[0]).forEach(function (el) {
            var n = seen.get(el.parentNode) || 0;
            seen.set(el.parentNode, n + 1);
            el.classList.add('reveal', 'reveal-' + g[1]);
            el.style.setProperty('--reveal-delay', Math.min(n, 6) * 90 + 'ms');
            items.push(el);
        });
    });

    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (!en.isIntersecting) return;
            en.target.classList.add('is-visible');
            io.unobserve(en.target);
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (el) { io.observe(el); });

    // Anything already on screen (or skipped past, e.g. opening #cities directly) shows straight away
    requestAnimationFrame(function () {
        items.forEach(function (el) {
            if (el.getBoundingClientRect().top < window.innerHeight) { el.classList.add('is-visible'); io.unobserve(el); }
        });
    });

    /* ---------- Count-up numbers ---------- */
    var stats = document.querySelectorAll('.stats-grid strong');
    var countIo = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (!en.isIntersecting) return;
            countIo.unobserve(en.target);
            countUp(en.target);
        });
    }, { threshold: 0.6 });
    stats.forEach(function (el) {
        var m = el.textContent.trim().match(/^([\d,]+(?:\.\d+)?)(.*)$/);   // "1,234" or "4.8 ★"
        if (!m) return;
        el.dataset.target = m[1].replace(/,/g, '');
        el.dataset.suffix = m[2];
        el.dataset.decimals = (m[1].split('.')[1] || '').length;
        el.textContent = (0).toFixed(el.dataset.decimals) + m[2];
        countIo.observe(el);
    });

    function countUp(el) {
        var target = parseFloat(el.dataset.target), dec = +el.dataset.decimals, suffix = el.dataset.suffix;
        var start = performance.now(), dur = 1400;
        function frame(now) {
            var t = Math.max(0, Math.min(1, (now - start) / dur));   // the first frame can be timed just before start
            var eased = 1 - Math.pow(1 - t, 3);   // ease-out
            var v = target * eased;
            el.textContent = (dec ? v.toFixed(dec) : Math.round(v).toLocaleString('en-MY')) + suffix;
            if (t < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }
})();
