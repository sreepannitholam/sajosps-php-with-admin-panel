/* SAJOSPS public site – navigation and small UI helpers (no dependencies). */
(function () {
    'use strict';

    // Mobile menu toggle
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('site-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Dropdown sub-menus (click / keyboard; hover handled in CSS on desktop)
    var subs = document.querySelectorAll('.has-sub');
    function closeAll(except) {
        subs.forEach(function (li) {
            if (li !== except) {
                li.classList.remove('is-open');
                var b = li.querySelector('.sub-toggle');
                if (b) { b.setAttribute('aria-expanded', 'false'); }
            }
        });
    }
    subs.forEach(function (li) {
        var btn = li.querySelector('.sub-toggle');
        if (!btn) { return; }
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = !li.classList.contains('is-open');
            closeAll(li);
            li.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.has-sub')) { closeAll(null); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var openLi = document.querySelector('.has-sub.is-open');
            closeAll(null);
            if (openLi) { openLi.querySelector('.sub-toggle').focus(); }
        }
    });

    // Dismissible alerts
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-dismiss-alert]');
        if (btn) { btn.closest('.alert').remove(); }
    });
})();

/* Home hero slider: two slides, arrows, dots, autoplay with pause. */
(function () {
    'use strict';
    var root = document.querySelector('[data-slider]');
    if (!root) { return; }
    var slides = root.querySelectorAll('.hero-slide');
    var dots = root.querySelectorAll('[data-slider-dot]');
    var pauseBtn = root.querySelector('[data-slider-pause]');
    var index = 0, timer = null, paused = false, reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function show(i) {
        index = (i + slides.length) % slides.length;
        slides.forEach(function (s, n) {
            var on = n === index;
            s.classList.toggle('is-active', on);
            if (on) { s.removeAttribute('hidden'); } else { s.setAttribute('hidden', ''); }
        });
        dots.forEach(function (d, n) {
            d.classList.toggle('is-active', n === index);
            if (n === index) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
        });
    }
    function start() { if (!paused && !reduce) { stop(); timer = setInterval(function () { show(index + 1); }, 7000); } }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }

    root.querySelector('[data-slider-prev]').addEventListener('click', function () { show(index - 1); start(); });
    root.querySelector('[data-slider-next]').addEventListener('click', function () { show(index + 1); start(); });
    dots.forEach(function (d) {
        d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-slider-dot'), 10)); start(); });
    });
    pauseBtn.addEventListener('click', function () {
        paused = !paused;
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        pauseBtn.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
        pauseBtn.querySelector('i').className = paused ? 'fas fa-play' : 'fas fa-pause';
        if (paused) { stop(); } else { start(); }
    });
    root.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight') { show(index + 1); start(); }
        if (e.key === 'ArrowLeft') { show(index - 1); start(); }
    });
    if (reduce) { paused = true; pauseBtn.setAttribute('aria-pressed', 'true'); }
    show(0);
    start();
})();
