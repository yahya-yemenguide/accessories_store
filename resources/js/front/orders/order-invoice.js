/* Browser-only A4 order summary. No payment confirmation or server-issued invoice. */
(()=>{'use strict';
const root=document.getElementById('dkOrders'); if(!root)return;
const css=document.getElementById('dkInvoiceStyle');
const format=n=>window.DarDisplay?.number(n)??Number(n).toLocaleString('ar-YE',{maximumFractionDigits:2});
const money=n=>format(n)+' ر.ي';
const date=v=>Number.isFinite(Date.parse(v))?new Intl.DateTimeFormat('ar-YE',{dateStyle:'medium',timeStyle:'short'}).format(new Date(v)):'غير متاح';
function open(o,mode='preview'){
  if(!o||!css)return false;
  const w=window.open('','_blank'); if(!w)return false;
  try{w.opener=null;}catch{}
  const d=w.document;d.open();d.write('<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>دار الكردي — ملخص الطلب</title></head><body></body></html>');d.close();
  d.head.append(d.importNode(css.content.querySelector('style'),true));
  const el=(tag,cls,txt)=>{const e=d.createElement(tag);if(cls)e.className=cls;if(txt!==undefined)e.textContent=String(txt);return e;};
  const append=(parent,...children)=>{parent.append(...children);return parent;};
  const val=v=>v===undefined||v===null||String(v).trim()===''?'غير مسجل':String(v);
  const field=(k,v,bidi=false)=>append(el('div','inv-field'),el('span','',k),el('span',bidi?'inv-bidi':'',val(v)));
  const panel=(title,...fields)=>append(el('section','inv-panel'),el('h2','',title),...fields);
  const action=(t,fn)=>{const b=el('button','',t);b.type='button';b.addEventListener('click',fn);return b;};
  const print=async()=>{try{await d.fonts.ready;const imgs=[...d.images];await Promise.all(imgs.map(i=>i.complete?Promise.resolve():new Promise(r=>{i.addEventListener('load',r,{once:true});i.addEventListener('error',r,{once:true});w.setTimeout(r,2000);})));w.focus();w.print();}catch{w.print();}};
  const toolbar=append(el('div','inv-toolbar'),action('طباعة / حفظ PDF',print),action('إغلاق المعاينة',()=>w.close()),el('small','','لحفظ PDF اختاري Save as PDF من نافذة الطباعة.'));
  const scroll=el('div','inv-scroll'),paper=el('main','inv-paper');
  d.body.append(toolbar,append(scroll,paper));
  const brand=el('div','inv-brand'),logo=el('img');logo.src=root.dataset.invoiceLogo;logo.alt='شعار دار الكردي';logo.addEventListener('error',()=>logo.remove(),{once:true});
  brand.append(logo,append(el('div'),el('strong','','دار الكردي'),el('small','','للإكسسوارات')));
  paper.append(el('div','inv-topline'),append(el('header','inv-header'),brand,append(el('div','inv-edition'),el('div','inv-ornament','✦'),el('b','','وثيقة الطلب'),el('span','','DAR AL-KURDI'))));
  paper.append(append(el('section','inv-title'),append(el('div'),el('h1','','ملخص طلب تجريبي'),el('p','','معاينة للعميل — ليست فاتورة رسمية')),el('div','inv-ref',val(o.reference))));
  const status=o.cancelled?'ملغى محليًا':'قيد المراجعة — محاكاة';
  paper.append(append(el('div','inv-meta'),panel('بيانات الطلب',field('رقم الطلب',o.reference,true),field('التاريخ',date(o.createdAt)),field('الحالة',status),field('عدد القطع',o.count)),panel('المستلم والتوصيل',field('الاسم',o.recipient),field('الهاتف',o.phone,true),field('هاتف بديل',o.phoneAlt,true),field('طريقة الاستلام',o.deliveryMethod==='pickup'?'استلام من المتجر':o.deliveryMethod==='delivery'?'توصيل':'غير محدد'),field('العنوان',o.address),field('الموعد المفضل',o.appointment))));
  paper.append(el('p','inv-notice',o.cancelled?'هذا الطلب التجريبي ملغى محليًا ولم يُرسل إلى المتجر.':'تم حفظ هذا الطلب للمعاينة فقط. لم يُرسل إلى المتجر ولم يُدفع أي مبلغ.'));
  paper.append(el('h2','inv-section-title','القطع المطلوبة'));
  const table=el('table','inv-table'),head=el('thead'),tr=el('tr');['#','اسم المنتج','الكمية','سعر الوحدة (ر.ي)','المجموع (ر.ي)'].forEach(t=>tr.append(el('th','',t)));head.append(tr);table.append(head);
  const rows=el('tbody');const items=Array.isArray(o.items)?o.items.filter(p=>p&&Number.isFinite(p.price)&&Number.isInteger(p.quantity)&&p.quantity>0):[];
  if(!items.length){const td=el('td','inv-empty','تفاصيل المنتجات غير محفوظة لهذا الطلب.');td.colSpan=5;rows.append(append(el('tr'),td));}
  items.forEach((p,i)=>{const r=el('tr');[i+1,(()=>{const n=val(p.name),opt=p.optionLabel||[p.color?'اللون: '+p.color:'',p.size?'المقاس: '+p.size:''].filter(Boolean).join(' · ');return opt&&!n.includes(opt)?n+' · '+opt:n})(),p.quantity,format(p.price),format(p.price*p.quantity)].forEach(v=>r.append(el('td','',v)));rows.append(r);});table.append(rows);paper.append(table);
  const total=el('section','inv-totals');const line=(k,v,cls='')=>append(el('div','inv-total-row '+cls),el('span','',k),el('strong','',v));
  const known=Number.isFinite(o.total)?money(o.total):'غير متاح';
  total.append(line('قيمة المنتجات',Number.isFinite(o.subtotal)?money(o.subtotal):known),line('رسوم التوصيل',o.deliveryFee===0?'مجانًا':Number.isFinite(o.deliveryFee)?money(o.deliveryFee):'لم تُحدد'),line(Number.isFinite(o.deliveryFee)?'الإجمالي':'قبل التوصيل',known,'inv-grand'),el('p','inv-hint',o.deliveryFee===0?'موعد وموقع الاستلام بانتظار الاعتماد.':Number.isFinite(o.deliveryFee)?'موعد التوصيل بانتظار التأكيد.':'الإجمالي النهائي يُحدد بعد احتساب التوصيل.'));
  if(items.length&&Number.isFinite(o.total)&&Math.abs(items.reduce((s,p)=>s+p.price*p.quantity,0)+(Number.isFinite(o.deliveryFee)?o.deliveryFee:0)-o.total)>0.01)total.append(el('p','inv-hint','مجموع صفوف المنتجات يختلف عن الإجمالي المحفوظ؛ يلزم التحقق قبل الاعتماد.'));
  paper.append(append(el('div','inv-finance'),panel('بيانات الدفع',field('طريقة الدفع',o.wallet),field('حالة الدفع',o.paymentStatus==='pending_review'?'بانتظار مراجعة الإثبات — تجربة':'غير مدفوع — تجربة'),...(o.paymentMethod==='wallet'||o.transferReference?[field('مرجع الحوالة',o.transferReference,true)]:[]),field('العملة','ريال يمني')),total));
  paper.append(append(el('footer','inv-footer'),el('div','inv-ornament','✦'),el('strong','','شكرًا لاختياركم دار الكردي'),el('small','','ملخص تجريبي محلي • لا يُعد إثباتًا للدفع أو فاتورة معتمدة.')));
  if(mode==='print'||mode==='pdf')void print();return true;
}
window.DKInvoice=Object.freeze({open});
})();
