/* ============================================================
   MediCare BD – Public Homepage JS
   Scroll-reveal · Animated counters · Navbar scroll · Contact
   ============================================================ */
(function () {
    'use strict';

    /* ── Navbar scroll class ── */
    var navbar = document.getElementById('topNav');
    function handleScroll() {
        if (!navbar) return;
        navbar.classList.toggle('scrolled', window.scrollY > 50);
    }
    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    /* ── Close mobile menu after nav-link click ── */
    var collapseEl = document.getElementById('mainNav');
    if (collapseEl) {
        collapseEl.querySelectorAll('a.nav-link, a.btn').forEach(function (a) {
            a.addEventListener('click', function () {
                if (collapseEl.classList.contains('show') && window.bootstrap) {
                    window.bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).hide();
                }
            });
        });
    }

    /* ── Scroll-reveal (IntersectionObserver) ── */
    var revealSelectors = '.reveal, .reveal-left, .reveal-right';
    var revealEls = document.querySelectorAll(revealSelectors);
    if ('IntersectionObserver' in window && revealEls.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    en.target.classList.add('active');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach(function (el, i) {
            el.style.transitionDelay = (i % 5 * 0.1).toFixed(2) + 's';
            io.observe(el);
        });
    } else {
        revealEls.forEach(function (el) { el.classList.add('active'); });
    }

    /* ── Animated counter ── */
    function animateCounter(el) {
        var target  = parseFloat(el.dataset.count);
        var suffix  = el.dataset.suffix  || '';
        var prefix  = el.dataset.prefix  || '';
        if (isNaN(target)) return;
        var dur = 1600, start = performance.now();
        function tick(now) {
            var p = Math.min((now - start) / dur, 1);
            var eased = 1 - Math.pow(1 - p, 4);
            var val = Math.round(target * eased);
            el.textContent = prefix + val.toLocaleString('en-BD') + suffix;
            if (p < 1) requestAnimationFrame(tick);
            else el.textContent = prefix + Math.round(target).toLocaleString('en-BD') + suffix;
        }
        requestAnimationFrame(tick);
    }
    var counters = document.querySelectorAll('[data-count]');
    if ('IntersectionObserver' in window && counters.length) {
        var co = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { animateCounter(en.target); co.unobserve(en.target); }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { co.observe(el); });
    } else { counters.forEach(animateCounter); }

    /* ── Staggered card animation on scroll ── */
    var cardGroups = document.querySelectorAll('[data-stagger]');
    if ('IntersectionObserver' in window) {
        var sg = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                var children = en.target.querySelectorAll('.reveal, .reveal-left, .reveal-right');
                children.forEach(function (c, i) {
                    setTimeout(function () { c.classList.add('active'); }, i * 110);
                });
                sg.unobserve(en.target);
            });
        }, { threshold: 0.1 });
        cardGroups.forEach(function (el) { sg.observe(el); });
    }

    /* ── Contact form (client-side only; replace with backend as needed) ── */
    var form   = document.getElementById('contactForm');
    var msgBox = document.getElementById('contactMsg');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!form.checkValidity()) { form.reportValidity(); return; }
            if (msgBox) {
                msgBox.innerHTML =
                    '<div class="alert alert-success fw-semibold">' +
                    '<i class="fas fa-circle-check me-2"></i>' +
                    'Thank you! Your message has been received. Our team will contact you soon.' +
                    '</div>';
                msgBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            form.reset();
        });
    }

    /* ── Smooth scroll for anchor links ── */
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var target = document.querySelector(this.getAttribute('href'));
            if (!target) return;
            e.preventDefault();
            var offset = 72;
            var top = target.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top: top, behavior: 'smooth' });
        });
    });

})();
