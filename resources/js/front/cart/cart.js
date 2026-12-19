(()=>{'use strict';const root=document.getElementById('dkCart');if(!root)return;
 const $=s=>root.querySelector(s),rows=$('#dcRows'),template=$('template.dc-product'),status=$('#dcLoadStatus'),money=v=>DarDisplay.money(v);let items=[],busy=false,timer;
 function toast(t){const el=$('#dcToast');el.querySelector('span').textContent=t;el.hidden=false;clearTimeout(timer);timer=setTimeout(()=>el.hidden=true,3000)}
 function render(data){items=data.items;window.DarCart.badge(data);rows.replaceChildren();status.hidden=true;$('#dcGrid').hidden=!items.length;$('#dcEmpty').hidden=!!items.length;
  let count=0,total=0;for(const x of items){const card=template.content.firstElementChild.cloneNode(true);card.dataset.id=x.id;card.querySelector('.dc-select').checked=x.selected;card.querySelector('.dc-select').disabled=!x.available&&!x.selected;const name=card.querySelector('h3 a'),a=card.querySelector('.dc-photo');name.textContent=x.name;name.href=a.href=x.product_id?document.body.dataset.catalogUrl+'/'+x.product_id:document.body.dataset.catalogUrl;const img=a.querySelector('img');img.src=x.image||document.body.dataset.brandImage;img.alt=x.name;card.querySelector('.dc-option').textContent=x.option+(x.qty>x.available?' — الكمية غير متاحة':'');card.querySelector('.dc-price').textContent=money(x.price);card.querySelector('output').textContent=DarDisplay.number(x.qty,0);card.querySelector('.dc-item-total').textContent=money(x.price*x.qty);card.querySelector('[data-act=minus]').disabled=x.qty<=1;card.querySelector('[data-act=plus]').disabled=x.qty>=x.available;card.querySelector('[data-act=favorite]').hidden=!x.product_id;rows.append(card);if(x.selected&&x.qty<=x.available){count+=x.qty;total+=x.qty*x.price}}
 $('#dcCount').textContent=DarDisplay.number(items.length,0)+' قطع';$('#dcAll').checked=items.length>0&&items.every(x=>x.selected);$('#dcChosen').textContent=DarDisplay.number(count,0);$('#dcSubtotal').textContent=money(data.summary?.subtotal??total);$('#dcSaving').textContent=money(data.summary?.discount??0);$('#dcSavingRow').hidden=!Number(data.summary?.discount);$('#dcTotal').textContent=money(data.summary?.total??total);$('#dcCheckout').disabled=!count||!data.summary||items.some(x=>x.selected&&x.qty>x.available)}
 async function change(data){if(busy)return;busy=true;try{render(await window.DarCart.change(data))}catch(e){toast(e.message);try{render(await window.DarCart.state())}catch{}}finally{busy=false}}
 rows.addEventListener('click',e=>{const b=e.target.closest('[data-act]');if(!b||busy)return;const x=items.find(x=>String(x.id)===b.closest('.dc-item').dataset.id);if(!x)return;const act=b.dataset.act;if(act==='remove')change({variant_id:x.id,op:'remove'});if(act==='minus'||act==='plus')change({variant_id:x.id,op:'set',qty:x.qty+(act==='plus'?1:-1)});if(act==='favorite'&&x.product_id){(async()=>{if(busy)return;busy=true;try{await DarLive.post('customer/favorites/change',{id:Number(x.product_id),active:true});render(await window.DarCart.change({variant_id:x.id,op:'remove'}));window.dispatchEvent(new Event('dar:favorites'));toast('تم نقل القطعة إلى المفضلة.')}catch(e){toast(e.message)}finally{busy=false}})()}});
 rows.addEventListener('change',e=>{if(!e.target.matches('.dc-select'))return;change({variant_id:Number(e.target.closest('.dc-item').dataset.id),op:'select',selected:e.target.checked})});
 $('#dcAll').addEventListener('change',async e=>{if(busy)return;busy=true;const chosen=e.target.checked;try{let data;for(const x of items)if(x.available||(!chosen&&x.selected))data=await window.DarCart.change({variant_id:x.id,op:'select',selected:chosen});if(data)render(data)}catch(error){toast(error.message);try{render(await window.DarCart.state())}catch{}}finally{busy=false}});
 $('#dcCheckout').addEventListener('click',()=>{if(!busy&&!$('#dcCheckout').disabled)location.assign(root.dataset.checkout)});
 document.addEventListener('DOMContentLoaded',async()=>{
 const picker=$('#dcAddForm'),choice=$('#dcAddChoice'),notice=$('#dcAddStatus');
 try{render(await window.DarCart.state())}catch{status.textContent='تعذر تحميل الحقيبة. حدّثي الصفحة.';return}
 if(!picker)return;
 const select=picker.elements.variant,button=picker.querySelector('button');
 const add=async()=>{if(busy||!select.value)return;busy=true;button.disabled=true;notice.textContent='جارٍ إضافة القطعة…';
  // Consume automatic intent before sending: a reload must never duplicate the addition.
  const u=new URL(location.href);u.searchParams.delete('add');history.replaceState(history.state,'',u);
  try{render(await window.DarCart.change({variant_id:Number(select.value),op:'add',qty:1}));choice.hidden=true;toast('تمت إضافة القطعة إلى الحقيبة.')}
  catch(e){notice.textContent=e.message+' تحققي من الحقيبة قبل إعادة المحاولة.';try{render(await window.DarCart.state())}catch{}}
  finally{busy=false;button.disabled=false}
 };picker.onsubmit=e=>{e.preventDefault();add()};if(select.options.length===1)await add();
 });
})();
