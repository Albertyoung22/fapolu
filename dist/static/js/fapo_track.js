// FAPO First-Party Traffic & Inquiry Conversion Tracker (Zero-Cookie, Lightweight, SPA-Ready)
(function () {
    if (window.__FAPO_TRACK_INIT__) return;
    window.__FAPO_TRACK_INIT__ = true;

    // ------------------------------------------------------------------
    // 1. Pageview & SPA Route Traffic Tracking (/api_traffic.php)
    // ------------------------------------------------------------------
    var lastTrackedKey = '';
    var lastTrackedAt = 0;

    function getActiveLang() {
        try {
            return localStorage.getItem('fapo_lang') || localStorage.getItem('selectedLang') || document.documentElement.lang || navigator.language || 'zh-TW';
        } catch (e) {
            return document.documentElement.lang || navigator.language || 'zh-TW';
        }
    }

    function sendPageview(customPath, customTitle, isInitial) {
        try {
            var p = (customPath || window.location.pathname || '/').split('?')[0];
            if (!p) p = '/';
            if (p.indexOf('/admin') === 0 || p.indexOf('/erp') === 0 || p.indexOf('/staff-hub') === 0 || p.indexOf('/system-settings') === 0) {
                return;
            }
            var t = (customTitle || document.title || '').trim().slice(0, 120);
            var key = p + '||' + t;
            var now = Date.now();
            if (key === lastTrackedKey && (now - lastTrackedAt) < 1500) return;
            lastTrackedKey = key;
            lastTrackedAt = now;

            var payload = JSON.stringify({
                path: p,
                title: t,
                lang: getActiveLang(),
                referrer: isInitial ? (document.referrer || '') : ''
            });
            if (navigator.sendBeacon) {
                navigator.sendBeacon('/api_traffic.php', new Blob([payload], { type: 'application/json' }));
            } else {
                fetch('/api_traffic.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: payload,
                    keepalive: true
                }).catch(function () {});
            }
        } catch (e) {}
    }
    window.fapoTrackPageview = function (path, title) { sendPageview(path, title, false); };

    // Track initial page load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { sendPageview(null, null, true); }, { once: true });
    } else {
        sendPageview(null, null, true);
    }

    // Hook SPA history.pushState & popstate for seamless SPA route tracking
    try {
        var origPush = history.pushState;
        if (typeof origPush === 'function') {
            history.pushState = function () {
                var prevPath = window.location.pathname;
                var ret = origPush.apply(this, arguments);
                var nextPath = window.location.pathname;
                if (nextPath !== prevPath) {
                    setTimeout(function () { sendPageview(nextPath, document.title, false); }, 120);
                }
                return ret;
            };
        }
        window.addEventListener('popstate', function () {
            setTimeout(function () { sendPageview(window.location.pathname, document.title, false); }, 120);
        });
    } catch (e) {}

    // ------------------------------------------------------------------
    // 2. Inquiry Conversion Event Tracking (/api_track.php)
    // ------------------------------------------------------------------
    function sendFapoTrack(ev, label, target) {
        try {
            var payload = JSON.stringify({
                event: ev,
                page: window.location.pathname || '/',
                label: (label || '').trim().slice(0, 80),
                target: (target || '').slice(0, 140)
            });
            if (navigator.sendBeacon) {
                navigator.sendBeacon('/api_track.php', new Blob([payload], { type: 'application/json' }));
            } else {
                fetch('/api_track.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(function () {});
            }
        } catch (e) {}
    }
    window.fapoTrackEvent = sendFapoTrack;

    document.addEventListener('click', function (e) {
        var el = e.target && e.target.closest ? e.target.closest('a, button') : null;
        if (!el) return;
        var href = (el.getAttribute('href') || '').trim();
        var txt = (el.innerText || el.getAttribute('title') || '').replace(/\s+/g, ' ').trim();
        var oc = el.getAttribute('onclick') || '';

        // Track SPA nav clicks even if history.pushState wasn't called
        var navPage = el.getAttribute('data-nav-page');
        if (navPage) {
            var targetPath = (href && href.indexOf('/') === 0) ? href : (navPage === 'hero' ? '/' : '/' + navPage);
            setTimeout(function () { sendPageview(targetPath, document.title, false); }, 180);
        }

        if (href.indexOf('line.me') !== -1 || href.indexOf('@884klius') !== -1 || oc.indexOf('line.me') !== -1) {
            sendFapoTrack('line_click', txt, href || 'line_cta');
        } else if (href.indexOf('tel:') === 0) {
            sendFapoTrack('phone_click', txt, href);
        } else if (href.indexOf('/quotation') !== -1) {
            sendFapoTrack('quotation_click', txt, href);
        } else if (oc.indexOf('addSpecToQuote') !== -1) {
            sendFapoTrack('spec_add_cart', txt, '');
        }
    }, true);

    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (f && (f.id === 'contactForm' || f.id === 'rfqForm' || (f.className && String(f.className).indexOf('contact-form') !== -1))) {
            sendFapoTrack('rfq_form_submit', f.id || 'rfq_form', window.location.pathname);
        }
    }, true);
})();
