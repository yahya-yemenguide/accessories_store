window.dkProductOptions={chooseOptions(id){if(!/^\d+$/.test(String(id)))return false;const u=new URL(document.body.dataset.cartUrl,location.href);u.searchParams.set('add',String(id));location.assign(u.href);return true},readLine(){return null}};

addEventListener('pageshow',e=>{if(e.persisted)location.reload()});

if(document.querySelector('#siteHeader')?.dataset.dkCustomer==='0'){try{for(let i=sessionStorage.length-1;i>=0;i--){const k=sessionStorage.key(i);if(k?.startsWith('dk-checkout-v3:'))sessionStorage.removeItem(k)}}catch{}}


(()=>{const tip=document.getElementById('dkProfileGuide'),target=document.querySelector('#siteHeader .dk-profile-orb');if(!tip||!target)return;document.body.append(tip);
let timer;const position=()=>{const r=target.getBoundingClientRect();tip.hidden=false;const x=Math.max(12,Math.min(innerWidth-tip.offsetWidth-12,r.left+r.width/2-tip.offsetWidth/2));tip.style.left=x+'px';tip.style.top=(r.bottom+25)+'px';tip.style.setProperty('--dk-tip-arrow',(r.left+r.width/2-x)+'px')};
const close=()=>{tip.hidden=true;clearTimeout(timer);removeEventListener('resize',position);removeEventListener('scroll',position)};
const show=()=>{position();addEventListener('resize',position,{passive:true});addEventListener('scroll',position,{passive:true});timer=setTimeout(close,16000)};
tip.querySelector('button').onclick=close;target.addEventListener('click',close,{once:true});document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
if(document.documentElement.classList.contains('dkri-loading'))addEventListener('dk:royal-ready',show,{once:true});else if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',show,{once:true});else show();
})();

