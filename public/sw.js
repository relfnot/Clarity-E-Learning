/* ==========================================================================
   Clarity E-Learning - Service Worker (PWA Offline Shell & Static Cache)
   ========================================================================== */

(function () {
  'use strict';

  var CACHE_NAME = 'clarity-shell-v1';
  var PRECACHE_REL_PATHS = [
    'offline.php',
    'manifest.json',
    'assets/css/tokens.css',
    'assets/css/base.css',
    'assets/css/components.css',
    'assets/js/api.js',
    'assets/js/auth.js',
    'assets/js/layout.js',
    'assets/js/ui-helpers.js',
    'assets/img/logo.svg'
  ];

  function resolveScopeUrl(relPath) {
    return new URL(relPath, self.registration.scope).href;
  }

  function isStaticAsset(pathname) {
    return pathname.indexOf('/assets/css/') !== -1 ||
      pathname.indexOf('/assets/js/') !== -1 ||
      pathname.indexOf('/assets/img/logo.svg') !== -1 ||
      pathname.endsWith('/manifest.json');
  }

  self.addEventListener('install', function (event) {
    event.waitUntil(
      caches.open(CACHE_NAME).then(function (cache) {
        var requests = PRECACHE_REL_PATHS.map(function (rel) {
          return cache.add(resolveScopeUrl(rel));
        });
        return Promise.allSettled(requests);
      }).then(function () {
        return self.skipWaiting();
      })
    );
  });

  self.addEventListener('activate', function (event) {
    event.waitUntil(
      caches.keys().then(function (keys) {
        return Promise.all(
          keys.filter(function (key) {
            return key.indexOf('clarity-shell-') === 0 && key !== CACHE_NAME;
          }).map(function (key) {
            return caches.delete(key);
          })
        );
      }).then(function () {
        return self.clients.claim();
      })
    );
  });

  self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (!req || req.method !== 'GET') return;

    var url;
    try {
      url = new URL(req.url);
    } catch (e) {
      return;
    }

    if (url.origin !== self.location.origin) return;
    if (url.pathname.indexOf('/api/v1') !== -1) return;

    if (req.mode === 'navigate') {
      event.respondWith(
        fetch(req).catch(function () {
          return caches.match(resolveScopeUrl('offline.php'), { ignoreSearch: true });
        })
      );
      return;
    }

    if (isStaticAsset(url.pathname)) {
      event.respondWith(
        caches.match(req).then(function (cached) {
          if (cached) {
            fetch(req).then(function (networkResp) {
              if (networkResp && networkResp.status === 200) {
                caches.open(CACHE_NAME).then(function (cache) {
                  cache.put(req, networkResp);
                });
              }
            }).catch(function () {});
            return cached;
          }

          return fetch(req).then(function (networkResp) {
            if (networkResp && networkResp.status === 200) {
              var copy = networkResp.clone();
              caches.open(CACHE_NAME).then(function (cache) {
                cache.put(req, copy);
              });
            }
            return networkResp;
          }).catch(function () {
            return caches.match(req, { ignoreSearch: true });
          });
        })
      );
    }
  });
})();
