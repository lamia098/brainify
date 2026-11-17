/* Brainify service worker: cache the app shell, network-first for pages, offline fallback. */
const VERSION = 'brainify-v16';
const SHELL = ['/offline', '/css/brainify.css?v=6', '/js/brainify.js?v=6', '/icons/icon-192.png', '/img/favicon.svg', '/manifest.webmanifest'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;                       // never cache form posts, uploads or API calls
  const url = new URL(req.url);

  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline')));
    return;
  }
  const isStatic = url.origin === location.origin && /^\/(css|js|icons|img)\//.test(url.pathname);
  const isFont = /fonts\.(googleapis|gstatic)\.com$/.test(url.hostname);
  if (isStatic || isFont) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
      const copy = res.clone();
      caches.open(VERSION).then((c) => c.put(req, copy));
      return res;
    })));
  }
});
