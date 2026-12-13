/* Original royal opening: five visible seconds, then 750ms fade. */
(function () {
    'use strict';
    var root = document.documentElement;
    var nav = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
    var type = nav ? nav.type : (performance.navigation ? ({0:'navigate',1:'reload',2:'back_forward'}[performance.navigation.type]) : 'navigate');
    var seen = false;
    try { seen = sessionStorage.getItem('dk-admin-royal-intro-v1') === '1'; } catch (_) {}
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
        try { sessionStorage.setItem('dk-admin-royal-intro-v1', '1'); } catch (_) {}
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
