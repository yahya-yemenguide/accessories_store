/* Apply the storefront preference in the HEAD, before the first paint.
   The original royal preloader below is unchanged. */
(function () {
    'use strict';
    var root = document.documentElement;
    var mode = 'light';
    try {
        var saved = JSON.parse(localStorage.getItem('dkc-settings-v1') || '{}');
        if (saved && ['light', 'dark', 'system'].indexOf(saved.theme) !== -1) mode = saved.theme;
    } catch (_) {}
    var dark = mode === 'dark' || (mode === 'system' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
    root.dataset.dkTheme = dark ? 'dark' : 'light';
    root.dataset.dkThemeMode = mode;
    if (!dark) return;
    root.dataset.dkThemePending = '1';
    var style = document.createElement('style');
    style.setAttribute('data-dk-theme-style', 'bootstrap');
    // Keep layout measurable while the final dark stylesheet is compiled.
    // Do not conceal or delay the original royal intro.
    style.textContent = '@media screen{html[data-dk-theme="dark"]{background-color:#17110e;color-scheme:dark}html[data-dk-theme="dark"][data-dk-theme-pending] body{background:#17110e!important;color:#fff0d4!important}html[data-dk-theme="dark"][data-dk-theme-pending] body > :not(#dkRoyalIntro){opacity:0!important;pointer-events:none!important;transition:none!important}}';
    document.head.appendChild(style);
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) root.dataset.dkThemeOriginalMeta = meta.content;
    if (meta) meta.content = '#17110e';
    // Fail open if the theme module is missing; never leave a blank screen.
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () { delete root.dataset.dkThemePending; }, 0);
    }, {once:true});
}());

/* Original royal opening: five visible seconds, then 750ms fade. */
(function () {
    'use strict';
    var root = document.documentElement;
    var nav = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
    var type = nav ? nav.type : (performance.navigation ? ({0:'navigate',1:'reload',2:'back_forward'}[performance.navigation.type]) : 'navigate');
    var seen = false;
    try { seen = sessionStorage.getItem('dk-royal-intro-v1') === '1'; } catch (_) {}
    if (type === 'back_forward' || (seen && type !== 'reload')) return;
    var started = false, closed = false, timer, watchdog, observer;
    function remove() {
        if (closed) return;
        closed = true;
        clearTimeout(timer); clearTimeout(watchdog);
        if (observer) observer.disconnect();
        root.classList.remove('dkri-loading', 'dkri-exit');
        var el = document.getElementById('dkRoyalIntro');
        if (el) { el.setAttribute('aria-hidden', 'true'); el.remove(); }
        window.dispatchEvent(new Event('dk:royal-ready'));
    }
    function finish() {
        if (closed) return;
        try { sessionStorage.setItem('dk-royal-intro-v1', '1'); } catch (_) {}
        root.classList.add('dkri-exit');
        timer = setTimeout(remove, 750);
    }
    function start() {
        if (started || closed) return;
        var el = document.getElementById('dkRoyalIntro');
        if (!el) return;
        started = true;
        if (observer) observer.disconnect();
        clearTimeout(watchdog);
        root.classList.add('dkri-loading');
        el.setAttribute('aria-hidden', 'false');
        timer = setTimeout(finish, 5000);
    }
    if (typeof MutationObserver !== 'undefined') {
        observer = new MutationObserver(start);
        observer.observe(root, {childList:true, subtree:true});
    }
    document.addEventListener('DOMContentLoaded', start, {once:true});
    watchdog = setTimeout(function () { if (!started) remove(); }, 15000);
    window.addEventListener('pageshow', function (e) { if (e.persisted) remove(); });
    start();
}());
