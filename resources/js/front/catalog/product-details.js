(()=>{'use strict';const root=document.getElementById('dkDetails');if(!root)return;
 const $=s=>root.querySelector(s),options=[...root.querySelectorAll('[name=variant]')],qtyEl=$('#dkdQty'),buy=$('[data-buy]'),photo=$('.dkd-photo img'),lightbox=$('#dkdLightbox'),fav=$('[data-favorite]'),id=root.dataset.id;let qty=1,busy=false,timer;
 const chosen=()=>options.find(v=>v.checked),money=n=>Number(n).toLocaleString('ar-YE',{maximumFractionDigits:2})+' ر.ي';
 function toast(t){const el=$('.dkd-toast');el.textContent=t;el.hidden=false;clearTimeout(timer);timer=setTimeout(()=>el.hidden=true,3000)}
 function render(changeImage=false){const v=chosen(),stock=Number(v?.dataset.stock||0);qty=Math.max(1,Math.min(stock||1,qty));qtyEl.textContent=qty;buy.disabled=!stock||busy;$('[data-qty="-1"]').disabled=qty<=1;$('[data-qty="1"]').disabled=qty>=stock;$('[data-stock]').textContent=stock?'متوفرة — '+stock.toLocaleString('ar-YE')+' قطعة':'نفد المخزون';if(v){$('.dkd-price strong').textContent=money(v.dataset.price);if(changeImage&&v.dataset.image)photo.src=v.dataset.image}}
 options.forEach(v=>v.addEventListener('change',()=>{qty=1;render(true)}));root.querySelectorAll('[data-qty]').forEach(b=>b.addEventListener('click',()=>{qty+=Number(b.dataset.qty);render()}));
 buy.addEventListener('click',async()=>{if(busy||!chosen())return;busy=true;render();try{await window.DarCart.change({variant_id:Number(chosen().value),qty,op:'add'});toast('تمت إضافة القطعة إلى الحقيبة.')}catch(e){toast(e.message)}finally{busy=false;render()}});
 function heart(on){fav.setAttribute('aria-pressed',String(on));fav.querySelector('i').className=on?'bi bi-heart-fill':'bi bi-heart'}
 document.addEventListener('DOMContentLoaded',()=>heart(window.DarCatalogFavorites?.read().includes(id)||false));
 fav.addEventListener('click',async()=>heart(await window.DarCatalogFavorites.toggle(id)));window.addEventListener('dar:favorites',()=>heart(window.DarCatalogFavorites.read().includes(id)));
 $('[data-share]').addEventListener('click',async()=>{try{if(navigator.share)await navigator.share({title:document.title,url:location.href});else{await navigator.clipboard.writeText(location.href);toast('تم نسخ الرابط.')}}catch{}});
 const gallery=[...root.querySelectorAll('[data-gallery-src]')];let index=0,start=null,swiped=false;
 function select(i){if(!gallery.length)return;index=(i+gallery.length)%gallery.length;photo.src=gallery[index].dataset.gallerySrc;gallery.forEach((b,n)=>b.setAttribute('aria-pressed',String(n===index)))}
 gallery.forEach((b,i)=>b.onclick=()=>select(i));photo.addEventListener('pointerdown',e=>{start=e.clientX;swiped=false});photo.addEventListener('pointerup',e=>{if(start!==null&&Math.abs(e.clientX-start)>40){select(index+(e.clientX>start?1:-1));swiped=true}start=null});
 $('[data-zoom]').addEventListener('click',()=>{if(swiped){swiped=false;return}lightbox.querySelector('img').src=photo.src;lightbox.showModal()});
 lightbox.addEventListener('click',e=>{if(e.target===lightbox)lightbox.close()});render(true);
})();
