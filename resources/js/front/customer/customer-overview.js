(()=>{'use strict';const root=document.querySelector('.dk-overview');if(!root)return;
const number=n=>window.DarDisplay?.number(n,0)??String(n);
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
root.querySelectorAll('[data-dkov-count]').forEach(el=>{
  const target=Number(el.dataset.dkovCount);if(!target||reduced){el.textContent=number(target);return}
  const start=performance.now();function frame(now){const t=Math.min((now-start)/650,1);el.textContent=number(Math.round(target*(1-Math.pow(1-t,3))));if(t<1)requestAnimationFrame(frame)}requestAnimationFrame(frame);
});
})();
