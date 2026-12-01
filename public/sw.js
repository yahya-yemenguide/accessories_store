'use strict';
const BASE=new URL('./',self.location.href), PREFIX='dk-pwa-'+BASE.pathname+'-', PAGES=PREFIX+'pages-v8', ASSETS=PREFIX+'assets-v8';
const url=p=>new URL(p,BASE).href, inside=u=>u.origin===BASE.origin&&u.pathname.startsWith(BASE.pathname), path=u=>u.pathname.slice(BASE.pathname.length).replace(/\/$/,'');
const publicPaths=['','products',...Array.from({length:7},(_,i)=>'products/'+(i+1)),'information',...['about','faq','privacy','terms','shipping','returns'].map(x=>'information/'+x)];
const demoPaths=['cart','checkout','customer/account','customer/panel',...['profile','orders','favorites','chat','settings'].map(x=>'customer/panel/'+x),'customer/notifications'];
const pages=[...publicPaths,...demoPaths];
const isPage=u=>inside(u)&&!u.search&&pages.includes(path(u));
const isAsset=u=>inside(u)&&/^(?:assets\/(?:images\/front|vendor|fonts)\/|pwa-icons\/|offline\.(?:css|js)$)/.test(path(u));
const type=r=>(r.headers.get('Content-Type')||'').toLowerCase();
const valid=r=>r&&r.ok&&!r.redirected&&r.type!=='opaque'&&r.headers.get('X-DK-Private')!=='1';
const blocked=r=>/no-store/i.test(r.headers.get('Cache-Control')||'');
const challenge=html=>/aes\.js|document\.cookie\s*=\s*["']__test/i.test(html);
const key=u=>url(path(u));
async function cachePut(name,k,r){try{await (await caches.open(name)).put(k,r.clone());return true}catch(e){console.warn('DK cache',e);return false}}
function assetType(u,r,d=''){if(!valid(r))return false;const t=type(r),p=u.pathname.toLowerCase();if(/html|json/.test(t))return false;if(d==='image'||/\.(png|webp|jpe?g|gif|svg|avif|ico)$/.test(p))return t.startsWith('image/')||t.includes('octet-stream');if(d==='style'||p.endsWith('.css'))return t.includes('text/css');if(d==='script'||p.endsWith('.js'))return /javascript|ecmascript/.test(t);if(d==='font'||/\.(woff2?|ttf|otf)$/.test(p))return /font|woff|octet-stream|application\/binary/.test(t);return false;}
async function savePage(u,r){if(!isPage(u)||!valid(r)||blocked(r)||!type(r).includes('text/html'))return null;if(demoPaths.includes(path(u))&&r.headers.get('X-DK-Offline-Preview')!=='browser-demo-v8')return null;const html=await r.clone().text();if(challenge(html)||!/id=["']dkPwa["']/.test(html)||/name=["'](?:_token|csrf-token)["']/i.test(html))return null;return await cachePut(PAGES,key(u),r)?html:null;}
async function oldAsset(u){for(const k of await caches.keys()){if(!k.startsWith(PREFIX)||!k.includes('assets-')||k===ASSETS)continue;const r=await (await caches.open(k)).match(u.href);if(assetType(u,r))return r;}return null;}
function extract(html,href){const result=new Set();const add=s=>{try{const u=new URL(s.replace(/&amp;/g,'&').replace(/\\\//g,'/'),href);if(isAsset(u))result.add(u.href)}catch(_){}};for(const m of html.matchAll(/(?:\b(?:src|href|data-src|data-image|poster)\s*=\s*["']([^"']+)["']|url\(\s*["']?([^\s"')]+)["']?\s*\)|@import\s*["']([^"']+)["'])/gi))add(m[1]||m[2]||m[3]);for(const m of html.matchAll(/\b(?:srcset|data-srcset)\s*=\s*["']([^"']+)["']/gi))for(const s of m[1].split(','))add(s.trim().split(/\s+/)[0]);for(const m of html.matchAll(/https?:\/\/[^\s"'<>),]+?\/assets\/[^\s"'<>),]+\.(?:webp|png|jpg|jpeg|svg|woff2?|ttf|otf)(?:\?[^\s"'<>),]*)?/gi))add(m[0]);return [...result];}
// V9: one background request at a time, never fetch every page on load.
const core=['assets/vendor/bootstrap/css/bootstrap.rtl.min.css','assets/vendor/bootstrap-icons/bootstrap-icons.min.css','assets/fonts/fonts.css'];
const fetchLocal=href=>fetch(href,{credentials:'include',cache:'default',signal:AbortSignal.timeout(15000)});
let activeJob=null;
async function step(href){const u=new URL(href,BASE);if(!isPage(u)&&!isAsset(u))return {ok:false,links:[]};
 if(isPage(u)){const c=await caches.open(PAGES);let r=await c.match(key(u));let html=r?await r.clone().text():null;
 // Refresh each old HTML once so the saved page also contains the faster scripts.
 if(!html||!html.includes('DK_IDLE_STEP_V9')){try{const fresh=await fetchLocal(u.href);const saved=await savePage(u,fresh);if(saved)html=saved;}catch(_){} }
 return {ok:!!html,links:html?extract(html,u.href):[]};}
 const c=await caches.open(ASSETS);let r=await c.match(u.href);if(!assetType(u,r)){try{r=await fetchLocal(u.href);}catch(_){r=null;}if(!assetType(u,r))r=await oldAsset(u);if(!assetType(u,r))return {ok:false,links:[]};await cachePut(ASSETS,u.href,r);}
 return {ok:true,links:type(r).includes('text/css')?extract(await r.clone().text(),u.href):[]};
}
const minimal=()=>new Response(`<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>دار الكردي</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#faf0e0;color:#4b2918;font:17px Arial;text-align:center}main{padding:24px}a,button{display:inline-block;padding:12px 20px;margin:7px;border:1px solid #bc8c4b;border-radius:12px;background:#f1d6a2;color:#4b2918;text-decoration:none}</style><main><h2>هذه الصفحة لم تُحفظ بعد</h2><p>اتصلي بالإنترنت لإكمال تحميلها.</p><a href="${url('')}">العودة للمتجر</a><button onclick="location.reload()">إعادة المحاولة</button></main></html>`,{status:503,headers:{'Content-Type':'text/html; charset=utf-8'}});
self.addEventListener('install',e=>e.waitUntil(self.skipWaiting()));
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
async function navigate(req,u,e){const c=await caches.open(PAGES);try{const r=await fetch(req);if(isPage(u)&&r.ok&&type(r).includes('text/html')){const copy=r.clone();e.waitUntil(savePage(u,copy).catch(()=>{}));}return r;}catch(_){if(isPage(u)){const cached=await c.match(key(u));if(cached)return cached;if(publicPaths.includes(path(u)))for(const k of await caches.keys()){if(!k.startsWith(PREFIX)||!k.includes('pages-')||k===PAGES)continue;const r=await (await caches.open(k)).match(key(u));if(r&&valid(r)&&!challenge(await r.clone().text()))return r;}}return minimal();}}
async function asset(req,u,e){const c=await caches.open(ASSETS);const cached=await c.match(u.href);if(assetType(u,cached,req.destination))return cached;try{const r=await fetch(req);if(assetType(u,r,req.destination)){const copy=r.clone();e.waitUntil(cachePut(ASSETS,u.href,copy));return r;}return await oldAsset(u)||r;}catch(_){return await oldAsset(u)||Response.error();}}
self.addEventListener('fetch',e=>{const r=e.request,u=new URL(r.url);if(r.method!=='GET'||!inside(u)||r.headers.has('Range'))return;if(r.mode==='navigate'){e.respondWith(navigate(r,u,e));return;}if(isAsset(u)&&['image','style','script','font'].includes(r.destination))e.respondWith(asset(r,u,e));});
self.addEventListener('message',e=>{if(!e.source?.url||!inside(new URL(e.source.url)))return;const port=e.ports[0];if(!port)return;if(e.data?.type==='DK_IDLE_LIST_V9'){port.postMessage({links:[...core,...pages].map(url)});return;}if(e.data?.type!=='DK_IDLE_STEP_V9')return;if(activeJob){port.postMessage({busy:true});return;}try{const href=new URL(e.data.href,BASE).href;activeJob=step(href).then(r=>port.postMessage(r),()=>port.postMessage({ok:false,links:[]})).finally(()=>activeJob=null);e.waitUntil(activeJob);}catch(_){port.postMessage({ok:false,links:[]});}});
