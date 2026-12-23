'use strict';

const STATIC_CACHE = 'todo-static-v1';
const PAGE_CACHE = 'todo-pages-v1';

const STATIC_PATHS = [
    'offline.html',
    'images/logo/logo2.png',
    'images/logo/fav.png',
    'images/pwa/icon-192.png',
    'images/pwa/icon-512.png',
    'admin/assets/dist/img/avatar5.png',
    'admin/assets/bootstrap/css/bootstrap.min.css',
    'admin/assets/dist/css/font-awesome/css/font-awesome.min.css',
    'admin/assets/dist/css/font-awesome/fonts/fontawesome-webfonte0a5.woff2?v=4.3.0',
    'admin/assets/dist/css/font-awesome/fonts/fontawesome-webfonte0a5.woff?v=4.3.0',
    'admin/assets/dist/css/font-awesome/fonts/fontawesome-webfonte0a5.ttf?v=4.3.0',
    'admin/assets/dist/css/AdminLTE.min.css',
    'admin/assets/dist/css/skins/_all-skins.min.css',
    'admin/assets/css/sidebar-theme.css?v=5',
    'admin/assets/css/todos.css?v=8',
    'admin/assets/plugins/jQuery/jQuery-2.2.0.min.js',
    'admin/assets/bootstrap/js/bootstrap.min.js',
    'admin/assets/plugins/fastclick/fastclick.js',
    'admin/assets/dist/js/app.min.js',
    'admin/assets/js/todos.js?v=7',
    'admin/assets/js/pwa.js?v=1'
];

function scopeUrl(rel) {
    return new URL(rel, self.registration.scope).href;
}

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(STATIC_CACHE).then(function (cache) {
            return Promise.all(
                STATIC_PATHS.map(function (p) {
                    return cache.add(scopeUrl(p)).catch(function () { return null; });
                })
            );
        }).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) {
                    return k !== STATIC_CACHE && k !== PAGE_CACHE;
                }).map(function (k) {
                    return caches.delete(k);
                })
            );
        }).then(function () {
            return self.clients.claim();
        })
    );
});

self.addEventListener('message', function (event) {
    if (event.data && event.data.type === 'CLEAR_AUTH_CACHE') {
        event.waitUntil(caches.delete(PAGE_CACHE));
    }
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') return;

    var url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Never cache API actions, login, logout, or manifest
    if (
        url.pathname.indexOf('/admin/actions/') !== -1 ||
        url.pathname.indexOf('/admin/logout.php') !== -1 ||
        url.pathname.indexOf('/admin/process_login.php') !== -1
    ) {
        return;
    }

    // Navigation requests: Network-first, cache /admin/todos shell for offline use
    if (req.mode === 'navigate') {
        var todosShellUrl = scopeUrl('admin/todos');
        var rootUrl = scopeUrl('');
        event.respondWith(
            fetch(req).then(function (res) {
                if (res && res.ok && res.url && res.url.indexOf('/admin/todos') !== -1) {
                    var copy = res.clone();
                    caches.open(PAGE_CACHE).then(function (cache) {
                        cache.put(todosShellUrl, copy);
                    });
                }
                return res;
            }).catch(function () {
                return caches.open(PAGE_CACHE).then(function (cache) {
                    return cache.match(todosShellUrl);
                }).then(function (cachedPage) {
                    var isTodoOrRoot = (url.href.indexOf(todosShellUrl) === 0 || url.href === rootUrl || url.href === rootUrl + 'index.php');
                    if (cachedPage && isTodoOrRoot) {
                        return cachedPage;
                    }
                    return caches.match(scopeUrl('offline.html'));
                });
            })
        );
        return;
    }

    // Static assets: Cache-first with network fallback
    event.respondWith(
        caches.match(req).then(function (cached) {
            if (cached) return cached;
            return fetch(req).then(function (res) {
                if (res && res.ok && (url.pathname.indexOf('/assets/') !== -1 || url.pathname.indexOf('/images/') !== -1)) {
                    var copy = res.clone();
                    caches.open(STATIC_CACHE).then(function (cache) {
                        cache.put(req, copy);
                    });
                }
                return res;
            });
        })
    );
});
