(()=>{'use strict';
if(window.DKChatPresence)return;
const minGap=2100,interval=2700;
window.DKChatPresence=function({endpoint,input,active,conversation=()=>null,received=()=>null,paint}){
 let changedAt=0,lastSent=0,busy=false,stopped=false,pending=false,typingId=null;
 const delivered=new Map(),visible=()=>!document.hidden&&active();
 async function pulse(){
   if(stopped||!visible()||busy||Date.now()-lastSent<minGap)return;
   const id=conversation(),typing=!!(id&&input.value.trim()&&Date.now()-changedAt<4200),stopTyping=!!(id&&typingId===id&&!typing);
   const latest=id?received():null,ack=latest&&BigInt(latest)>BigInt(delivered.get(String(id))||'0')?String(latest):null;
   busy=true;lastSent=Date.now();pending=false;
   try{const state=await DarLive.post(endpoint,{typing,stop_typing:stopTyping,...(id?{conversation:String(id)}:{}),...(ack?{delivered_up_to:ack}:{})});
     if(ack)delivered.set(String(id),ack);
     if(typing)typingId=id;else if(stopTyping)typingId=null;
     if(visible()&&conversation()===id)paint(state);
   }catch{if(visible()&&conversation()===id)paint(null)}
   finally{busy=false;if(pending)queueMicrotask(pulse)}
 }
 let trailing;
 function schedule(){pending=true;clearTimeout(trailing);if(Date.now()-lastSent>=minGap&&!busy)pulse();else trailing=setTimeout(pulse,Math.max(100,minGap-(Date.now()-lastSent)+50))}
 const onInput=()=>{changedAt=input.value.trim()?Date.now():0;schedule()};
 const pause=()=>{changedAt=0;schedule()};
 input.addEventListener('input',onInput);input.addEventListener('blur',pause);
 let timer=setInterval(pulse,interval);
 document.addEventListener('visibilitychange',()=>{if(document.hidden)changedAt=0;else schedule()});
 window.addEventListener('online',schedule);
 window.addEventListener('offline',()=>{if(visible())paint(null)});
 window.addEventListener('pagehide',()=>{stopped=true;clearInterval(timer);clearTimeout(trailing)});
 window.addEventListener('pageshow',e=>{if(e.persisted&&stopped){stopped=false;timer=setInterval(pulse,interval);schedule()}});
 pulse();
 return {refresh(){changedAt=0;schedule()},clear:pause,received:schedule};
};
window.DKChatPresenceLabel=function(state,staff=false){
 if(!state)return 'جارٍ استعادة الاتصال…';
 if(state.available===false)return 'حالة الاتصال غير متاحة مؤقتًا';
 if(state.typing)return staff?'تكتب الآن':'يكتب الآن';
 if(state.online)return staff?'متصلة الآن':'متصل الآن';
 if(state.lastSeen){
   const date=new Date(state.lastSeen);
   if(!Number.isNaN(date.getTime())){
     const zone='Asia/Aden',day=d=>new Intl.DateTimeFormat('en-CA',{timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit'}).format(d);
     const now=new Date(),yesterday=new Date(now.getTime()-86400000),time=new Intl.DateTimeFormat('ar-YE',{timeZone:zone,hour:'numeric',minute:'2-digit'}).format(date);
     if(day(date)===day(now))return 'آخر ظهور اليوم، '+time;
     if(day(date)===day(yesterday))return 'آخر ظهور أمس، '+time;
     return 'آخر ظهور: '+new Intl.DateTimeFormat('ar-YE',{dateStyle:'short',timeStyle:'short',timeZone:zone}).format(date);
   }
 }
 return 'لا يوجد آخر ظهور مسجّل بعد';
};
window.DKChatReceipt=function(m){
 const state=m.read?'read':m.delivered?'delivered':'sent';
 return {state,icon:state==='sent'?'check2':'check2-all',label:state==='read'?'تمت القراءة':state==='delivered'?'تم التسليم':'تم الإرسال'};
};
window.DKChatReceiptMarkup=function(m){
 const r=window.DKChatReceipt(m);
 return '<span class="dk-chat-receipt is-'+r.state+'" data-chat-receipt="'+String(m.id).replace(/[^0-9]/g,'')+'" title="'+r.label+'" aria-label="'+r.label+'"><svg viewBox="0 0 24 18" width="24" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9l5 5L17 4"/><path class="dk-receipt-second" d="M10 11l3 3L23 4"/></svg></span>';
};
window.DKChatUpdateReceipts=function(root,messages){
 const byId=new Map(messages.map(m=>[String(m.id),m]));
 root.querySelectorAll('[data-chat-receipt]').forEach(el=>{const m=byId.get(el.dataset.chatReceipt);if(!m)return;const r=window.DKChatReceipt(m);el.className='dk-chat-receipt is-'+r.state;el.title=r.label;el.setAttribute('aria-label',r.label);const icon=el.querySelector('i');if(icon)icon.className='bi bi-'+r.icon;});
};
window.DKChatApplyCursors=function(messages,state){
 if(state.readThrough==null||state.deliveredThrough==null)return messages;
 const read=BigInt(state.readThrough),delivered=BigInt(state.deliveredThrough);
 return messages.map(m=>m.mine?{...m,read:BigInt(m.id)<=read,delivered:BigInt(m.id)<=delivered}:m);
};
window.DKChatMessageContent=function(messages){return JSON.stringify(messages.map(({read,delivered,...m})=>m))};
})();

