/* Textile ERP UI behaviour: count-up numbers, button ripple, live clock, mobile menu. */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---- count-up for <span data-count="1234.5" data-decimals="2"> -------------------
    function countUp(el) {
        var end = parseFloat(el.dataset.count || '0'), dec = parseInt(el.dataset.decimals || '0', 10);
        var fmt = function (n) { return n.toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec }); };
        if (reduce || !isFinite(end)) { el.textContent = fmt(end || 0); return; }
        var start = null, dur = 1200;
        function tick(ts) {
            if (start === null) start = ts;
            var p = Math.min((ts - start) / dur, 1), eased = 1 - Math.pow(1 - p, 4);
            el.textContent = fmt(end * eased);
            if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }
    document.querySelectorAll('[data-count]').forEach(countUp);

    // ---- click ripple on every button -------------------------------------------------
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn');
        if (!btn || reduce) return;
        var r = btn.getBoundingClientRect(), s = document.createElement('span');
        s.className = 'btn-ripple';
        s.style.left = (e.clientX - r.left) + 'px';
        s.style.top = (e.clientY - r.top) + 'px';
        btn.appendChild(s);
        setTimeout(function () { s.remove(); }, 650);
    });

    // ---- live clock -------------------------------------------------------------------
    var clock = document.getElementById('clock-text');
    if (clock) {
        var draw = function () {
            clock.textContent = new Date().toLocaleString(undefined, {
                weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'
            });
        };
        draw();
        setInterval(draw, 15000);
    }

    // ---- mobile sidebar ---------------------------------------------------------------
    var toggle = document.getElementById('menu-toggle'), sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggle.contains(e.target)) sidebar.classList.remove('open');
        });
    }

    // ---- disable a submit button after click so a document cannot be posted twice ------
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.dataset.noLock !== undefined || form.method.toLowerCase() === 'get') return;
        setTimeout(function () {
            form.querySelectorAll('button:not([type=button]), input[type=submit]').forEach(function (b) { b.disabled = true; });
        }, 0);
    });
    // bfcache: re-enable when navigating back
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) document.querySelectorAll('button[disabled]').forEach(function (b) { b.disabled = false; });
    });
})();
