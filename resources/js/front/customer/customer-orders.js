
(()=>{
'use strict';
const root=document.getElementById('dkOrders'); if(!root) return;
const $=s=>root.querySelector(s), S=window.dkOrderState;
const el=(tag,cls,text)=>{const e=document.createElement(tag); if(cls) e.className=cls; if(text!==undefined) e.textContent=text; return e;};
const icon=name=>el('i','bi bi-'+name);
const money=n=>Number(n).toLocaleString('ar-YE')+' ر.ي';
const date=v=>Number.isFinite(Date.parse(v))?new Intl.DateTimeFormat('ar-YE',{dateStyle:'medium',timeStyle:'short'}).format(new Date(v)):'غير متاح';
const filters=['الكل','بانتظار التأكيد','قيد التجهيز','قيد التوصيل','المكتملة','الملغاة'];
const ui=window.DKClient?.state,D=window.DKDraft;const orderQuery=ui?.get('orders','search','');if(typeof orderQuery==='string')$('input').value=orderQuery;const storedFilter=ui?.get('orders','filter',0);let active=Number.isInteger(storedFilter)&&storedFilter>=0&&storedFilter<filters.length?storedFilter:0,orders=[];const savedSort=ui?.get('orders','sort','');if([...$('select').options].some(o=>o.value===savedSort))$('select').value=savedSort;
try{
  const arr=JSON.parse(sessionStorage.getItem('dkc-demo-orders')||'[]');
  const last=JSON.parse(sessionStorage.getItem('dkc-demo-order')||'null');
  orders=[...(Array.isArray(arr)?arr:[]),last]
    .filter(o=>o&&typeof o.reference==='string'&&Number.isFinite(o.total)&&Number.isFinite(Date.parse(o.createdAt)))
    .filter((o,i,a)=>a.findIndex(x=>x.reference===o.reference)===i);
}catch{}
const deliveryLabel=o=>o.deliveryMethod==='pickup'?'الاستلام من المتجر':o.deliveryMethod==='delivery'?'التوصيل إلى العنوان':'غير محدد';
const feeLabel=o=>o.deliveryFee===0?'مجانًا':Number.isFinite(o.deliveryFee)?money(o.deliveryFee):'بانتظار التحديد';
const totalLabel=o=>Number.isFinite(o.deliveryFee)?'الإجمالي':'الإجمالي قبل التوصيل';
const statusIndex=o=>o.cancelled?5:({review:1,confirmed:2,preparing:2,ready:2,shipping:3,delivered:4}[o.demoStatus]||1);
const stateLabel=S.state;const canCancel=o=>statusIndex(o)===1;

const itemList=o=>Array.isArray(o.items)?o.items.filter(p=>Number.isInteger(p.id)&&p.id>=1&&p.id<=7&&Number.isFinite(p.price)&&Number.isInteger(p.quantity)&&p.quantity>0):[];
function image(p){const img=el('img'); img.src=root.dataset.images+'/featured-'+p.id+'.webp'; img.alt=p.name||'منتج'; img.loading='lazy'; return img;}
function button(text,ico,fn,gold=false){const b=el('button',gold?'dko-gold':''); b.type='button'; b.append(icon(ico),document.createTextNode(' '+text)); b.onclick=fn; return b;}
function medal(ico){const m=el('span','dko-medal'); m.append(icon(ico)); return m;}
function save(){const keys=['dkc-demo-orders','dkc-order-samples'];let previous;try{previous=keys.map(k=>sessionStorage.getItem(k));sessionStorage.setItem(keys[0],JSON.stringify(orders.filter(o=>!o.previewSample)));sessionStorage.setItem(keys[1],JSON.stringify(orders.filter(o=>o.previewSample)));return true;}catch{if(previous)try{keys.forEach((k,i)=>previous[i]===null?sessionStorage.removeItem(k):sessionStorage.setItem(k,previous[i]));}catch{}return false;}}
const dialog=$('.dko-dialog');
$('.dko-close').onclick=()=>dialog.close();dialog.addEventListener('close',()=>ui?.set('orders','dialog',null));
dialog.addEventListener('click',e=>{const rect=dialog.getBoundingClientRect(); if(e.clientY<rect.top||e.clientY>rect.bottom||e.clientX<rect.left||e.clientX>rect.right) dialog.close();});

function orderProgress(o){
  const steps=[['bag-check','تسجيل الطلب','تم حفظ الطلب داخل الجلسة الحالية.','registered'],['clock','بانتظار التأكيد','تنتظر المراجعة الفعلية من المتجر.','review'],['patch-check','تم تأكيد الطلب','مرحلة لاحقة بعد التحقق من الطلب.','confirmed'],['box-seam','قيد التجهيز','مرحلة تجهيز القطع المطلوبة.','preparing'],['box2',o.deliveryMethod==='pickup'?'جاهز للاستلام':'جاهز للشحن','مرحلة لاحقة بعد اكتمال التجهيز.','ready']];
  if(o.deliveryMethod!=='pickup')steps.push(['truck','قيد التوصيل','مرحلة تسليم الطلب لمندوب التوصيل.','shipping']);
  steps.push(['check-circle','تم التسليم','مرحلة اكتمال استلام الزبونة.','delivered']);
  return {steps,progress:o.cancelled?-1:Math.max(1,steps.findIndex(s=>s[3]===(o.deliveryMethod==='pickup'&&o.demoStatus==='shipping'?'ready':o.demoStatus||'review')))};
}
function buildLine(title,value){const row=el('div','dko-line'); row.append(el('b','',title),el('span','',value||'غير مسجل')); return row;}
function buildPanel(title,ico){const box=el('section','dko-panel'); const h=el('h4'); h.append(icon(ico),document.createTextNode(' '+title)); box.append(h); return box;}
function buildProducts(o){
  const box=buildPanel('المنتجات','gem');
  const wrap=el('div','dko-products');
  const list=itemList(o);
  if(!list.length){wrap.append(el('p','dko-note','لا توجد تفاصيل محفوظة للمنتجات في هذا الطلب.'));}
  list.forEach(p=>{
    const row=el('div','dko-product');
    const meta=el('div');
    meta.append(el('div','dko-product-name',p.name||'قطعة ملكية'),el('div','dko-product-meta','الكمية: '+p.quantity+' • السعر للوحدة: '+money(p.price)));
    row.append(image(p),meta,el('b','',money(p.price*p.quantity)));
    wrap.append(row);
  });
  box.append(wrap);
  return box;
}
function buildInfo(o){
  const box=buildPanel('معلومات الطلب','receipt');
  const detail=el('div','dko-detail');
  detail.append(
    buildLine('رقم الطلب',o.reference),
    buildLine('التاريخ',date(o.createdAt)),
    buildLine('الحالة',stateLabel(o)),
    buildLine('عدد القطع',String(o.count||0)),
    buildLine('طريقة الدفع',o.wallet||'غير محدد'),
    buildLine(totalLabel(o),money(o.total))
  );
  box.append(detail); return box;
}
function buildDelivery(o){
  const box=buildPanel('المستلم والتوصيل','geo-alt');
  const detail=el('div','dko-detail');
  detail.append(
    buildLine('اسم المستلم',o.recipient),
    buildLine('الهاتف',o.phone),
    buildLine('الهاتف البديل',o.phoneAlt||'—'),
    buildLine('طريقة الاستلام',deliveryLabel(o)),
    buildLine('العنوان',S.address(o)),
    buildLine('الموعد المفضل',o.appointment||'غير محدد'),buildLine('الموعد المؤكد',S.appointment(o)),
    buildLine('ملاحظات الطلب',o.notes||'لا توجد')
  );
  box.append(detail); return box;
}
function buildTrack(o){
  const list=el('ol','dko-journey');
  list.setAttribute('aria-label','مراحل الطلب');
  if(o.cancelled){
    const item=el('li','is-current');
    item.append(icon('x-circle'),el('span','','تم إلغاء الطلب'));
    list.append(item);
    return list;
  }
  const {steps,progress}=orderProgress(o);
  for(const [i,step] of steps.entries()){
    const item=el('li',i===progress?'is-current':i<progress?'is-done':'');
    if(i===progress)item.setAttribute('aria-current','step');
    item.append(icon(step[0]),el('span','',step[1]));
    list.append(item);
  }
  return list;
}
// Local preview only: no request is transmitted to a store or review service.
function actionSheet(title,ico){
  const sheet=el('dialog','dko-action-sheet');
  sheet.setAttribute('aria-label',title);
  const head=el('header','dko-sheet-head');
  const x=button('','x-lg',()=>sheet.close()); x.setAttribute('aria-label','إغلاق');
  head.append(medal(ico),el('h2','',title),x);
  const content=el('div','dko-sheet-content');sheet.append(head,content);root.append(sheet);
  sheet.addEventListener('close',()=>sheet.remove(),{once:true});
  return {sheet,content};
}
function cancelOrder(o){
  if(!canCancel(o))return;
  const {sheet,content}=actionSheet('إلغاء الطلب','x-circle');
  content.append(el('p','dko-sheet-reference',o.reference),el('p','','هل تريدين إلغاء هذا الطلب التجريبي؟ لن يُحذف من سجل طلباتكِ.'));
  const msg=el('p','dko-sheet-status');msg.setAttribute('role','status');
  const actions=el('div','dko-sheet-buttons');
  actions.append(button('الاحتفاظ بالطلب','arrow-return-right',()=>sheet.close(),true),button('تأكيد الإلغاء','x-circle',()=>{
    if(!canCancel(o))return;
    const oldPayment=o.paymentStatus;o.cancelled=true;if(['paid','partially_refunded'].includes(oldPayment))o.paymentStatus='refund_pending';
    if(!save()){o.cancelled=false;o.paymentStatus=oldPayment;msg.textContent='تعذر حفظ الإلغاء. حاولي مرة أخرى.';return;}
    S.notice(o,'cancel');sheet.close();if(dialog.open)dialog.close();render();
  }));content.append(actions,msg);sheet.showModal();
}
function reviewOrder(o){
  if(statusIndex(o)!==4)return;
  const {sheet,content}=actionSheet('تقييم المنتجات','star');
  content.append(el('p','dko-sheet-reference',o.reference));
  const draft=new Map();const previous=o.demoReviews&&typeof o.demoReviews==='object'?o.demoReviews:{};const draftName='order-review:'+o.reference,remembered=D?.get(draftName,{});const remember=()=>D?.set(draftName,Object.fromEntries(draft));D?.set('order-review-open',o.reference);sheet.addEventListener('close',()=>D?.clear('order-review-open'),{once:true});
  const msg=el('p','dko-sheet-status');msg.setAttribute('role','status');
  const unique=[...new Map(itemList(o).map(p=>[p.id,p])).values()];
  unique.forEach(p=>{
    const block=el('section','dko-review-piece'),top=el('div','dko-review-top');top.append(image(p),el('strong','',p.name||'منتج'));block.append(top);
    const old=remembered?.[p.id]||previous[p.id]||{};const state={rating:Number.isInteger(old.rating)&&old.rating>=1&&old.rating<=5?old.rating:0,comment:typeof old.comment==='string'?old.comment.slice(0,500):''};draft.set(p.id,state);
    const stars=el('div','dko-review-stars');stars.setAttribute('role','group');stars.setAttribute('aria-label','تقييم '+(p.name||'المنتج'));
    const sync=()=>[...stars.children].forEach((b,i)=>{b.classList.toggle('is-lit',i<state.rating);b.setAttribute('aria-pressed',String(i+1===state.rating));b.firstChild.className='bi bi-star'+(i<state.rating?'-fill':'');});
    for(let i=1;i<=5;i++){const b=button('','star',()=>{state.rating=i;sync();remember();});b.setAttribute('aria-label',i+' من 5');stars.append(b);}sync();
    const input=el('textarea');input.maxLength=500;input.rows=2;input.placeholder='اكتبي رأيكِ (اختياري)';input.setAttribute('aria-label','تعليق عن '+(p.name||'المنتج'));input.value=state.comment;input.oninput=()=>{state.comment=input.value;remember()};
    block.append(stars,input);content.append(block);
  });
  const actions=el('div','dko-sheet-buttons');actions.append(button('حفظ التقييم','check2',()=>{
    if(statusIndex(o)!==4)return;
    if(![...draft.values()].some(v=>v.rating)){msg.textContent='اختاري عدد النجوم لمنتج واحد على الأقل.';return;}
    const old=o.demoReviews;const next={...previous};draft.forEach((v,id)=>{if(v.rating)next[id]={rating:v.rating,comment:v.comment.trim()};});o.demoReviews=next;
    if(!save()){o.demoReviews=old;msg.textContent='تعذر حفظ التقييم.';return;}
    D?.clear(draftName);msg.textContent='تم حفظ التقييم التجريبي في هذه الجلسة.';
  },true));content.append(actions,msg);sheet.showModal();
}
function buildActions(o,notice){
  const side=buildPanel('إجراءات سريعة','stars');
  const stack=el('div','dko-actions-stack');
  const summary=el('div','dko-highlight');
  summary.append(el('h3','',stateLabel(o)),el('p','',o.cancelled?'هذا الطلب أُلغي محليًا ولن يُحتسب ضمن الطلبات الجارية.':totalLabel(o)+' '+money(o.total)+' لعدد '+(o.count||0)+' قطعة، طريقة الدفع: '+(o.wallet||'غير محددة')+'.'));
  const actions=el('div','dko-actions');
  actions.append(button('نسخ رقم الطلب','copy',async()=>{try{await navigator.clipboard.writeText(o.reference); notice.textContent='تم نسخ رقم الطلب بنجاح.';}catch{notice.textContent='رقم الطلب: '+o.reference;}}));
  if(canCancel(o)){
    actions.append(button('إلغاء الطلب','x-circle',()=>cancelOrder(o),false));
  }
  if(statusIndex(o)===4){
    actions.append(button('استبدال أو استرجاع','arrow-left-right',()=>{
      const url=new URL(root.dataset.chat,location.href);
      url.searchParams.set('return_order',o.reference);
      location.assign(url.href);
    }));
  }
  if(statusIndex(o)===4 && itemList(o).length){
    actions.append(button('تقييم المنتجات','star',()=>reviewOrder(o),true));
  }
  if(itemList(o).length&&!o.previewSample){
    actions.append(button('إعادة القطع للسلة','bag-plus',()=>{
      try{
        let bag=JSON.parse(localStorage.getItem('dkc-bag')||'{}');
        if(!bag||typeof bag!=='object'||Array.isArray(bag)) bag={};
        itemList(o).forEach(p=>{
          const key=window.dkProductOptions.readLine(p.lineKey)?.id===String(p.id) ? p.lineKey : String(p.id);
          bag[key]=Math.min(99,(Number(bag[key])||0)+p.quantity);
        });
        localStorage.setItem('dkc-bag',JSON.stringify(bag));
        notice.textContent='تمت إعادة القطع إلى السلة.';
        dispatchEvent(new Event('storage'));
      }catch{notice.textContent='تعذر تحديث السلة.';}
    }));
  }
  stack.append(summary,actions,notice); side.append(stack); return side;
}
function buildAppointment(o){const box=buildPanel('موعد الاستلام','calendar-check');box.classList.add('dko-royal-extra');const lines=el('div','dko-detail');lines.append(buildLine('الموعد المفضل',o.appointment||'أقرب موعد متاح'),buildLine('الموعد المؤكد',S.appointment(o)),buildLine(o.deliveryMethod==='pickup'?'نقطة الاستلام':'عنوان التوصيل',S.address(o)));box.append(lines);return box;}
function buildPayment(o){const box=buildPanel('متابعة الدفع','wallet2');box.classList.add('dko-royal-extra');const chip=el('span','dko-pay-chip');chip.dataset.status=o.paymentStatus||'unpaid';chip.textContent=S.payment(o);box.append(chip);const lines=el('div','dko-detail');lines.append(buildLine('طريقة الدفع',o.wallet));if(o.paymentMethod==='wallet'){lines.append(buildLine('مرجع الحوالة',o.transferReference),buildLine('إشعار التحويل',o.proofName||'غير مرفق'));}if(o.paymentStatus==='rejected')lines.append(buildLine('سبب الرفض',o.rejectionReason||o.paymentRejectReason||'يرجى مراجعة بيانات التحويل'));if(o.paymentStatus==='refund_pending')lines.append(buildLine('الاسترداد','بانتظار معالجة المبلغ من الإدارة'));box.append(lines);if(o.paymentStatus==='rejected'&&!o.cancelled&&o.paymentMethod==='wallet'){const actions=el('div','dko-actions');actions.append(button('إعادة إرفاق إشعار التحويل','cloud-arrow-up',()=>replaceProof(o),true));box.append(actions)}return box;}
function replaceProof(o){const {sheet,content}=actionSheet('إعادة إرفاق التحويل','cloud-arrow-up');const form=el('form','dko-proof-form'),ref=el('input'),file=el('input'),preview=el('img','dko-proof-image'),msg=el('p','dko-sheet-status');ref.required=true;ref.maxLength=80;ref.value=o.transferReference||'';file.type='file';file.accept='image/jpeg,image/png,image/webp';file.required=true;preview.hidden=true;preview.alt='معاينة إشعار التحويل';let url='',valid=false,version=0;const label=(t,input)=>{const l=el('label');l.append(el('span','',t),input);return l};file.onchange=()=>{const v=++version;valid=false;preview.hidden=true;if(url)URL.revokeObjectURL(url);const f=file.files[0];if(!f)return;if(!['image/jpeg','image/png','image/webp'].includes(f.type)||!f.size||f.size>5*1024*1024){msg.textContent='اختاري صورة صحيحة لا تتجاوز 5 ميجابايت.';return;}url=URL.createObjectURL(f);preview.onload=()=>{if(v===version){valid=true;preview.hidden=false;msg.textContent='تم اختيار الصورة للمعاينة.'}};preview.onerror=()=>{if(v===version)msg.textContent='تعذر فتح الصورة.'};preview.src=url;};const submit=el('button','dko-gold','إرسال الإثبات التجريبي');submit.type='submit';form.append(label('رقم مرجع الحوالة',ref),label('صورة إشعار التحويل',file),preview,el('small','','معاينة محلية؛ يُحفظ اسم المرفق فقط ولا تُرسل الصورة أو الأموال.'),submit,msg);content.append(form);form.onsubmit=e=>{e.preventDefault();if(!valid||!ref.value.trim()||o.cancelled||o.paymentStatus!=='rejected'){msg.textContent='تحققي من المرجع والصورة.';return}const old={...o};o.transferReference=ref.value.trim();o.proofName=file.files[0].name;o.paymentStatus='pending_review';delete o.rejectionReason;if(!save()){Object.assign(o,old);msg.textContent='تعذر الحفظ.';return}S.notify(o,'proof-'+Date.now(),'إعادة إرفاق إثبات التحويل','بانتظار مراجعة الإثبات — معاينة');sheet.close();render();details(o,false);};sheet.addEventListener('close',()=>{version++;if(url)URL.revokeObjectURL(url)},{once:true});sheet.showModal();}
function buildReturns(o){if(!Array.isArray(o.returnCases)||!o.returnCases.length)return null;const box=buildPanel('الاستبدال والاسترجاع','arrow-left-right');box.classList.add('dko-royal-extra');const names={review:'قيد المراجعة',accepted:'مقبول — بانتظار استلام القطعة',received:'تم استلام القطعة',completed:'تم الإجراء',rejected:'مرفوض'};for(const c of o.returnCases){const entry=el('article','dko-return-card');entry.append(el('strong','',c.type==='exchange'?'استبدال':'استرجاع'),el('span','dko-return-status',names[c.status]||'قيد المراجعة'));const rows=el('div','dko-detail');rows.append(buildLine('القطعة',c.product),buildLine('الكمية',String(c.quantity||1)),buildLine('السبب',c.reason));if(c.replacement)rows.append(buildLine('البديل',c.replacement));if(c.refundedAmount>0)rows.append(buildLine('المبلغ المسترد',money(c.refundedAmount)));if(c.note)rows.append(buildLine('ملاحظة المتجر',c.note));entry.append(rows);box.append(entry)}return box;}
function setupSamples(){const toggle=$('#dkoPreviewToggle'),hint=$('#dkoPreviewHint');try{const old=JSON.parse(sessionStorage.getItem('dkc-order-samples')||'[]');if(Array.isArray(old))orders.push(...old.filter(o=>o&&o.previewSample&&typeof o.reference==='string'&&Number.isFinite(o.total)&&!orders.some(x=>x.reference===o.reference))); }catch{}const update=()=>{const active=orders.some(o=>o.previewSample);toggle.lastChild.textContent=active?' إخفاء عينات المعاينة':' معاينة حالات الطلبات';toggle.setAttribute('aria-pressed',String(active));hint.textContent=active?'العينات مميزة ولا تمثل طلبات حقيقية':'عينات منفصلة عن طلباتكِ التجريبية';};toggle.onclick=()=>{if(orders.some(o=>o.previewSample)){try{sessionStorage.setItem('dkc-order-samples-hidden','1')}catch{}orders=orders.filter(o=>!o.previewSample);save();S.clearSamples();update();render();return;}try{sessionStorage.removeItem('dkc-order-samples-hidden')}catch{}const list=[['review','pending_review','delivery','جيب'],['review','rejected','delivery','جوالي'],['confirmed','paid','delivery','ون كاش'],['preparing','unpaid','pickup','الدفع عند الاستلام'],['ready','paid','pickup','جيب'],['shipping','paid','delivery','جوالي'],['delivered','partially_refunded','delivery','جيب'],['delivered','paid','pickup','ون كاش'],['review','refund_pending','delivery','جيب'],['review','refunded','delivery','جوالي']];list.forEach(([demoStatus,paymentStatus,deliveryMethod,wallet],i)=>{const id=i%7+1,products=[['أقراط فيونكة كريستال',12500,12500],['عقد زهرة اللؤلؤ',12000,15000],['ساعة ذهبية أنيقة',25600,32000],['سوار الوردة الذهبية',18500,18500],['أقراط زركون براقة',12000,16000],['خاتم حجر لامع',19600,28000],['قلادة قطرة الزركون',16500,16500]],p=products[id-1],fee=deliveryMethod==='pickup'?0:500,quantity=i===6?2:1,total=p[1]*quantity+fee;const o={previewSample:true,reference:'SAMPLE-DK-'+(101+i),createdAt:new Date(Date.now()-i*3600000).toISOString(),count:quantity,total,subtotal:p[1]*quantity,discount:(p[2]-p[1])*quantity,deliveryFee:fee,deliveryMethod,appointment:'أقرب موعد متاح',confirmedAppointment:demoStatus==='review'?null:'موعد تجريبي — '+date(new Date(Date.now()+(demoStatus==='delivered'?-86400000:86400000)).toISOString()),pickupLocation:deliveryMethod==='pickup'?'فرع المتجر — موقع تجريبي':null,recipient:'عميلة تجريبية',phone:'غير مسجل',address:'عنوان تجريبي',notes:'معاينة تصميم',wallet,paymentMethod:wallet==='الدفع عند الاستلام'?'cash':'wallet',transferReference:wallet==='الدفع عند الاستلام'?'':'DEMO-REF-'+i,proofName:wallet==='الدفع عند الاستلام'?'':'sample-proof.webp',demoStatus,paymentStatus,items:[{id,name:p[0],price:p[1],quantity,lineKey:String(id)}],returnCases:[],cancelled:i>=8,refundedAmount:i===9?total:i===6?p[1]:0};if(i===1)o.rejectionReason='الرقم المرجعي لا يطابق الإشعار التجريبي.';if(i===6)o.returnCases=[{type:'return',status:'completed',product:p[0],quantity:1,reason:'طلب إرجاع قطعة',refundedAmount:p[1]}];if(i===7)o.returnCases=[{type:'exchange',status:'accepted',product:p[0],quantity:1,reason:'المقاس غير مناسب',replacement:'المقاس البديل'}];orders.push(o);if([1,4,6,7,8].includes(i))S.notify(o,'sample','معاينة تحديث الطلب',S.state(o)+' — '+S.payment(o)+(o.returnCases.length?' — تحديث الاستبدال أو الاسترجاع':''));});save();update();render();};update();try{if(!orders.length&&!sessionStorage.getItem('dkc-order-samples-hidden'))toggle.click();}catch{}}
function details(o,trackMode){
  ui?.set('orders','dialog',{ref:o.reference,track:!!trackMode});
  dialog.dataset.mode=trackMode?'track':'details';
  $('.dko-dialog-top h2').textContent=trackMode?'رحلة طلبكِ':'تفاصيل الطلب';
  const body=$('.dko-dialog-body'); body.replaceChildren();
  const hero=el('section','dko-signature');
  const text=el('div','dko-signature-text');
  text.append(el('small','',o.previewSample?'دار الكردي  ✦  عينة تصميم':'دار الكردي  ✦  طلب تجريبي'),el('h3','',o.reference),el('p','',date(o.createdAt)),el('span','dko-state',stateLabel(o)));
  if(!trackMode && (o.paymentMethod==='wallet'||o.transferReference)){
    const row=el('p','dko-transfer-reference');
    const ref=el('b','',o.transferReference||'غير مسجل');
    ref.dir='auto';row.append(document.createTextNode('مرجع الحوالة: '),ref);text.append(row);
  }
  hero.append(text,medal(trackMode?'truck':'receipt'));
  if(trackMode){
    const summary=el('header','dko-journey-summary');
    const reference=el('strong','',o.reference);
    reference.dir='ltr';
    summary.append(reference,el('time','',date(o.createdAt)));
    body.append(summary);
  }else body.append(hero);
  const notice=el('p','dko-note'); notice.setAttribute('role','status');
  const print=$('.dko-print'); print.hidden=trackMode; print.onclick=trackMode?null:()=>window.dkOrderInvoice.open(o,itemList(o),root.dataset.logo,stateLabel(o),'preview',notice);
  if(trackMode){
    body.append(buildTrack(o),buildAppointment(o));
    const row=el('div','dko-actions');row.append(button('عرض تفاصيل الطلب','receipt',()=>details(o,false),true));body.append(row);
  }else{
    const grid=el('div','dko-modal-grid'), main=el('div','dko-modal-main'), side=el('aside','dko-modal-side');
    main.append(buildProducts(o),buildDelivery(o));const returns=buildReturns(o);if(returns)main.append(returns);
    const total=buildPanel('ملخص الحساب','wallet2');
    const lines=el('div','dko-detail');lines.append(buildLine('قبل خصومات العروض',S.originalLabel(o)),buildLine('توفير العروض',S.discountLabel(o)),buildLine('قيمة المنتجات بعد الخصم',money(S.subtotal(o))),buildLine('رسوم التوصيل',feeLabel(o)));if(S.refund(o)>0)lines.append(buildLine('المبلغ المسترد',money(S.refund(o))));
    const amount=el('div','dko-total');amount.append(el('small','',totalLabel(o)),el('strong','',money(o.total)));total.append(lines,amount);
    side.append(total,buildPayment(o),buildActions(o,notice));grid.append(main,side);body.append(grid);
    const row=el('div','dko-actions');row.append(button('تتبع الطلب','truck',()=>details(o,true),true));body.append(row);
  }
  if(!dialog.open)dialog.showModal();body.scrollTop=0;
}
function render(){
  ui?.set('orders','filter',active);ui?.set('orders','sort',$('select').value);ui?.set('orders','search',$('input').value);
  const list=$('.dko-list'),q=$('input').value.trim().toLowerCase(),sort=$('select').value;
  list.replaceChildren();
  const visible=orders
    .filter(o=>(!active||statusIndex(o)===active)&&o.reference.toLowerCase().includes(q))
    .sort((a,b)=>(Date.parse(b.createdAt)-Date.parse(a.createdAt))*(sort==='new'?1:-1));
  $('.dko-count').textContent=visible.length+' طلب';
  $('.dko-filters').querySelectorAll('button').forEach((b,i)=>{b.classList.toggle('active',active===i); b.setAttribute('aria-pressed',String(active===i));});
  if(!visible.length){
    const empty=el('div','dko-empty');
    empty.append(medal('gift'),el('h3','',orders.length?'لا توجد نتائج مطابقة':'لا توجد طلبات'));
    if(!orders.length){const a=el('a','dko-gold','ابدئي التسوق'); a.href=root.dataset.shop; empty.append(a);}
    list.append(empty); return;
  }
  visible.forEach(o=>{
    const card=el('article','dko-card'),head=el('div','dko-card-head'),info=el('div','dko-card-id');
    info.append(el('strong','',o.reference),el('small','',date(o.createdAt)));if(o.previewSample)info.append(el('small','dko-sample-tag','عينة معاينة'));
    head.append(medal('box-seam'),info,el('span','dko-state',stateLabel(o)));
    const images=el('div','dko-images'), pieces=el('div','dko-thumbs');
    const products=itemList(o);
    products.slice(0,4).forEach(p=>pieces.append(image(p)));
    if(products.length>4)pieces.append(el('span','dko-more','+'+(products.length-4)));
    if(!products.length)pieces.append(medal('bag'));
    const caption=el('div','dko-piece-caption');
    caption.append(el('strong','',products.length===1?(products[0].name||'منتج'):(o.count||0)+' قطعة'),el('small','',products.length===1?(o.count||0)+' قطعة':(products[0]?.name||'المنتجات')));
    images.append(pieces,caption);
    const summary=el('div','dko-summary'),payment=el('div','dko-payment-mini'),amount=el('div','dko-amount-mini');
    const payText=el('span','dko-mini-pay-text');payText.append(el('span','',o.wallet||'غير محدد'),el('small','dko-mini-state',S.payment(o)));payment.append(icon('wallet2'),payText);
    amount.append(el('small','',totalLabel(o)),el('strong','',money(o.total)));
    summary.append(payment,amount);
    card.dataset.state=String(statusIndex(o));
    const actions=el('div','dko-actions');
    actions.append(button('تتبع الطلب','truck',()=>details(o,true),true),button('التفاصيل','receipt',()=>details(o,false)));
    if(statusIndex(o)===4&&itemList(o).length)actions.append(button('تقييم المنتجات','star',()=>reviewOrder(o),true));
    card.append(head,images,summary,actions); list.append(card);
  });
}
filters.forEach((f,i)=>$('.dko-filters').append(button(f,['grid','clock','box-seam','truck','check-circle','x-circle'][i],()=>{active=i; render();})));
$('input').addEventListener('input',render);
$('select').addEventListener('change',render);
// Explicit opt-in preview, using copies of existing order data, without claiming delivery.
if(new URLSearchParams(location.search).get('demo_review')==='1'){
  const sample=orders.find(o=>!o.cancelled&&itemList(o).length);
  if(sample){const copy={...sample,previewSample:true,reference:'DEMO-REVIEW-'+sample.reference, demoStatus:'delivered'};if(!orders.some(o=>o.reference===copy.reference))orders.unshift(copy);}
}
setupSamples();render();
const params=new URLSearchParams(location.search),savedDialog=ui?.get('orders','dialog'),ref=params.get('order')||savedDialog?.ref,match=orders.find(o=>o.reference===ref);if(match)details(match,params.has('order')?params.get('order_view')!=='details':savedDialog.track);const pendingReview=D?.get('order-review-open');if(pendingReview){const order=orders.find(o=>o.reference===pendingReview);if(order&&statusIndex(order)===4)reviewOrder(order);}
})();
