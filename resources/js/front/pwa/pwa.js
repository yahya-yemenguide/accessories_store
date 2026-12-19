(function(){
'use strict';
const root=document.getElementById('dkPwa');if(!root)return;
const banner=root.querySelector('.dkpwa-install'),toast=root.querySelector('.dkpwa-toast'),dialog=root.querySelector('dialog'),install=root.querySelector('[data-pwa-install]');
let promptEvent=window.dkInstallPrompt||null,timer,busy=false,waitObserver=null;
const standalone=()=>matchMedia('(display-mode: standalone)').matches||matchMedia('(display-mode: fullscreen)').matches||navigator.standalone===true;
const ios=/iPhone|iPad|iPod/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
const iosSafari=ios&&/Safari/.test(navigator.userAgent)&&!/(CriOS|FxiOS|EdgiOS)/.test(navigator.userAgent);
let dismissed=false,installed=false;
try{sessionStorage.removeItem('dk-pwa-dismiss-v3');installed=localStorage.getItem('dk-pwa-installed-v2')==='1';}catch(_){}
function show(){
 if(!navigator.onLine||dismissed||installed||standalone()||!isSecureContext||(!promptEvent&&!iosSafari))return;
 if(document.documentElement.classList.contains('dkri-loading')){
  if(!waitObserver){waitObserver=new MutationObserver(()=>{if(!document.documentElement.classList.contains('dkri-loading')){waitObserver.disconnect();waitObserver=null;show();}});waitObserver.observe(document.documentElement,{attributes:true,attributeFilter:['class']});}return;
 }
 banner.hidden=false;
}
function notice(text,persistent){clearTimeout(timer);toast.textContent=text;toast.hidden=false;if(!persistent)timer=setTimeout(()=>toast.hidden=true,3500);}
function done(){window.dkInstallPrompt=null;installed=true;banner.hidden=true;promptEvent=null;try{localStorage.setItem('dk-pwa-installed-v2','1');}catch(_){} }
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();promptEvent=e;window.dkInstallPrompt=e;installed=false;try{localStorage.removeItem('dk-pwa-installed-v2');}catch(_){}show();});
window.addEventListener('appinstalled',()=>{done();notice('تم تثبيت الموقع');});
install.addEventListener('click',async()=>{
 if(busy||standalone())return;
 if(promptEvent){const p=promptEvent;promptEvent=null;window.dkInstallPrompt=null;busy=true;install.disabled=true;try{await p.prompt();const r=await p.userChoice;if(r.outcome==='accepted'){done();}else{banner.hidden=true;dismissed=true;}}catch(_){banner.hidden=true;notice('تعذر فتح نافذة التثبيت. حاولي مرة أخرى لاحقًا.');}finally{busy=false;install.disabled=false;}}
 else {root.querySelector('[data-pwa-help]').textContent=ios?'اضغطي مشاركة في Safari، ثم إضافة إلى الشاشة الرئيسية، ثم إضافة.':'إن لم تظهر نافذة التثبيت بعد، افتحي قائمة المتصفح ⋮ واختاري تثبيت الموقع أو إضافة إلى الشاشة الرئيسية. إن لم يظهر الخيار، افتحي الموقع في Chrome وتحققي من الاتصال.';if(!dialog.open)dialog.showModal();}
});
root.querySelector('[data-pwa-dismiss]').addEventListener('click',()=>{banner.hidden=true;dismissed=true;});
root.querySelector('[data-pwa-close]').addEventListener('click',()=>dialog.close());
window.addEventListener('offline',()=>notice('أنتِ دون اتصال — التصفح المحفوظ متاح'));
window.addEventListener('online',()=>notice('عاد الاتصال بالإنترنت'));
if(!navigator.onLine)notice('أنتِ دون اتصال — التصفح المحفوظ متاح');
show();
if('serviceWorker'in navigator&&isSecureContext){const register=()=>navigator.serviceWorker.register(root.dataset.worker,{updateViaCache:'none'}).catch(e=>console.warn('DK offline setup',e));if(document.readyState==='complete')register();else window.addEventListener('load',register,{once:true});}})();

