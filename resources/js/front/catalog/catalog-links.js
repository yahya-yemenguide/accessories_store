/* Live catalog navigation; retain the original cards, scroll and gold effects. */
(()=>{'use strict';
 const body=document.body,base=body.dataset.catalogUrl;if(!base)return;
 const link=(id)=>base.replace(/\/$/,'')+'/'+encodeURIComponent(id);
 const url=values=>{const u=new URL(base,location.href);Object.entries(values).forEach(([k,v])=>u.searchParams.set(k,v));return u.href};
 let favoritesList=[];const favorites=()=>favoritesList.slice();function sync(){document.querySelectorAll('[data-favorite],#featuredProducts .dk-product__heart').forEach(b=>{const id=b.closest('[data-id]')?.dataset.id||document.getElementById('dkDetails')?.dataset.id;if(!id)return;const on=favoritesList.includes(String(id));b.setAttribute('aria-pressed',String(on));const i=b.querySelector('i');if(i)i.className=on?'bi bi-heart-fill':'bi bi-heart'})}
 async function loadFavorites(){try{favoritesList=(await DarLive.get('customer/favorites/state')).ids;sync();window.dispatchEvent(new Event('dar:favorites'))}catch{}}
 window.DarCatalogFavorites={read:favorites,async toggle(id){id=String(id);const active=!favoritesList.includes(id);try{favoritesList=(await DarLive.post('customer/favorites/change',{id:Number(id),active})).ids;sync();window.dispatchEvent(new Event('dar:favorites'));return active}catch(e){DarLive.show(new Error('سجّلي الدخول لحفظ المفضلة، أو أعيدي المحاولة.'));return favoritesList.includes(id)}}};loadFavorites();
 async function request(endpoint,data){if(!endpoint)throw Error('رابط الخدمة غير متاح.');const headers={Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''};if(data)headers['Content-Type']='application/json';const response=await fetch(endpoint,{method:data?'POST':'GET',credentials:'same-origin',cache:'no-store',headers,body:data?JSON.stringify(data):undefined});let result;try{result=await response.json()}catch{throw Error('تعذر الاتصال بالخادم.')}if(!response.ok)throw Error(result.errors?Object.values(result.errors).flat().join(' — '):response.status>=500?'تعذر تنفيذ العملية.':result.message||'تعذر تنفيذ العملية.');return result}
 let toastTimer,toastEl,picking=false,dialog=null,sending=false,source=null,choice=null,product=null;
 const money=n=>window.DarDisplay?.money(n)??(String(n)+' ر.ي');
 const num=n=>window.DarDisplay?.number(n,0)??String(n);
 function notify(message,success=false){
  if(!toastEl){
   toastEl=document.createElement('aside');toastEl.className='dk-cart-toast';toastEl.hidden=true;toastEl.dir='rtl';
   toastEl.innerHTML='<i class="bi" aria-hidden="true"></i><span role="status" aria-live="polite"></span><a>عرض السلة <i class="bi bi-arrow-left"></i></a><button type="button" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>';
   toastEl.querySelector('a').href=body.dataset.cartUrl;toastEl.querySelector('button').onclick=()=>{toastEl.hidden=true};
   document.body.append(toastEl);
  }
  toastEl.classList.toggle('is-error',!success);
  toastEl.firstElementChild.className='bi bi-'+(success?'bag-check-fill':'exclamation-circle');
  toastEl.querySelector('[role=status]').textContent=message;
  toastEl.querySelector('a').hidden=!success;toastEl.hidden=false;clearTimeout(toastTimer);
  toastTimer=setTimeout(()=>{toastEl.hidden=true},success?5000:6500);
 }
 function setSourceBusy(button,on){if(!button)return;button.classList.toggle('dk-cart-busy',on);button.setAttribute('aria-busy',String(on));if(button.tagName==='BUTTON')button.disabled=on}
 function clearSource(){setSourceBusy(source,false);source=null}
 function badge(state){document.querySelectorAll('[data-dk-count],.cart-btn .badge-dot,[data-dk-dashboard-cart]').forEach(el=>{const next=String(state.count);if(el.textContent!==next){el.textContent=next;el.classList.remove('dk-cart-pop');void el.offsetWidth;el.classList.add('dk-cart-pop')}if(el.matches('.badge-dot'))el.setAttribute('aria-label',num(state.count)+' عناصر في السلة')});}
 let revision=0;
 async function state(){const u=new URL(body.dataset.cartState,location.href);if(document.getElementById('dkCart'))u.searchParams.set('summary','1');return request(u.href)}
 async function refreshBadge(){const before=revision;try{const s=await state();if(before===revision)badge(s)}catch{}}
 async function change(data){revision++;const s=await request(body.dataset.cartChange,data);revision++;badge(s);return s}
 async function add(id,qty=1){await change({variant_id:Number(id),qty:Number(qty),op:'add'});notify('تمت إضافة القطعة إلى السلة',true)}
 function ensureDialog(){
  if(dialog)return dialog;
  dialog=document.createElement('dialog');dialog.className='dk-quickcart';dialog.dir='rtl';dialog.setAttribute('aria-labelledby','dkQuickCartTitle');
  dialog.innerHTML='<div class="dk-quickcart__top"><div class="dk-quickcart__symbol"><i class="bi bi-bag-plus"></i></div><div><h2 id="dkQuickCartTitle">اختاري تفاصيل قطعتكِ</h2><p>حددي اللون أو المقاس المناسب</p></div><button type="button" class="dk-quickcart__close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></div><div class="dk-quickcart__product"><img alt="" width="60" height="60"><strong></strong></div><div class="dk-quickcart__options" role="group" aria-label="الخيارات المتاحة"></div><label class="dk-quickcart__qty">الكمية <input type="number" min="1" value="1" step="1" inputmode="numeric" disabled></label><p class="dk-quickcart__error" role="alert" hidden></p><button type="button" class="dk-quickcart__add" disabled><i class="bi bi-bag-plus"></i> إضافة إلى السلة</button>';
  document.body.append(dialog);const close=dialog.querySelector('.dk-quickcart__close'),qty=dialog.querySelector('input'),submit=dialog.querySelector('.dk-quickcart__add'),error=dialog.querySelector('.dk-quickcart__error');
  close.onclick=()=>{if(!sending)dialog.close()};
  dialog.addEventListener('cancel',e=>{if(sending)e.preventDefault()});
  dialog.addEventListener('click',e=>{if(e.target===dialog&&!sending)dialog.close()});
  dialog.addEventListener('close',()=>{choice=null;product=null;clearSource()});
  qty.addEventListener('input',()=>{submit.disabled=!choice||!qty.checkValidity()||!qty.value||sending;error.hidden=true});
  submit.onclick=async()=>{
   if(sending||!choice||!qty.value||!qty.checkValidity())return;
   sending=true;submit.disabled=true;close.disabled=true;qty.disabled=true;dialog.querySelectorAll('input[type=radio]').forEach(el=>el.disabled=true);error.hidden=true;
   try{await add(choice.id,Number(qty.value));dialog.close()}catch(e){error.textContent=e.message;error.hidden=false}
   finally{sending=false;close.disabled=false;if(dialog.open){qty.disabled=!choice;submit.disabled=!choice||!qty.checkValidity()||!qty.value;dialog.querySelectorAll('input[type=radio]').forEach(el=>el.disabled=el.dataset.unavailable==='1')}}
  };return dialog;
 }
 function selectProduct(p){
  const d=ensureDialog(),opts=d.querySelector('.dk-quickcart__options'),qty=d.querySelector('input[type=number]'),submit=d.querySelector('.dk-quickcart__add'),image=d.querySelector('img');
  product=p;choice=null;qty.value='1';qty.disabled=true;submit.disabled=true;d.querySelector('.dk-quickcart__error').hidden=true;d.querySelector('.dk-quickcart__product strong').textContent=p.name;
  image.src=p.image||body.dataset.brandImage||window.DarIdentity?.mark||'';image.onerror=()=>{image.onerror=null;image.hidden=true};image.hidden=false;
  opts.replaceChildren();p.variants.forEach(v=>{
   const label=document.createElement('label'),radio=document.createElement('input'),content=document.createElement('span'),name=document.createElement('strong'),price=document.createElement('small');
   radio.type='radio';radio.name='dkQuickVariant';radio.value=String(v.id);radio.disabled=v.available<=0;radio.dataset.unavailable=radio.disabled?'1':'0';label.className='dk-quickcart__option';name.textContent=[v.color,v.size].filter(Boolean).join(' · ')||'الخيار الأساسي';price.textContent=radio.disabled?'نفد المخزون':money(v.price);content.append(name,price);label.append(radio,content);opts.append(label);
   radio.addEventListener('change',()=>{if(!radio.checked)return;choice=v;qty.disabled=false;qty.max=String(v.available);qty.value='1';submit.disabled=false;d.querySelector('.dk-quickcart__error').hidden=true;if(v.image){image.src=v.image;image.hidden=false}else if(p.image){image.src=p.image;image.hidden=false}});
  });
  d.showModal();
 }
 async function openProduct(id,button){
  if(picking||dialog?.open||sending||!/^\d+$/.test(String(id)))return false;
  picking=true;source=button||null;setSourceBusy(source,true);
  try{
   const p=await request(link(id)+'/cart-options'),available=p.variants.filter(v=>v.available>0);
   if(!available.length){notify('هذه القطعة غير متوفرة حاليًا.');return false}
   if(p.variants.length===1){await add(available[0].id);return true}
   selectProduct(p);return true;
  }catch(e){notify(e.message);return false}
  finally{picking=false;if(!dialog?.open)clearSource()}
 }
 window.DarCart={openProduct,state,change,badge,notify};
 document.addEventListener('click',e=>{const b=e.target.closest('[data-dk-cart-product]');if(!b)return;e.preventDefault();e.stopPropagation();openProduct(b.dataset.dkCartProduct,b)});
 function ready(){
  sync();refreshBadge();
  document.querySelectorAll('#featuredProducts [data-id],#akBestSellers [data-id]').forEach(card=>{
   const id=card.dataset.id,photo=card.querySelector('.dk-product__media,.ak-best__photo');if(!photo)return;
   if(!photo.querySelector('.dkc-detail-link')){const a=document.createElement('a');a.className='dkc-detail-link';a.href=link(id);a.textContent='عرض التفاصيل ←';photo.append(a)}


   card.querySelector('.dk-product__cart')?.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();window.DarCart.openProduct(id,e.currentTarget)});
   card.querySelector('.dk-product__heart')?.addEventListener('click',()=>window.DarCatalogFavorites.toggle(id));
  });
  document.querySelectorAll('#ysHero .ys-hero__cta').forEach(a=>{if(a.getAttribute('href')==='#')a.href=base;a.removeAttribute('data-pending-feature');a.setAttribute('aria-label',a.textContent.trim())});
  const best=document.querySelector('.ak-best__heading');if(best&&!best.querySelector('.dkc-home-all')){const a=document.createElement('a');a.className='dkc-home-all';a.textContent='عرض جميع المنتجات الأكثر مبيعًا ←';a.href=url({popular:'1'});best.append(a)}
  document.querySelectorAll('#akfNav a').forEach(a=>{const hash=new URL(a.href).hash, map={'#categories':{},'#featured-products':{fresh:'1'},'#best-sellers':{popular:'1'}};if(Object.hasOwn(map,hash))a.href=url(map[hash])});
  const search=document.getElementById('frontSearchForm');if(search)search.action=base;
  // Existing homepage links to published sections; never link to a sample category.
  document.querySelectorAll('a[href*="#akOffers"]').forEach(a=>{if(new URL(a.href).pathname===location.pathname&&!document.querySelector('#akOffers'))a.href=url({mode:'offers'})});
  document.querySelectorAll('a[href*="#akBestSellers"]').forEach(a=>{if(new URL(a.href).pathname===location.pathname&&!document.querySelector('#akBestSellers'))a.href=url({popular:'1'})});
  document.querySelectorAll('a[href*="#darReviews"]').forEach(a=>{if(!document.querySelector('#darReviews'))a.hidden=true});
  document.querySelectorAll('a[href*="#featuredProducts"]').forEach(a=>{if(new URL(a.href).pathname===location.pathname&&!document.querySelector('#featuredProducts'))a.href=url({fresh:'1'})});
  document.querySelectorAll('a[href*="#luxuryCategories"]').forEach(a=>{if(new URL(a.href).pathname===location.pathname&&!document.querySelector('#luxuryCategories'))a.href=base});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
 addEventListener('pageshow',refreshBadge);
})();
