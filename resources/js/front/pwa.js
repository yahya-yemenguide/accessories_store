(function(){
'use strict';
const root=document.getElementById('dkPwa');if(!root)return;
const banner=root.querySelector('.dkpwa-install'),toast=root.querySelector('.dkpwa-toast'),dialog=root.querySelector('dialog'),install=root.querySelector('[data-pwa-install]');
let promptEvent=null,timer,busy=false,waitObserver=null;
const standalone=()=>matchMedia('(display-mode: standalone)').matches||matchMedia('(display-mode: fullscreen)').matches||navigator.standalone===true;
const ios=/iPhone|iPad|iPod/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
const iosSafari=ios&&/Safari/.test(navigator.userAgent)&&!/(CriOS|FxiOS|EdgiOS)/.test(navigator.userAgent);
let dismissed=false,installed=false;
try{dismissed=sessionStorage.getItem('dk-pwa-dismiss-v2')==='1';installed=localStorage.getItem('dk-pwa-installed-v2')==='1';}catch(_){}
function show(){
 if(dismissed||installed||standalone()||!isSecureContext||(!promptEvent&&!iosSafari))return;
 if(document.documentElement.classList.contains('dkri-loading')){
  if(!waitObserver){waitObserver=new MutationObserver(()=>{if(!document.documentElement.classList.contains('dkri-loading')){waitObserver.disconnect();waitObserver=null;show();}});waitObserver.observe(document.documentElement,{attributes:true,attributeFilter:['class']});}return;
 }
 banner.hidden=false;
}
function notice(text,persistent){clearTimeout(timer);toast.textContent=text;toast.hidden=false;if(!persistent)timer=setTimeout(()=>toast.hidden=true,3500);}
function done(){installed=true;banner.hidden=true;promptEvent=null;try{localStorage.setItem('dk-pwa-installed-v2','1');}catch(_){} }
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();promptEvent=e;installed=false;try{localStorage.removeItem('dk-pwa-installed-v2');}catch(_){}show();});
window.addEventListener('appinstalled',()=>{done();notice('تم تثبيت الموقع');});
install.addEventListener('click',async()=>{
 if(busy||standalone())return;
 if(promptEvent){const p=promptEvent;promptEvent=null;busy=true;install.disabled=true;try{await p.prompt();const r=await p.userChoice;if(r.outcome==='accepted'){done();}else{banner.hidden=true;dismissed=true;try{sessionStorage.setItem('dk-pwa-dismiss-v2','1');}catch(_){}}}catch(_){banner.hidden=true;notice('تعذر فتح نافذة التثبيت. حاولي مرة أخرى لاحقًا.');}finally{busy=false;install.disabled=false;}}
 else if(iosSafari){root.querySelector('[data-pwa-help]').textContent='اضغطي مشاركة في Safari، ثم إضافة إلى الشاشة الرئيسية، ثم إضافة.';if(!dialog.open)dialog.showModal();}
});
root.querySelector('[data-pwa-dismiss]').addEventListener('click',()=>{banner.hidden=true;dismissed=true;try{sessionStorage.setItem('dk-pwa-dismiss-v2','1');}catch(_){}});
root.querySelector('[data-pwa-close]').addEventListener('click',()=>dialog.close());
window.addEventListener('offline',()=>notice('أنتِ دون اتصال — المحتوى المحفوظ متاح',true));
window.addEventListener('online',()=>notice('عاد الاتصال بالإنترنت'));
if(!navigator.onLine)notice('أنتِ دون اتصال — المحتوى المحفوظ متاح',true);
if(iosSafari)show();
if(!('serviceWorker'in navigator)||!isSecureContext)return;async function register(){try{await navigator.serviceWorker.register(root.dataset.worker);const reg=await navigator.serviceWorker.ready;const send=()=>{const target=navigator.serviceWorker.controller||reg.active;if(!target)return;const assets=[...performance.getEntriesByType('resource').map(x=>x.name),...Array.from(document.images,x=>x.currentSrc||x.src)];target.postMessage({type:'DK_CACHE_VISITED',assets:[...new Set(assets)]});};if(document.readyState==='complete')send();else window.addEventListener('load',send,{once:true});navigator.serviceWorker.addEventListener('controllerchange',send,{once:true});}catch(e){console.warn('Dar Alkurdi offline setup:',e);}}register();})();