/* V9: work only after the page is ready and the visitor is idle. */
(function(){'use strict';const root=document.getElementById('dkPwa');if(!root)return;const toast=root.querySelector('.dkpwa-toast');let timer;
function note(s){if(!toast)return;clearTimeout(timer);toast.textContent=s;toast.hidden=false;timer=setTimeout(()=>{if(toast.textContent===s)toast.hidden=true;},3000);}
if('serviceWorker'in navigator&&isSecureContext){let queue=[],seen=new Set(),running=false,scheduled=false,started=false,last=Date.now(),retries=new Map();
const conn=navigator.connection;const allowed=()=>navigator.onLine&&document.visibilityState==='visible'&&!conn?.saveData&&!/^(slow-)?2g$/.test(conn?.effectiveType||'');
function rpc(type,href){return new Promise(resolve=>{const worker=navigator.serviceWorker.controller;if(!worker){resolve(null);return;}const ch=new MessageChannel();const timeout=setTimeout(()=>{ch.port1.close();resolve(null)},20000);ch.port1.onmessage=e=>{clearTimeout(timeout);ch.port1.close();resolve(e.data)};worker.postMessage({type,href},[ch.port2]);});}
function enqueue(items){for(const href of items||[]){if(typeof href!=='string'||seen.has(href))continue;seen.add(href);queue.push(href);}}
function schedule(ms=1600){if(scheduled)return;scheduled=true;setTimeout(()=>{scheduled=false;if('requestIdleCallback'in window)requestIdleCallback(tick,{timeout:2500});else tick();},ms);}
async function tick(deadline){if(running||!allowed())return;if(Date.now()-last<2500||(deadline&&!deadline.didTimeout&&deadline.timeRemaining()<8)){schedule();return;}running=true;try{if(!started){const res=await rpc('DK_IDLE_LIST_V9');if(!res){schedule(5000);return;}started=true;enqueue(res.links);enqueue(performance.getEntriesByType('resource').map(x=>x.name).filter(x=>x.startsWith(new URL('./',root.dataset.worker).href+'assets/')));}
const href=queue.shift();if(!href)return;const res=await rpc('DK_IDLE_STEP_V9',href);if(res?.ok)enqueue(res.links);else if((retries.get(href)||0)<1){retries.set(href,1);queue.push(href);}if(queue.length)schedule(res?.busy?4000:1400);
}finally{running=false;}}
function activity(){last=Date.now();if(queue.length||!started)schedule(3000)}
for(const event of ['pointerdown','keydown','touchstart','scroll'])window.addEventListener(event,activity,{passive:true});
window.addEventListener('online',()=>schedule(3000));document.addEventListener('visibilitychange',()=>{if(allowed())schedule(3000)});navigator.serviceWorker.addEventListener('controllerchange',()=>{started=false;queue=[];seen.clear();schedule(5000)});conn?.addEventListener?.('change',()=>{if(allowed())schedule(3000)});if(document.readyState==='complete')schedule(5000);else window.addEventListener('load',()=>schedule(5000),{once:true});}
// Preview-only: block known write actions, leave browsing, filters, navigation and galleries usable.
const mutating='.dk-product__cart,.dk-quickcart__add,[data-dk-cart-product],#dcCheckout,#dcDemo,[data-act="plus"],[data-act="minus"],[data-act="remove"],[data-act="favorite"],[data-add],[data-buy],[data-add-to-cart],[data-add-cart],[data-add-bag],[data-bag],[data-favorite],[data-fav],[data-publish],[data-quick-question],[data-chat-send],[data-dk-logout],[data-pref],[data-theme-choice],.dkc-chat-send,.review-publish-button';
function stop(e){e.preventDefault();e.stopImmediatePropagation();note('يرجى الاتصال بالإنترنت لإتمام العملية');}
document.addEventListener('click',e=>{if(navigator.onLine)return;const t=e.target.closest('button,a,input');if(!t)return;if(t.matches(mutating)||t.closest('.dkc-quick-track')||t.closest('.dkc-chat-menu')||t.closest('.dkc-chat-confirm'))stop(e);},true);
document.addEventListener('submit',e=>{if(navigator.onLine)return;stop(e);},true);
window.addEventListener('offline',()=>{const banner=root.querySelector('.dkpwa-install');if(banner)banner.hidden=true;});
})();

/* V11: suspend decorative repeating CSS animations outside the viewport.
   Do not change keyframes, duration, CSS layout, transitions or finite entrance effects. */
(function(){
'use strict';
if(!('IntersectionObserver' in window)||!document.getAnimations||!window.CSSAnimation)return;
const targets=new Map(), owned=new Set();
const intro=el=>el.closest('#dkRoyalIntro');
function reconcile(el,entry){
 for(const a of entry.animations){
  if(a.playState==='idle'||a.playState==='finished'){entry.animations.delete(a);owned.delete(a);continue;}
  const shouldPause=!entry.visible||document.hidden;
  if(shouldPause){if(!owned.has(a)&&a.playState==='running'){try{a.pause();owned.add(a)}catch(_){}}}
  else if(owned.has(a)){owned.delete(a);if(a.playState==='paused'||a.pending)try{a.play()}catch(_){}}
 }
 if(!entry.animations.size){observer.unobserve(el);targets.delete(el);}
}
const observer=new IntersectionObserver(entries=>{for(const e of entries){const entry=targets.get(e.target);if(entry){entry.visible=e.isIntersecting;reconcile(e.target,entry);}}});
function track(a){
 if(!(a instanceof CSSAnimation)||!a.effect||a.effect.getTiming().iterations!==Infinity)return;
 let el=a.effect.target;
 if(!(el instanceof Element))el=el?.element;
 if(!(el instanceof Element)||intro(el)||el===document.documentElement||el===document.body||!el.isConnected)return;
 let entry=targets.get(el);
 if(!entry){entry={visible:true,animations:new Set()};targets.set(el,entry);observer.observe(el);}
 entry.animations.add(a);if(document.hidden)reconcile(el,entry);
}
function scan(){for(const a of document.getAnimations())track(a);for(const [el,entry] of targets){if(!el.isConnected){observer.unobserve(el);for(const a of entry.animations)owned.delete(a);targets.delete(el);}else reconcile(el,entry);}}
let scheduled=false;
function queue(){if(scheduled)return;scheduled=true;requestAnimationFrame(()=>{scheduled=false;scan();});}
document.addEventListener('animationstart',queue,true);
document.addEventListener('animationcancel',queue,true);
document.addEventListener('visibilitychange',()=>{for(const [el,entry] of targets)reconcile(el,entry);if(!document.hidden)queue();});
window.addEventListener('pageshow',queue);
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',queue,{once:true});else queue();
})();
