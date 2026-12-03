
(()=>{
'use strict';
const root=document.getElementById('dkOrders'); if(!root) return;
const $=s=>root.querySelector(s);
const el=(tag,cls,text)=>{const e=document.createElement(tag); if(cls) e.className=cls; if(text!==undefined) e.textContent=text; return e;};
const icon=name=>el('i','bi bi-'+name);
const money=n=>Number(n).toLocaleString('ar-YE')+' ر.ي';
const date=v=>Number.isFinite(Date.parse(v))?new Intl.DateTimeFormat('ar-YE',{dateStyle:'medium',timeStyle:'short'}).format(new Date(v)):'غير متاح';
const filters=['الكل','بانتظار التأكيد','قيد التجهيز','قيد التوصيل','المكتملة','الملغاة'];
let active=0,orders=[];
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
const stateLabel=o=>o.cancelled?'ملغي':({review:'بانتظار التأكيد',confirmed:'تم تأكيد الطلب',preparing:'قيد التجهيز',ready:o.deliveryMethod==='pickup'?'جاهز للاستلام':'جاهز للشحن',shipping:o.deliveryMethod==='pickup'?'جاهز للاستلام':'قيد التوصيل',delivered:'تم التسليم'}[o.demoStatus]||'بانتظار التأكيد');
const canCancel=o=>statusIndex(o)===1;

const itemList=o=>Array.isArray(o.items)?o.items.filter(p=>Number.isInteger(p.id)&&p.id>=1&&p.id<=7&&Number.isFinite(p.price)&&Number.isInteger(p.quantity)&&p.quantity>0):[];
function image(p){const img=el('img'); img.src=root.dataset.images+'/featured-'+p.id+'.webp'; img.alt=p.name||'منتج'; img.loading='lazy'; return img;}
function button(text,ico,fn,gold=false){const b=el('button',gold?'dko-gold':''); b.type='button'; b.append(icon(ico),document.createTextNode(' '+text)); b.onclick=fn; return b;}
function medal(ico){const m=el('span','dko-medal'); m.append(icon(ico)); return m;}
function save(){try{sessionStorage.setItem('dkc-demo-orders',JSON.stringify(orders)); return true;}catch{return false;}}
const dialog=$('.dko-dialog');
$('.dko-close').onclick=()=>dialog.close();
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
    buildLine('العنوان',o.address||'غير مكتمل'),
    buildLine('الموعد المفضل',o.appointment||'غير محدد'),
    buildLine('ملاحظات الطلب',o.notes||'لا توجد'),
    buildLine('حالة الدفع',o.paymentStatus==='pending_review'?'بانتظار مراجعة إثبات الدفع — تجربة':'غير مدفوع — تجربة محلية')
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
    o.cancelled=true;
    if(!save()){o.cancelled=false;msg.textContent='تعذر حفظ الإلغاء. حاولي مرة أخرى.';return;}
    sheet.close();if(dialog.open)dialog.close();render();
  }));content.append(actions,msg);sheet.showModal();
}
function reviewOrder(o){
  if(statusIndex(o)!==4)return;
  const {sheet,content}=actionSheet('تقييم المنتجات','star');
  content.append(el('p','dko-sheet-reference',o.reference));
  const draft=new Map();const previous=o.demoReviews&&typeof o.demoReviews==='object'?o.demoReviews:{};
  const msg=el('p','dko-sheet-status');msg.setAttribute('role','status');
  const unique=[...new Map(itemList(o).map(p=>[p.id,p])).values()];
  unique.forEach(p=>{
    const block=el('section','dko-review-piece'),top=el('div','dko-review-top');top.append(image(p),el('strong','',p.name||'منتج'));block.append(top);
    const old=previous[p.id]||{};const state={rating:Number.isInteger(old.rating)&&old.rating>=1&&old.rating<=5?old.rating:0,comment:typeof old.comment==='string'?old.comment.slice(0,500):''};draft.set(p.id,state);
    const stars=el('div','dko-review-stars');stars.setAttribute('role','group');stars.setAttribute('aria-label','تقييم '+(p.name||'المنتج'));
    const sync=()=>[...stars.children].forEach((b,i)=>{b.classList.toggle('is-lit',i<state.rating);b.setAttribute('aria-pressed',String(i+1===state.rating));b.firstChild.className='bi bi-star'+(i<state.rating?'-fill':'');});
    for(let i=1;i<=5;i++){const b=button('','star',()=>{state.rating=i;sync();});b.setAttribute('aria-label',i+' من 5');stars.append(b);}sync();
    const input=el('textarea');input.maxLength=500;input.rows=2;input.placeholder='اكتبي رأيكِ (اختياري)';input.setAttribute('aria-label','تعليق عن '+(p.name||'المنتج'));input.value=state.comment;input.oninput=()=>state.comment=input.value;
    block.append(stars,input);content.append(block);
  });
  const actions=el('div','dko-sheet-buttons');actions.append(button('حفظ التقييم','check2',()=>{
    if(statusIndex(o)!==4)return;
    if(![...draft.values()].some(v=>v.rating)){msg.textContent='اختاري عدد النجوم لمنتج واحد على الأقل.';return;}
    const old=o.demoReviews;const next={...previous};draft.forEach((v,id)=>{if(v.rating)next[id]={rating:v.rating,comment:v.comment.trim()};});o.demoReviews=next;
    if(!save()){o.demoReviews=old;msg.textContent='تعذر حفظ التقييم.';return;}
    msg.textContent='تم حفظ التقييم التجريبي في هذه الجلسة.';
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
  if(itemList(o).length){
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
function details(o,trackMode){
  dialog.dataset.mode=trackMode?'track':'details';
  $('.dko-dialog-top h2').textContent=trackMode?'رحلة طلبكِ':'تفاصيل الطلب';
  const body=$('.dko-dialog-body'); body.replaceChildren();
  const hero=el('section','dko-signature');
  const text=el('div','dko-signature-text');
  text.append(el('small','','دار الكردي  ✦  طلب تجريبي'),el('h3','',o.reference),el('p','',date(o.createdAt)),el('span','dko-state',stateLabel(o)));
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
    body.append(buildTrack(o));
    const row=el('div','dko-actions');row.append(button('عرض تفاصيل الطلب','receipt',()=>details(o,false),true));body.append(row);
  }else{
    const grid=el('div','dko-modal-grid'), main=el('div','dko-modal-main'), side=el('aside','dko-modal-side');
    main.append(buildProducts(o),buildDelivery(o));
    const total=buildPanel('ملخص الحساب','wallet2');
    const lines=el('div','dko-detail');lines.append(buildLine('طريقة الدفع',o.wallet),buildLine('حالة الدفع',o.paymentStatus==='pending_review'?'بانتظار مراجعة إثبات الدفع — تجربة':'لم يتم الدفع — تجربة'),buildLine('رسوم التوصيل',feeLabel(o)));
    const amount=el('div','dko-total');amount.append(el('small','',totalLabel(o)),el('strong','',money(o.total)));total.append(lines,amount);
    side.append(total,buildActions(o,notice));grid.append(main,side);body.append(grid);
    const row=el('div','dko-actions');row.append(button('تتبع الطلب','truck',()=>details(o,true),true));body.append(row);
  }
  if(!dialog.open)dialog.showModal();body.scrollTop=0;
}
function render(){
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
    info.append(el('strong','',o.reference),el('small','',date(o.createdAt)));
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
    payment.append(icon('wallet2'),el('span','',o.wallet||'غير محدد'));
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
  if(sample){const copy={...sample,reference:'DEMO-REVIEW-'+sample.reference, demoStatus:'delivered'};if(!orders.some(o=>o.reference===copy.reference))orders.unshift(copy);}
}
render();
const ref=new URLSearchParams(location.search).get('order'),match=orders.find(o=>o.reference===ref); if(match) details(match,true);
})();
