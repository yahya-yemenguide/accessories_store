/* Dar Al-Kurdi storefront theme. One preference, separate from admin. */
(()=>{'use strict';
if(window.DKTheme)return;
const doc=document, html=doc.documentElement, key='dkc-settings-v1', modes=['light','dark','system'];
const system=matchMedia('(prefers-color-scheme: dark)');
const read=()=>{try{const v=JSON.parse(localStorage.getItem(key)||'{}');return modes.includes(v?.theme)?v.theme:'light'}catch{return 'light'}};
let mode=read(),ready=false,compiled=false,frame=0,originalMeta=html.dataset.dkThemeOriginalMeta??doc.querySelector('meta[name="theme-color"]')?.content;
const scope='html[data-dk-theme="dark"]';
const excluded=/(?:\.dkri(?:\b|[-_])|#dkRoyalIntro\b|\.dak-rail(?:\b|[-_])|\.dks-mini(?:\b|[-_])|\.dk-theme-(?:toggle|drawer|auth)\b)/i;
const accent=/(?:[-_](?:gold|jewel|medal|medallion|emblem|seal|badge|avatar|orb|gem|crown|discount|selected|pill|symbol|stars?|coin|spark|check|cart|add|price-tag)(?:\b|[-_])|\.dk-account-cta\b|\[aria-(?:pressed|current|selected)\s*=\s*["']?(?:true|page)|\.is-active\b|\.active\b|:checked)/i;
const decor=/(?:gloss|shine|sweep|halo|spark|aura|glow|divider|ornament|ribbon|texture|shimmer|orbit|flare|ambient)/i;
const muted=/(?:muted|hint|placeholder|sub(?:title)?\b|caption|note|small\b|meta\b|description)/i;
const colorRx=/url\((?:"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|[^)])*\)|#[\da-f]{3,8}\b|rgba?\([^)]*\)|hsla?\([^)]*\)|\b(?:white|black|red|green|blue|gray|grey|silver|maroon|yellow|gold)\b/gi;
const names={white:[255,255,255],black:[0,0,0],red:[255,0,0],green:[0,128,0],blue:[0,0,255],gray:[128,128,128],grey:[128,128,128],silver:[192,192,192],maroon:[128,0,0],yellow:[255,255,0],gold:[255,215,0]};
const clamp=(x,min,max)=>Math.max(min,Math.min(max,x));
function parseColor(raw){
 const s=raw.toLowerCase();let c,a=1;
 if(s[0]==='#'){let h=s.slice(1);if(h.length===3||h.length===4)h=[...h].map(x=>x+x).join('');if(![6,8].includes(h.length))return null;c=[0,2,4].map(i=>parseInt(h.slice(i,i+2),16));if(h.length===8)a=parseInt(h.slice(6),16)/255;}
 else if(s.startsWith('rgb')){let t=s.slice(s.indexOf('(')+1,-1).trim().split(/\s*[,/]\s*|\s+/);if(t.length<3||t.length>4)return null;const n=(v,scale)=>v.endsWith('%')?parseFloat(v)*scale/100:parseFloat(v);c=t.slice(0,3).map(v=>n(v,255));if(t[3]!==undefined)a=n(t[3],1);}
 else if(s.startsWith('hsl')){let t=s.slice(s.indexOf('(')+1,-1).trim().split(/\s*[,/]\s*|\s+/);if(t.length<3||t.length>4||!t[1].endsWith('%')||!t[2].endsWith('%'))return null;let h=parseFloat(t[0]);if(t[0].endsWith('turn'))h*=360;else if(t[0].endsWith('rad'))h*=180/Math.PI;else if(t[0].endsWith('grad'))h*=.9;h=((h%360)+360)%360;let sat=parseFloat(t[1])/100,l=parseFloat(t[2])/100,ch=(1-Math.abs(2*l-1))*sat,x=ch*(1-Math.abs(h/60%2-1)),m=l-ch/2;c=(h<60?[ch,x,0]:h<120?[x,ch,0]:h<180?[0,ch,x]:h<240?[0,x,ch]:h<300?[x,0,ch]:[ch,0,x]).map(v=>(v+m)*255);if(t[3])a=t[3].endsWith('%')?parseFloat(t[3])/100:parseFloat(t[3]);}
 else if(names[s])c=names[s];else return null;
 if(![...c,a].every(Number.isFinite))return null;return [...c.map(v=>clamp(v,0,255)),clamp(a,0,1)];
}
const bright=c=>.2126*c[0]+.7152*c[1]+.0722*c[2];
const chroma=c=>Math.max(...c.slice(0,3))-Math.min(...c.slice(0,3));
const warm=c=>c[0]>=c[1]&&c[1]>c[2]+12&&c[0]>c[2]+25;
const ruby=c=>c[0]>c[1]*1.35&&c[0]>c[2]*1.12&&c[2]>=c[1]*.85&&c[1]<140;
const emerald=c=>c[1]>c[0]*1.16&&c[1]>c[2]*1.08;
const cool=c=>c[2]>c[0]*1.2&&c[2]>c[1]*1.05;
const rgba=(hex,a)=>a>=.995?hex:`rgba(${parseInt(hex.slice(1,3),16)},${parseInt(hex.slice(3,5),16)},${parseInt(hex.slice(5,7),16)},${Math.round(a*1000)/1000})`;
function colors(v){return [...v.matchAll(colorRx)].map(m=>parseColor(m[0])).filter(Boolean)}
function surface(c,sel){const l=bright(c),a=c[3];if(a<.08)return rgba('#d5a15f',a);if(l<115)return null;
 if((ruby(c)||emerald(c)||cool(c))&&l<170&&chroma(c)>70)return null;
 if(a<.55)return rgba('#b98a50',Math.min(a*.44,.22));
 if(decor.test(sel)&&a<.99)return rgba('#d6a45d',Math.min(a*.55,.48));
 // The brighter pearl surfaces become the raised dark-chocolate surfaces.
 const rgb=l>235?'#36251d':l>210?'#302018':l>175?'#422b20':'#503522';
 return rgba(rgb,a);
}
function textColor(c,sel){const l=bright(c),a=c[3];if(a===0||l>198)return null;
 if(ruby(c))return rgba('#f0a3ad',a);
 if(emerald(c))return rgba('#a3d5a9',a);
 if(cool(c))return rgba('#b7cceb',a);
 if(warm(c)&&l>105&&chroma(c)>45)return rgba('#eac17e',a);
 return rgba(muted.test(sel)||l>105?'#d9bea3':'#fff0d4',a);
}
function borderColor(c){const l=bright(c),a=c[3];if(a<.04||l<100)return null;if(ruby(c))return rgba('#9e4a55',a);if(emerald(c))return rgba('#638b66',a);return rgba(l>210?'#795439':l>160?'#9a7047':'#ad804b',a);}
function shadowColor(c){const l=bright(c),a=c[3];if(l<95)return rgba('#110b08',Math.min(a*1.1,1));if(l>200)return rgba('#d3a56c',a*.23);return rgba('#b1824a',a*.42);}
function varRole(p){const n=p.toLowerCase();if(/(?:^|[-_])(?:ink|text|muted|placeholder|font-color|choc|brown|dark|ck)(?:$|[-_])/.test(n)||['--rv-primary','--rv-dark','--front-brown-deep','--royal-ink'].includes(n))return 'text';if(/(?:border|line|edge|hairline)/.test(n))return 'border';if(/(?:shadow)/.test(n))return 'shadow';if(/(?:bg|background|panel|surface|wash|paper|pearl|rose)/.test(n))return 'bg';if(['--cream','--front-bg'].includes(n))return 'bg';return null;}
function role(p){if(p.startsWith('--'))return varRole(p);if(p==='color'||p==='-webkit-text-fill-color'||p==='caret-color'||p==='text-decoration-color')return 'text';if(p==='background'||p==='background-color'||p==='background-image')return 'bg';if(p==='box-shadow'||p==='text-shadow'||p==='-webkit-box-shadow')return 'shadow';if(p==='border'||p.startsWith('border-')&&!/(?:width|radius|style|spacing)$/.test(p)||p==='outline'||p==='outline-color'||p==='column-rule'||p==='column-rule-color')return 'border';return null;}
function transform(v,r,sel){return v.replace(colorRx,(t,offset,whole)=>{const c=parseColor(t);if(!c)return t;
 // A hex or color-like identifier inside a custom property name is not a color.
 if(/[-\w]/.test(whole[offset-1]||'')||/[-\w]/.test(whole[offset+t.length]||''))return t;
 const nv=r==='bg'?surface(c,sel):r==='text'?textColor(c,sel):r==='border'?borderColor(c):shadowColor(c);return nv||t;});}
function splitSelectors(s){let out=[],start=0,depth=0,quote='',esc=false;for(let i=0;i<s.length;i++){let c=s[i];if(esc){esc=false;continue}if(c==='\\'){esc=true;continue}if(quote){if(c===quote)quote='';continue}if(c==='"'||c==="'"){quote=c;continue}if(c==='('||c==='[')depth++;else if(c===')'||c===']')depth--;else if(c===','&&!depth){out.push(s.slice(start,i).trim());start=i+1;}}out.push(s.slice(start).trim());return out.filter(Boolean);}
function scoped(sel){if(excluded.test(sel)||/\bdata-dk-theme\b|\.dk-admin\b|:host\b/.test(sel))return null;if(/^:root(?=$|[.:[#\s>+~])/.test(sel))return sel.replace(/^:root/,scope);if(/^html(?=$|[.:[#\s>+~])/.test(sel))return sel.replace(/^html/,scope);return scope+' '+sel;}
function aliases(v,r){return v.replace(/var\(\s*(--[\w-]+)\s*\)/g,(all,n)=>n.startsWith('--dk-night-')?all:`var(--dk-night-${r}-${n.slice(2)},${all})`);}
function compileRule(rule){if(rule.type===1&&rule.style&&rule.selectorText){const s=rule.style, result=[];for(const sel of splitSelectors(rule.selectorText)){const prefix=scoped(sel);if(!prefix)continue;const bg=[s.getPropertyValue('background'),s.getPropertyValue('background-color'),s.getPropertyValue('background-image')].join(' '),fg=s.getPropertyValue('color'),cs=colors(bg).filter(c=>c[3]>.75),fs=colors(fg)[0],clip=s.getPropertyValue('background-clip')+' '+s.getPropertyValue('-webkit-background-clip');
 const goldFill=(accent.test(sel)&&cs.length&&cs.every(c=>bright(c)>105)&&cs.some(c=>warm(c)&&chroma(c)>48))||/var\(--(?:gold|dk-gold)\)/.test(bg);
 const metal=goldFill&&!/\b(?:input|textarea|select)\b|(?:card|panel|sheet|dialog|form|search|container|toolbar|section)(?:\b|[-_])/.test(sel.replace(/\[.*?\]/g,''));
 const keepText=metal&&(fs?bright(fs)<125:/var\(--[\w-]*(?:ink|brown|choc|text|dark|ck)\b/.test(fg));
 const keepBg=metal||/\btext\b/.test(clip)||fg.trim()==='transparent';
 const declarations=[];for(let i=0;i<s.length;i++){const p=s.item(i),v=s.getPropertyValue(p);if(!v)continue;const priority=s.getPropertyPriority(p)?' !important':'';
 if(p.startsWith('--')){if(p.startsWith('--dk-night-')||(!colors(v).length&&!v.includes('var(')))continue;for(const r of ['bg','text','border','shadow'])declarations.push('--dk-night-'+r+'-'+p.slice(2)+':'+aliases(transform(v,r,sel),r)+priority+';');
 // Web-component palettes are consumed by the shadow DOM, not by these rules.
 const r=varRole(p);if(/emoji-picker|\.iti\b/.test(sel)&&r)declarations.push(p+':'+transform(v,r,sel)+priority+';');continue;}
 if(p==='scrollbar-color'){if(v.trim()!=='auto')declarations.push(p+':#b78a52 #261a14'+priority+';');continue;}const r=role(p);if(!r)continue;const next=(r==='bg'&&keepBg)||(r==='text'&&keepText)?v:aliases(transform(v,r,sel),r);declarations.push(p+':'+next+priority+';');}
 if(declarations.length)result.push(prefix+'{'+declarations.join('')+'}');}return result.join('\n');}
 // Preserve responsive and feature queries, never alter keyframes or font files.
 if((rule.type===4||rule.type===12)&&rule.cssRules){const pre=rule.cssText.slice(0,rule.cssText.indexOf('{'));const inner=[...rule.cssRules].map(compileRule).filter(Boolean).join('\n');return inner?pre+'{'+inner+'}':'';}return '';}
function build(){let css=[];for(const sheet of [...doc.styleSheets]){const node=sheet.ownerNode;if(!node||node.tagName!=='STYLE'||node.hasAttribute('data-dk-theme-style')||node.id==='dkDarkCompiled')continue;try{for(const rule of sheet.cssRules){const text=compileRule(rule);if(text)css.push(text);}}catch(e){console.warn('DK theme: stylesheet skipped',e);}}
 let style=doc.getElementById('dkDarkCompiled');if(!style){style=doc.createElement('style');style.id='dkDarkCompiled';const marker=doc.querySelector('style[data-dk-theme-style]');if(marker)marker.before(style);else doc.head.append(style)}style.textContent='@media screen{\n'+css.join('\n')+'\n}';compiled=true;}
function paintButtons(){const isDark=html.dataset.dkTheme==='dark';doc.querySelectorAll('[data-dk-theme-toggle]').forEach(b=>{b.setAttribute('aria-pressed',String(isDark));const label=isDark?'تفعيل الوضع النهاري':'تفعيل الوضع الليلي';b.setAttribute('aria-label',label);b.title=label;const i=b.querySelector('[data-dk-theme-icon]');if(i)i.className='bi bi-'+(isDark?'sun':'moon-stars');const t=b.querySelector('[data-dk-theme-label]');if(t)t.textContent=isDark?'الوضع النهاري':'الوضع الليلي';});}
function apply(){const dark=mode==='dark'||mode==='system'&&system.matches;html.dataset.dkTheme=dark?'dark':'light';html.dataset.dkThemeMode=mode;const meta=doc.querySelector('meta[name="theme-color"]');if(meta){if(originalMeta===undefined)originalMeta=meta.content;meta.content=dark?'#17110e':originalMeta;}if(dark&&ready&&!compiled)build();paintButtons();doc.dispatchEvent(new CustomEvent('dk:theme-change',{detail:{mode,dark}}));}
let themeWrite=Promise.resolve();
function set(next,options={}){if(!modes.includes(next))return false;mode=next;if(options.persist!==false){try{let saved=JSON.parse(localStorage.getItem(key)||'{}');if(!saved||typeof saved!=='object'||Array.isArray(saved))saved={};localStorage.setItem(key,JSON.stringify({...saved,theme:mode}));}catch(e){console.warn('DK theme: preference could not be saved',e);}if(window.DarCustomerPreferences&&window.DarLive){const wanted=mode;themeWrite=themeWrite.catch(()=>{}).then(()=>DarLive.post('customer/preferences',{theme:wanted})).then(r=>{window.DarCustomerPreferences={...window.DarCustomerPreferences,...r.preferences};}).catch(e=>console.warn('DK theme: server preference could not be saved',e));}}apply();return true;}
function toggle(){set(html.dataset.dkTheme==='dark'?'light':'dark');}
window.DKTheme={set,get:()=>mode,toggle,refresh:()=>{mode=read();apply();}};
function button(cls,label){const b=doc.createElement('button');b.type='button';b.className=cls;b.dataset.dkThemeToggle='';const i=doc.createElement('i');i.dataset.dkThemeIcon='';i.setAttribute('aria-hidden','true');b.append(i);if(label){const t=doc.createElement('span');t.dataset.dkThemeLabel='';b.append(t);}return b;}
function init(){if(ready)return;ready=true;
 const drawer=doc.querySelector('#mobileSidebar .sidebar-nav');if(drawer&&!drawer.querySelector('[data-dk-theme-toggle]'))drawer.append(button('dk-theme-drawer',true));
 // Auth has no storefront header: insert a matching control by each return link.
 if(doc.body.classList.contains('dk-auth-page'))doc.querySelectorAll('.dk-auth-home').forEach(a=>a.after(button('dk-theme-auth',true)));
 doc.addEventListener('click',e=>{const b=e.target.closest?.('[data-dk-theme-toggle]');if(b){e.preventDefault();toggle();}});
 // Compile every parsed page stylesheet before showing the storefront.
 try{apply();}finally{delete html.dataset.dkThemePending;}
 // Page-specific CSS is normally inline; only refresh if a genuinely new style is added.
 if(window.MutationObserver){const observer=new MutationObserver(records=>{const changed=records.some(r=>[...r.addedNodes].some(n=>n.nodeType===1&&n.tagName==='STYLE'&&!n.hasAttribute('data-dk-theme-style')&&n.id!=='dkDarkCompiled'));if(!changed)return;compiled=false;if(html.dataset.dkTheme==='dark'){cancelAnimationFrame(frame);frame=requestAnimationFrame(build);}});observer.observe(doc.documentElement,{childList:true,subtree:true});}
}
apply();system.addEventListener?.('change',()=>{if(mode==='system')apply()});window.addEventListener('storage',e=>{if(e.key===key||e.key===null){mode=read();apply();}});window.addEventListener('pageshow',()=>{mode=read();apply();});
if(doc.readyState==='loading'){
 // The DOM is complete at interactive; do not wait for external deferred modules.
 doc.addEventListener('readystatechange',()=>{if(doc.readyState!=='loading')init()});
 doc.addEventListener('DOMContentLoaded',init,{once:true});
}else init();
})();

/* Storefront royal back-to-top: independent of theme, AJAX and draft storage. */
(()=>{'use strict';
 const doc=document;
 function initRoyalTop(){
  if(!doc.body?.classList.contains('front-body')||doc.getElementById('dkRoyalTop'))return;
  const button=doc.createElement('button');button.type='button';button.id='dkRoyalTop';button.className='dk-royal-top';
  button.setAttribute('aria-label','العودة إلى أعلى الصفحة');button.title='العودة إلى أعلى الصفحة';button.tabIndex=-1;button.setAttribute('aria-hidden','true');
  button.innerHTML='<svg class="dk-royal-top__ring" viewBox="0 0 56 56" aria-hidden="true"><circle class="dk-royal-top__track" cx="28" cy="28" r="25"/><circle class="dk-royal-top__progress" cx="28" cy="28" r="25" pathLength="100"/></svg><svg class="dk-royal-top__arrow" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 7-7 7 7M8 5l4-4 4 4M12 5v16"/></svg><span class="dk-royal-top__gem" aria-hidden="true"></span>';
  doc.body.append(button);const progress=button.querySelector('.dk-royal-top__progress');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');let frame=0,lastVisible=false,lastClearance=-1,lastPercent=-1;
  function paint(){frame=0;const scrolling=doc.scrollingElement||doc.documentElement;const y=Math.max(0,scrolling.scrollTop);const max=Math.max(0,scrolling.scrollHeight-scrolling.clientHeight);const visible=y>Math.max(260,Math.min(420,innerHeight*.45))&&max>0;
   if(visible!==lastVisible){lastVisible=visible;button.classList.toggle('is-visible',visible);button.tabIndex=visible?0:-1;button.setAttribute('aria-hidden',String(!visible));if(!visible&&doc.activeElement===button)button.blur();}
   const pct=max?Math.max(0,Math.min(100,Math.round(y/max*100))):0;if(pct!==lastPercent){lastPercent=pct;progress.style.strokeDashoffset=String(100-pct);}
   // Clear fixed account navigation and the cart checkout bar, if actually visible.
   let clearance=0;for(const el of doc.querySelectorAll('.dka-dock,.dc-summary .dc-total,.dc-summary .dc-checkout')){const cs=getComputedStyle(el);if(cs.position!=='fixed'||cs.display==='none'||cs.visibility==='hidden'||!el.getClientRects().length)continue;const r=el.getBoundingClientRect();if(r.bottom>0&&r.top<innerHeight&&r.bottom>=innerHeight-50)clearance=Math.max(clearance,Math.ceil(innerHeight-r.top));}
   if(clearance!==lastClearance){lastClearance=clearance;button.style.setProperty('--dk-top-clearance',clearance+'px');}
  }
  function schedule(){if(!frame)frame=requestAnimationFrame(paint);}
  button.addEventListener('click',()=>{window.scrollTo({top:0,behavior:reduced.matches?'instant':'smooth'});});
  window.addEventListener('scroll',schedule,{passive:true});window.addEventListener('resize',schedule,{passive:true});window.addEventListener('pageshow',schedule);window.addEventListener('load',schedule,{once:true});window.addEventListener('dk:royal-ready',schedule);schedule();
 }
 if(doc.readyState==='loading')doc.addEventListener('DOMContentLoaded',initRoyalTop,{once:true});else initRoyalTop();
})();
