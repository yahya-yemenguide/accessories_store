/* Shared customer-side order presentation. Local design preview only. */
(()=>{'use strict';
const labels={unpaid:'غير مدفوع',pending_review:'بانتظار التحقق من التحويل',paid:'مدفوع',rejected:'التحويل مرفوض',refund_pending:'بانتظار استرداد المبلغ',partially_refunded:'مسترد جزئيًا',refunded:'مسترد بالكامل'};
const state=o=>o.cancelled?'ملغي':({review:'بانتظار التأكيد',confirmed:'تم تأكيد الطلب',preparing:'قيد التجهيز',ready:o.deliveryMethod==='pickup'?'جاهز للاستلام':'جاهز للشحن',shipping:o.deliveryMethod==='pickup'?'جاهز للاستلام':'قيد التوصيل',delivered:'تم التسليم'}[o.demoStatus]||'بانتظار التأكيد');
const payment=o=>labels[o.paymentStatus]||'غير مدفوع';
const amount=v=>(window.DarDisplay?.original(v)??(Number(v).toLocaleString('ar-YE')+' ر.ي'));
const subtotal=o=>Number.isFinite(o.subtotal)?o.subtotal:Array.isArray(o.items)?o.items.reduce((a,p)=>a+Number(p.price)*Number(p.quantity),0):0;
const discount=o=>Number.isFinite(o.discount)?o.discount:null;
const discountLabel=o=>discount(o)===null?'غير محفوظ':amount(discount(o));
const originalLabel=o=>discount(o)===null?'غير محفوظ':amount(subtotal(o)+discount(o));
const appointment=o=>o.confirmedAppointment||'بانتظار تأكيد المتجر';
const address=o=>o.deliveryMethod==='pickup'?(o.pickupLocation||'بانتظار تحديد نقطة الاستلام'):o.address||'غير مكتمل';
const refund=o=>Number.isFinite(o.refundedAmount)?Math.max(0,Math.min(o.total,o.refundedAmount)):0;
function notify(o,event,title,body){try{const key='dkc-notification-preview-v1';let list=JSON.parse(localStorage.getItem(key)||'[]');if(!Array.isArray(list))list=[];const id='order-'+o.reference+'-'+event;if(list.some(x=>x.id===id))return;list.unshift({id,type:'orders',title,body:o.reference+' — '+body,at:Date.now(),read:false,orderRef:o.reference});localStorage.setItem(key,JSON.stringify(list.slice(0,150)));window.dispatchEvent(new StorageEvent('storage',{key}));}catch{}}
function notice(o,event='created'){notify(o,event,event==='created'?'تم تسجيل الطلب':event==='proof'?'إعادة إرفاق إثبات التحويل':event==='cancel'?'تم إلغاء الطلب':'تحديث الطلب',event==='proof'?'بانتظار مراجعة إثبات الدفع — معاينة':event==='cancel'?(o.paymentStatus==='refund_pending'?'بانتظار استرداد المبلغ — معاينة':'تم الإلغاء — معاينة'):state(o)+' — '+payment(o)+' — معاينة');}
function clearSamples(){try{const key='dkc-notification-preview-v1';const items=JSON.parse(localStorage.getItem(key)||'[]');if(!Array.isArray(items))return;localStorage.setItem(key,JSON.stringify(items.filter(x=>!String(x.orderRef||'').startsWith('SAMPLE-DK-')&&!String(x.orderRef||'').startsWith('DEMO-REVIEW-'))));window.dispatchEvent(new StorageEvent('storage',{key}));}catch{}}
window.dkOrderState=Object.freeze({state,payment,amount,subtotal,discount,discountLabel,originalLabel,appointment,address,refund,notify,notice,clearSamples});
})();
