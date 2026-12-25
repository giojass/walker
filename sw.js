'use strict';

/* =========================================================================
   Service Worker — Walker (Offline-First PWA)
   ========================================================================= */
importScripts('./version.js');

const APP_VERSION = self.APP_VERSION || '1.0.0';
const CACHE_NAME = 'walker-pwa-v' + APP_VERSION;
const CORE_ASSETS = [
  './',
  './index.html',
  './version.js',
  './manifest.webmanifest',
  './icons/icon.svg'
];

// Install: precache all core assets required to run the game offline.
// The new worker waits until the page asks it to activate (SKIP_WAITING).
self.addEventListener('install', (event) => {
  event.waitUntil(
    (async () => {
      try {
        const cache = await caches.open(CACHE_NAME);
        await cache.addAll(CORE_ASSETS);
      } catch (err) {
        console.warn('[SW] Error precaching assets:', err);
      }
    })()
  );
});

// Activate: remove outdated cache versions and take control of open pages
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

// Messages from the page: activate a waiting update or report the SW version
self.addEventListener('message', (event) => {
  const data = event.data || {};
  if (data.type === 'SKIP_WAITING') {
    self.skipWaiting();
    return;
  }
  if (data.type === 'GET_VERSION' && event.ports && event.ports[0]) {
    event.ports[0].postMessage({ type: 'VERSION', version: APP_VERSION });
  }
});

// Fetch: network-first for navigations and version.js so updates arrive
// immediately; cache-first for the remaining static assets with refresh.
self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.endsWith('/sw.js')) return;
  // Never cache server API requests (leaderboard / score sync)
  if (url.pathname.includes('/api/')) return;

  event.respondWith(
    (async () => {
      const cache = await caches.open(CACHE_NAME);
      const isNavigation = request.mode === 'navigate';
      const isVersionAsset = url.pathname.endsWith('/version.js');

      if (isNavigation || isVersionAsset) {
        const cacheKey = isNavigation ? './index.html' : './version.js';
        try {
          const networkResponse = await fetch(request, { cache: 'no-store' });
          if (networkResponse && networkResponse.ok) {
            cache.put(cacheKey, networkResponse.clone());
          }
          return networkResponse;
        } catch (_) {
          const fallback = await cache.match(cacheKey);
          if (fallback) return fallback;
          if (isNavigation) {
            return new Response('Sin conexión', { status: 503, statusText: 'Offline' });
          }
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
        return new Response('Sin conexión', { status: 503, statusText: 'Offline' });
      }
    })()
  );
});
