'use strict';

/* =========================================================================
   Service Worker — Walker (Offline-First PWA)
   ========================================================================= */
const CACHE_NAME = 'walker-pwa-v2';
const CORE_ASSETS = [
  './',
  './index.html',
  './manifest.webmanifest',
  './icons/icon.svg'
];

// Install: precache all core assets required to run the game offline
self.addEventListener('install', (event) => {
  event.waitUntil(
    (async () => {
      try {
        const cache = await caches.open(CACHE_NAME);
        await cache.addAll(CORE_ASSETS);
      } catch (err) {
        console.warn('[SW] Error precaching assets:', err);
      }
      await self.skipWaiting();
    })()
  );
});

// Activate: remove outdated cache versions and take immediate control
self.addEventListener('activate', (event) => {
  event.waitUntil(
    (async () => {
      try {
        const keys = await caches.keys();
        await Promise.all(
          keys
            .filter((key) => key !== CACHE_NAME)
            .map((key) => caches.delete(key))
        );
      } catch (err) {
        console.warn('[SW] Error cleaning old caches:', err);
      }
      await self.clients.claim();
    })()
  );
});

// Fetch: cache-first for same-origin static files with network fallback & refresh
self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  event.respondWith(
    (async () => {
      const cache = await caches.open(CACHE_NAME);

      // For page navigations, try network first so updates arrive quickly, then fallback to cache
      if (request.mode === 'navigate') {
        try {
          const networkResponse = await fetch(request);
          if (networkResponse && networkResponse.ok) {
            cache.put('./index.html', networkResponse.clone());
          }
          return networkResponse;
        } catch (_) {
          const cachedIndex = await cache.match('./index.html');
          if (cachedIndex) return cachedIndex;
        }
      }

      // Static assets: serve from cache if available, otherwise fetch and cache
      const cached = await cache.match(request);
      if (cached) return cached;

      try {
        const networkResponse = await fetch(request);
        if (networkResponse && networkResponse.ok) {
          cache.put(request, networkResponse.clone());
        }
        return networkResponse;
      } catch (_) {
        const fallback = await cache.match('./index.html');
        return fallback || new Response('Sin conexión', { status: 503, statusText: 'Offline' });
      }
    })()
  );
});