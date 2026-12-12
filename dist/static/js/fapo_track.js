// FAPO First-Party Inquiry Conversion Tracker (Zero-Cookie, Lightweight)
(function () {
    if (window.__FAPO_TRACK_INIT__) return;
    window.__FAPO_TRACK_INIT__ = true;

    function sendFapoTrack(ev, label, target) {
        try {
            const payload = JSON.stringify({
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
