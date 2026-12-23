(function () {
    'use strict';

    var baseEl = document.querySelector('base');
    var appRoot = baseEl
        ? new URL('../', baseEl.href).href
        : new URL('./', window.location.href).href;

    var deferredPrompt = null;
    var DISMISS_KEY = 'pwa_install_dismissed_at';
    var DISMISS_MS = 24 * 60 * 60 * 1000; // 24 hours after user clicks close

    function isStandalone() {
        return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
            || window.navigator.standalone === true;
    }

    function isIosSafari() {
        var ua = window.navigator.userAgent || '';
        var isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
        var isSafari = /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua);
        return isIos && isSafari;
    }

    function wasRecentlyDismissed() {
        try {
            var ts = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
            return ts > 0 && (Date.now() - ts) < DISMISS_MS;
        } catch (e) {
            return false;
        }
    }

    function markDismissed() {
        try {
            localStorage.setItem(DISMISS_KEY, String(Date.now()));
        } catch (e) {}
    }

    function injectBannerStyles() {
        if (document.getElementById('pwaBannerStyle')) return;
        var st = document.createElement('style');
        st.id = 'pwaBannerStyle';
        st.textContent = ''
            + '.pwa-install-banner{position:fixed;right:16px;bottom:16px;z-index:1050;max-width:360px;width:calc(100% - 32px);'
            + 'background:#ffffff;border:1px solid #dbe7fb;border-top:3px solid #3a86ff;border-radius:16px;padding:12px 14px;'
            + 'box-shadow:0 12px 32px rgba(15,23,42,0.18);display:flex;align-items:center;gap:12px;font-family:system-ui,-apple-system,sans-serif;}'
            + '.pwa-install-icon{width:42px;height:42px;min-width:42px;border-radius:11px;overflow:hidden;box-shadow:0 3px 8px rgba(58,134,255,0.25);}'
            + '.pwa-install-icon img{width:100%;height:100%;display:block;}'
            + '.pwa-install-body{flex:1;min-width:0;}'
            + '.pwa-install-title{font-size:13.5px;font-weight:700;color:#0f172a;line-height:1.25;}'
            + '.pwa-install-sub{font-size:12px;color:#475569;margin-top:2px;line-height:1.35;}'
            + '.pwa-install-actions{display:flex;align-items:center;gap:6px;flex-shrink:0;}'
            + '.pwa-install-btn{border:0;border-radius:10px;padding:7px 12px;font-size:12.5px;font-weight:700;color:#ffffff;cursor:pointer;'
            + 'background:linear-gradient(135deg,#3a86ff 0%,#8338ec 100%);white-space:nowrap;}'
            + '.pwa-install-close{border:0;background:#f1f5f9;color:#475569;width:28px;height:28px;border-radius:8px;font-size:16px;'
            + 'line-height:1;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;}'
            + '@media(max-width:767px){.pwa-install-banner{left:12px;right:12px;width:auto;max-width:none;bottom:calc(74px + env(safe-area-inset-bottom,0px));}}';
        document.head.appendChild(st);
    }

    function removeBanner() {
        var el = document.getElementById('pwaInstallBanner');
        if (el && el.parentNode) {
            el.parentNode.removeChild(el);
        }
    }

    function showBanner(mode) {
        if (isStandalone() || wasRecentlyDismissed() || document.getElementById('pwaInstallBanner')) {
            return;
        }
        injectBannerStyles();

        var banner = document.createElement('div');
        banner.id = 'pwaInstallBanner';
        banner.className = 'pwa-install-banner';
        banner.setAttribute('role', 'region');
        banner.setAttribute('aria-label', 'Install application');

        var iconWrap = document.createElement('div');
        iconWrap.className = 'pwa-install-icon';
        var img = document.createElement('img');
        img.src = appRoot + 'images/pwa/icon-192.png';
        img.alt = 'App Icon';
        iconWrap.appendChild(img);

        var body = document.createElement('div');
        body.className = 'pwa-install-body';
        var title = document.createElement('div');
        title.className = 'pwa-install-title';
        title.textContent = 'Install Todo App';
        var sub = document.createElement('div');
        sub.className = 'pwa-install-sub';
        sub.textContent = mode === 'ios'
            ? 'Tap Share, then "Add to Home Screen" for app mode.'
            : 'Install on your device for instant & offline access.';
        body.appendChild(title);
        body.appendChild(sub);

        var actions = document.createElement('div');
        actions.className = 'pwa-install-actions';

        if (mode === 'prompt') {
            var installBtn = document.createElement('button');
            installBtn.type = 'button';
            installBtn.className = 'pwa-install-btn';
            installBtn.textContent = 'Install';
            installBtn.addEventListener('click', function () {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function (choice) {
                    if (choice && choice.outcome === 'accepted') {
                        removeBanner();
                    }
                    deferredPrompt = null;
                });
            });
            actions.appendChild(installBtn);
        }

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'pwa-install-close';
        closeBtn.setAttribute('aria-label', 'Dismiss install prompt');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function () {
            markDismissed();
            removeBanner();
        });
        actions.appendChild(closeBtn);

        banner.appendChild(iconWrap);
        banner.appendChild(body);
        banner.appendChild(actions);
        document.body.appendChild(banner);
    }

    // Handle Logout cleanup (clear SW page cache & IndexedDB)
    function handleLogoutCleanup() {
        var params = new URLSearchParams(window.location.search);
        if (params.get('logged_out') !== '1') return;

        try {
            if (window.indexedDB) {
                window.indexedDB.deleteDatabase('todo_offline_db');
            }
        } catch (e) {}

        if ('serviceWorker' in navigator) {
            if (navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_AUTH_CACHE' });
            }
            navigator.serviceWorker.ready.then(function (reg) {
                if (reg && reg.active) {
                    reg.active.postMessage({ type: 'CLEAR_AUTH_CACHE' });
                }
            }).catch(function () {});
        }

        params.delete('logged_out');
        var q = params.toString();
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', window.location.pathname + (q ? '?' + q : ''));
        }
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(appRoot + 'sw.js', { scope: appRoot })
                .then(function () {
                    handleLogoutCleanup();
                })
                .catch(function () {});
        });
    } else {
        handleLogoutCleanup();
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (document.body) {
            showBanner('prompt');
        } else {
            document.addEventListener('DOMContentLoaded', function () { showBanner('prompt'); });
        }
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        removeBanner();
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (isIosSafari() && !isStandalone()) {
            showBanner('ios');
        }
    });
})();
