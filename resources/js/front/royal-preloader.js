/* First storefront visit and explicit reload; never hold navigation indefinitely. */
(function () {
    'use strict';
    var root = document.documentElement;
    var nav = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
    var type = nav ? nav.type : (performance.navigation ? ({0:'navigate',1:'reload',2:'back_forward'}[performance.navigation.type]) : 'navigate');
    var seen = false;
    try { seen = sessionStorage.getItem('dk-royal-intro-v1') === '1'; } catch (_) {}
    if (type === 'back_forward' || (seen && type !== 'reload')) return;
    var start = performance.now(), closing = false;
    var minDuration = 5000;
    root.classList.add('dkri-loading');
    function remove() {
        root.classList.remove('dkri-loading', 'dkri-exit');
        var el = document.getElementById('dkRoyalIntro');
        if (el) { el.setAttribute('aria-hidden', 'true'); el.remove(); }
    }
    function finish() {
        if (closing) return;
        var remaining = minDuration - (performance.now() - start);
        if (remaining > 0) { setTimeout(finish, remaining); return; }
        closing = true;
        try { sessionStorage.setItem('dk-royal-intro-v1', '1'); } catch (_) {}
        root.classList.add('dkri-exit');
        setTimeout(remove, 750);
    }
    function ready() {
        var el = document.getElementById('dkRoyalIntro');
        if (el) el.setAttribute('aria-hidden', 'false');
        start = performance.now();
        var img = document.getElementById('dkRoyalMark');
        var wait = img && img.decode ? img.decode().catch(function(){}) : Promise.resolve();
        Promise.race([wait, new Promise(function(resolve){setTimeout(resolve, 350);})]).then(function(){
            setTimeout(finish, Math.max(0, minDuration - (performance.now() - start)));
        });
    }
    setTimeout(finish, 9000);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, {once:true}); else ready();
    window.addEventListener('pageshow', function(e){if(e.persisted){closing=true;remove();}});
}());
