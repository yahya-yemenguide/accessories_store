/* Preserve the original royal intro. Never impose a five-second delay. */
(function () {
    'use strict';
    const root=document.documentElement;
    const nav=performance.getEntriesByType?.('navigation')?.[0];
    const type=nav?.type || ({0:'navigate',1:'reload',2:'back_forward'}[performance.navigation?.type]||'navigate');
    let seen=false;try{seen=sessionStorage.getItem('dk-royal-intro-v1')==='1'}catch{}
    if(type==='back_forward'||(seen&&type!=='reload'))return;
    let started=false,closed=false,ending=false,observer,timer,watchdog;
    function remove(){if(closed)return;closed=true;clearTimeout(timer);clearTimeout(watchdog);observer?.disconnect();root.classList.remove('dkri-loading','dkri-exit');document.getElementById('dkRoyalIntro')?.remove();window.dispatchEvent(new Event('dk:royal-ready'));}
    function finish(){if(closed||ending)return;ending=true;try{sessionStorage.setItem('dk-royal-intro-v1','1')}catch{}if(!started||matchMedia('(prefers-reduced-motion: reduce)').matches){remove();return}root.classList.add('dkri-exit');timer=setTimeout(remove,200);}
    function start(){if(closed||started)return;const el=document.getElementById('dkRoyalIntro');if(!el)return;started=true;observer?.disconnect();root.classList.add('dkri-loading');el.setAttribute('aria-hidden','false');if(document.readyState!=='loading')finish();}
    if(window.MutationObserver){observer=new MutationObserver(start);observer.observe(root,{childList:true,subtree:true});}
    document.addEventListener('DOMContentLoaded',()=>{start();finish()},{once:true});
    window.addEventListener('pageshow',e=>{if(e.persisted)remove()});
    // Fail open even if an external script or parsing is stalled.
    watchdog=setTimeout(remove,3000);
    start();
    if(document.readyState!=='loading')finish();
}());
