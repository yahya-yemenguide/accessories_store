(()=>{'use strict';const base=document.querySelector('meta[name=dar-live-base]')?.content;if(!base)return;
const csrf=()=>document.querySelector('meta[name=csrf-token]')?.content||'';
async function request(path,method='GET',data){
 const options={method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf()}};
 if(data!==undefined){options.headers['Content-Type']='application/json';options.body=JSON.stringify(data)}
 const response=await fetch(base.replace(/\/$/,'')+'/'+path.replace(/^\//,''),options);
 const result=await response.json().catch(()=>null);
 if(response.redirected)throw new Error('انتهت جلسة الدخول أو تعذر الوصول. حدّثي الصفحة وسجّلي الدخول.');
 if(!response.ok)throw new Error(Object.values(result?.errors||{}).flat()[0]||result?.message||'تعذر الاتصال بالخادم.');
 if(!result||typeof result!=='object')throw new Error('رد غير متوقع من الخادم. حدّثي الصفحة وحاولي مجددًا.');
 if(typeof result.csrf==='string'&&result.csrf){const meta=document.querySelector('meta[name=csrf-token]');if(meta)meta.content=result.csrf;}
 return result;
}
window.DarLive={get:p=>request(p),post:(p,d)=>request(p,'POST',d),base,show(e){alert(e?.message||'تعذر تنفيذ العملية.')}};
})();
