// FAPO Factory Mobile Workstation Service Worker v2 (Network-First for live ERP accuracy)
const CACHE_NAME = 'fapo-erp-mobile-v2';
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', (e) => {
    if (e.request.method !== 'GET') return;
    e.respondWith(fetch(e.request).catch(() => caches.match(e.request)));
});
