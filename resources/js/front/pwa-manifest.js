/* Register the event early, before the document finishes loading. */
(function(){
'use strict';
window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();window.dkInstallPrompt=e;});
const meta=document.querySelector('meta[name="dk-pwa-base"]');if(!meta)return;
const base=new URL('./',meta.content), absolute=p=>new URL(p,base).href;
const manifest={id:base.href,name:'دار الكردي للإكسسوارات',short_name:'دار الكردي',description:'أناقة تليق بذوقك',lang:'ar',dir:'rtl',start_url:base.href,scope:base.href,display:'standalone',background_color:'#35190f',theme_color:'#35190f',icons:[{src:absolute('pwa-icons/icon-192.png?v=gold5'),sizes:'192x192',type:'image/png',purpose:'any'},{src:absolute('pwa-icons/icon-512.png?v=gold5'),sizes:'512x512',type:'image/png',purpose:'any'},{src:absolute('pwa-icons/icon-maskable.png?v=gold5'),sizes:'512x512',type:'image/png',purpose:'maskable'}]};
const link=document.createElement('link');link.rel='manifest';link.crossOrigin='use-credentials';
// The normal URL is preferred for browser compatibility. Validate it with credentials.
fetch(absolute('manifest.webmanifest?v=gold5'),{credentials:'include',cache:'no-cache'}).then(async r=>{if(!r.ok)throw Error('Manifest HTTP '+r.status);const m=await r.json();if(!m.name||!m.icons||!m.start_url)throw Error('Incomplete manifest');link.href=absolute('manifest.webmanifest?v=gold5');document.head.appendChild(link);}).catch(()=>{link.removeAttribute('crossorigin');link.href=URL.createObjectURL(new Blob([JSON.stringify(manifest)],{type:'application/manifest+json'}));document.head.appendChild(link);});
})();
