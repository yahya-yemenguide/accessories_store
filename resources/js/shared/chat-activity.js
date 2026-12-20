(()=>{'use strict';
const endpoint=document.querySelector('meta[name=dk-chat-activity]')?.content;
if(!endpoint||window.DKChatActivity||!window.DarLive)return;
window.DKChatActivity=true;
let timer,busy=false,stopped=false,last=0,receipts=[],failures=0;
function schedule(delay=10000){
 clearTimeout(timer);
 if(!stopped&&!document.hidden)timer=setTimeout(pulse,Math.max(delay,3000-(Date.now()-last)));
}
async function pulse(){
 if(stopped||document.hidden||busy)return;
 if(Date.now()-last<3000){schedule(3000-(Date.now()-last));return;}
 busy=true;last=Date.now();
 try{
  const state=await DarLive.post(endpoint,{receipts});
  // Receipt follows actual receipt of the message envelope, not presence alone.
  receipts=(Array.isArray(state.deliveries)?state.deliveries:[]).slice(0,20)
   .filter(m=>/^\d+$/.test(String(m.conversation))&&/^\d+$/.test(String(m.id)))
   .map(m=>({conversation:String(m.conversation),id:String(m.id)}));
  failures=0;
 }catch{failures=Math.min(failures+1,4)}
 finally{busy=false;schedule(failures?Math.min(60000,10000*2**failures):receipts.length?3000:10000)}
}
function wake(){if(!document.hidden)schedule(0);else clearTimeout(timer)}
document.addEventListener('visibilitychange',wake);
window.addEventListener('online',wake);
window.addEventListener('pagehide',()=>{stopped=true;clearTimeout(timer)});
window.addEventListener('pageshow',()=>{stopped=false;wake()});
pulse();
})();
