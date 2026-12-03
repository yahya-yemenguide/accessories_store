(()=>{'use strict';const root=document.querySelector('#dkCart');if(!root)return;const $=s=>root.querySelector(s),templates=[...root.querySelectorAll('template.dc-product')],products=new Map(templates.map(t=>[t.dataset.id,t])),load=(k,d)=>{try{return JSON.parse(localStorage.getItem(k))??d}catch{return d}},money=n=>n.toLocaleString('ar-YE')+' ر.ي';let raw=load('dkc-bag',{}),bag=Object.fromEntries(Object.entries(raw&&typeof raw==='object'?raw:{}).filter(([id,n])=>products.has(window.dkProductOptions.readLine(id)?.id)&&Number(n)>0).map(([id,n])=>[id,Math.min(99,Math.floor(Number(n)))])),selected=new Set(Object.keys(bag)),undo=null,timer;function save(){try{localStorage.setItem('dkc-bag',JSON.stringify(bag));return true}catch{notify('تعذر حفظ التغييرات في المتصفح');return false}}function notify(msg,action=null){undo=action;const t=$('#dcToast');t.hidden=false;t.querySelector('span').textContent=msg;t.querySelector('button').hidden=!action;clearTimeout(timer);timer=setTimeout(()=>{t.hidden=true;undo=null},6000)}function render(){const rows=$('#dcRows');rows.replaceChildren();let total=0,saving=0,count=0,chosen=0;for(const [id,n] of Object.entries(bag)){const line=window.dkProductOptions.readLine(id);const t=products.get(line.id);if(!t)continue;const el=t.content.firstElementChild.cloneNode(true),p=+t.dataset.price,old=+t.dataset.old;el.dataset.id=id;
if(line.label){
    const size=document.createElement('small');
    size.textContent=line.label;
    el.querySelector('.dc-info h3').after(size);
    el.querySelector('.dc-select').setAttribute('aria-label','تحديد '+el.querySelector('h3').textContent+'، '+line.label);
}
count+=n;el.querySelector('output').textContent=n;el.querySelector('.dc-select').checked=selected.has(id);el.querySelector('[data-act=minus]').disabled=n<=1;el.querySelector('[data-act=plus]').disabled=n>=99;el.querySelector('.dc-item-total').textContent=money(p*n);if(selected.has(id)){chosen+=n;total+=p*n;saving+=Math.max(0,old-p)*n}rows.append(el)}const keys=Object.keys(bag),all=$('#dcAll');all.checked=keys.length>0&&keys.every(id=>selected.has(id));all.indeterminate=!all.checked&&keys.some(id=>selected.has(id));$('#dcCount').textContent=`(${chosen} من ${count})`;$('#dcSubtotal').textContent=money(total+saving);$('#dcSaving').textContent='− '+money(saving);$('#dcChosen').textContent=chosen;$('#dcSavingRow').hidden=!saving;$('#dcTotal').textContent=money(total);$('#dcCheckout').disabled=!chosen;$('#dcGrid').hidden=!keys.length;$('#dcEmpty').hidden=!!keys.length;document.querySelectorAll('.cart-btn .badge-dot').forEach(b=>b.textContent=count)}function remove(id,favorite){const n=bag[id],was=selected.has(id);if(favorite){try{let f=load('dkc-favorites',[]);if(!Array.isArray(f))f=[];localStorage.setItem('dkc-favorites',JSON.stringify([...new Set([...f,window.dkProductOptions.readLine(id).id])]))}catch{notify('تعذر حفظ المفضلة');return}}delete bag[id];selected.delete(id);save();render();notify(favorite?'نُقلت القطعة إلى المفضلة':'حُذفت القطعة',()=>{bag[id]=Math.min(99,(bag[id]||0)+n);if(was)selected.add(id);save();render()})}root.addEventListener('change',e=>{if(e.target.id==='dcAll'){selected=e.target.checked?new Set(Object.keys(bag)):new Set();render()}else if(e.target.matches('.dc-select')){const id=e.target.closest('.dc-item').dataset.id;e.target.checked?selected.add(id):selected.delete(id);render()}});root.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const row=b.closest('.dc-item');if(row){const id=row.dataset.id,a=b.dataset.act;if(a==='remove'||a==='favorite')return remove(id,a==='favorite');if(a==='plus'||a==='minus'){bag[id]=Math.max(1,Math.min(99,bag[id]+(a==='plus'?1:-1)));save();render()}}else if(b.id==='dcDemo'){bag={'2':1,'4':1,'6:7':1};selected=new Set(Object.keys(bag));save();render();notify('أضيفت قطع تجريبية')}else if(b.id==='dcCheckout'){const ids=Object.keys(bag).filter(id=>selected.has(id));if(!ids.length)return;try{sessionStorage.setItem('dkc-checkout-selection',JSON.stringify(ids));const base=document.body.dataset.catalogUrl;if(!base)throw Error();location.assign(base.replace(/\/products\/?$/,'/checkout'));}catch{notify('تعذر فتح إتمام الطلب');}}else if(b.closest('#dcToast')&&undo){const fn=undo;undo=null;$('#dcToast').hidden=true;fn()}});window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});render();const sticky=document.getElementById('frontStickyShell');function fitHeader(){if(!sticky)return;const h=sticky.getBoundingClientRect().height;root.style.setProperty('--dc-sticky-height',h+'px');const top=root.getBoundingClientRect().top+window.scrollY;const headerBottom=sticky.getBoundingClientRect().bottom+window.scrollY;if(window.scrollY<5){const existing=parseFloat(root.style.marginTop)||0;root.style.marginTop=Math.max(0,headerBottom-top+existing+12)+'px';}}fitHeader();window.addEventListener('load',fitHeader);window.addEventListener('resize',fitHeader);})();

/* Hide the mobile checkout bar as soon as the footer enters the viewport. */
(()=>{'use strict';
  const cart=document.getElementById('dkCart');
  if(!cart)return;
  const main=cart.closest('main');
  const footer=main?.nextElementSibling || document.querySelector('footer');
  if(!footer)return;
  const mobile=window.matchMedia('(max-width:850px)');
  let frame=0;
  function update(){
    frame=0;
    const rect=footer.getBoundingClientRect();
    const viewportBottom=window.visualViewport ? window.visualViewport.offsetTop+window.visualViewport.height : window.innerHeight;
    cart.classList.toggle('dc-footer-visible',mobile.matches && rect.height>0 && rect.top<=viewportBottom && rect.bottom>0);
  }
  function schedule(){if(!frame)frame=requestAnimationFrame(update);}
  window.addEventListener('scroll',schedule,{passive:true,capture:true});
  window.addEventListener('resize',schedule,{passive:true});
  window.addEventListener('load',schedule);
  window.addEventListener('pageshow',schedule);
  window.visualViewport?.addEventListener('resize',schedule);
  window.visualViewport?.addEventListener('scroll',schedule);
  mobile.addEventListener('change',schedule);
  if('ResizeObserver' in window){const observer=new ResizeObserver(schedule);observer.observe(cart);observer.observe(footer);}
  update();
})();
