/* Live catalog navigation; retain the original cards, scroll and gold effects. */
(()=>{'use strict';
 const body=document.body,base=body.dataset.catalogUrl;if(!base)return;
 const link=(id)=>base.replace(/\/$/,'')+'/'+encodeURIComponent(id);
 const url=values=>{const u=new URL(base,location.href);Object.entries(values).forEach(([k,v])=>u.searchParams.set(k,v));return u.href};
 let favoritesList=[];const favorites=()=>favoritesList.slice();function sync(){document.querySelectorAll('[data-favorite],#featuredProducts .dk-product__heart').forEach(b=>{const id=b.closest('[data-id]')?.dataset.id||document.getElementById('dkDetails')?.dataset.id;if(!id)return;const on=favoritesList.includes(String(id));b.setAttribute('aria-pressed',String(on));const i=b.querySelector('i');if(i)i.className=on?'bi bi-heart-fill':'bi bi-heart'})}
 async function loadFavorites(){try{favoritesList=(await DarLive.get('customer/favorites/state')).ids;sync();window.dispatchEvent(new Event('dar:favorites'))}catch{}}
 window.DarCatalogFavorites={read:favorites,async toggle(id){id=String(id);const active=!favoritesList.includes(id);try{favoritesList=(await DarLive.post('customer/favorites/change',{id:Number(id),active})).ids;sync();window.dispatchEvent(new Event('dar:favorites'));return active}catch(e){DarLive.show(new Error('سجّلي الدخول لحفظ المفضلة، أو أعيدي المحاولة.'));return favoritesList.includes(id)}}};loadFavorites();
 async function request(endpoint,data){if(!endpoint)throw Error('رابط الخدمة غير متاح.');const headers={Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''};if(data)headers['Content-Type']='application/json';const response=await fetch(endpoint,{method:data?'POST':'GET',credentials:'same-origin',cache:'no-store',headers,body:data?JSON.stringify(data):undefined});let result;try{result=await response.json()}catch{throw Error('تعذر الاتصال بالخادم.')}if(!response.ok)throw Error(result.errors?Object.values(result.errors).flat().join(' — '):response.status>=500?'تعذر تنفيذ العملية.':result.message||'تعذر تنفيذ العملية.');return result}
 function badge(state){document.querySelectorAll('[data-dk-count],.cart-btn .badge-dot').forEach(el=>el.textContent=state.count)}
 window.DarCart={openProduct(id){const u=new URL(body.dataset.cartUrl,location.href);u.searchParams.set('add',String(id));location.assign(u.href)},state:()=>{const u=new URL(body.dataset.cartState,location.href);if(document.getElementById('dkCart'))u.searchParams.set('summary','1');return request(u.href)},change:async data=>{const s=await request(body.dataset.cartChange,data);badge(s);return s},badge};
 function ready(){
  sync();window.DarCart.state().then(badge).catch(()=>{});
  document.querySelectorAll('#featuredProducts [data-id],#akBestSellers [data-id]').forEach(card=>{
   const id=card.dataset.id,photo=card.querySelector('.dk-product__media,.ak-best__photo');if(!photo)return;
   if(!photo.querySelector('.dkc-detail-link')){const a=document.createElement('a');a.className='dkc-detail-link';a.href=link(id);a.textContent='عرض التفاصيل ←';photo.append(a)}


   card.querySelector('.dk-product__cart')?.addEventListener('click',()=>window.DarCart.openProduct(id));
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
 addEventListener('pageshow',()=>window.DarCart.state().then(badge).catch(()=>{}));
})();
