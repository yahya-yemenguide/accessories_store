(()=>{'use strict';const base=document.querySelector('meta[name=dar-live-base]')?.content;if(!base)return;
const csrf=()=>document.querySelector('meta[name=csrf-token]')?.content||'';
async function request(path,method='GET',data){
 const options={method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf()}};
 if(data!==undefined){options.headers['Content-Type']='application/json';options.body=JSON.stringify(data)}
 const response=await fetch(base.replace(/\/$/,'')+'/'+path.replace(/^\//,''),options);
 const result=await response.json().catch(()=>null);
 if(response.redirected)throw new Error('انتهت جلسة الدخول أو تعذر الوصول. حدّثي الصفحة وسجّلي الدخول.');
 if(!response.ok){
   // Laravel debug errors may contain raw SQL, credentials paths and stack traces.
   if(response.status>=500)throw new Error('حدث خلل بالخادم. حاولي مرة أخرى بعد قليل.');
   if(response.status===401||response.status===419)throw new Error('انتهت جلسة الدخول. حدّثي الصفحة وسجّلي الدخول.');
   if(response.status===429)throw new Error('تم إرسال طلبات كثيرة. انتظري قليلًا ثم حاولي مجددًا.');
   const message=response.status===422?(Object.values(result?.errors||{}).flat()[0]||result?.message):result?.message;
   throw new Error(typeof message==='string'&&message&&!/SQLSTATE|QueryException|Stack trace/i.test(message)?message:'تعذر تنفيذ العملية.');
 }
 if(!result||typeof result!=='object')throw new Error('رد غير متوقع من الخادم. حدّثي الصفحة وحاولي مجددًا.');
 if(typeof result.csrf==='string'&&result.csrf){const meta=document.querySelector('meta[name=csrf-token]');if(meta)meta.content=result.csrf;}
 return result;
}
window.DarLive={get:p=>request(p),post:(p,d)=>request(p,'POST',d),base,show(e){alert(e?.message||'تعذر تنفيذ العملية.')}};
})();

