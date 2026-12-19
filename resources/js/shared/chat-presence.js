(()=>{'use strict';
if(window.DKChatPresence)return;
window.DKChatPresence=function({endpoint,input,active,conversation=()=>null,paint}){
 let changedAt=0,lastSent=0,busy=false,stopped=false;
 const visible=()=>!document.hidden&&active();
 async function pulse(force=false){
   if(stopped||!visible()||busy)return;
   if(!force&&Date.now()-lastSent<3500)return;
   const id=conversation(),typing=!!(input.value.trim()&&Date.now()-changedAt<6500);
   busy=true;lastSent=Date.now();
   try{const state=await DarLive.post(endpoint,{typing, ...(id?{conversation:Number(id)}:{})});
     if(visible()&&conversation()===id)paint(state);
   }catch{if(visible())paint(null)}
   finally{busy=false}
 }
 const onInput=()=>{changedAt=Date.now();pulse()};
 const pause=()=>{changedAt=0;if(visible()&&Date.now()-lastSent>=2000)pulse(true)};
 input.addEventListener('input',onInput);input.addEventListener('blur',pause);
 let timer=setInterval(()=>pulse(),5000);
 document.addEventListener('visibilitychange',()=>{if(document.hidden)changedAt=0;else pulse()});
 window.addEventListener('pagehide',()=>{stopped=true;clearInterval(timer)},{once:true});
 window.addEventListener('pageshow',e=>{if(e.persisted&&stopped){stopped=false;timer=setInterval(()=>pulse(),5000);pulse(true)}});
 pulse(true);
 return {refresh(){changedAt=0;if(Date.now()-lastSent>=2000)pulse(true)},clear:pause};
};
window.DKChatPresenceLabel=function(state,staff=false){
 if(!state)return 'تعذر التحقق من الاتصال';
 if(state.typing)return staff?'تكتب الآن…':'يكتب الآن…';
 if(state.online)return staff?'متصلة بالمحادثة':'متصل بالمحادثة';
 if(state.lastSeen){const date=new Date(state.lastSeen);if(!Number.isNaN(date.getTime()))return 'آخر ظهور: '+new Intl.DateTimeFormat('ar-YE',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Aden'}).format(date)}
 return staff?'غير متصلة الآن':'غير متصل الآن';
};
})();
