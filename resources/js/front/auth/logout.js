(()=>{'use strict';if(window.DKLogout)return;let busy=false;
window.DKLogout=async()=>{if(busy)return;busy=true;
try{const c=window.DKLogoutConfig;const r=await fetch(c.url,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','X-CSRF-TOKEN':c.token,'X-Requested-With':'XMLHttpRequest'}});
if(r.status===419){location.reload();return;}if(!r.ok)throw Error();const data=await r.json();
try{window.DKDraft?.clearAll();window.DKAdmin?.clearAll();sessionStorage.removeItem('dk-account-preview');sessionStorage.removeItem('dk-admin-drawer-open-v1');sessionStorage.removeItem('dkc-demo-order');}catch{}
location.replace(data.redirect);
}catch{alert('تعذر تسجيل الخروج. تحقق من الاتصال وأعد المحاولة.');}finally{busy=false;}};
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
// Capture before the historical demo listener, without changing sidebar geometry.
document.addEventListener('click',e=>{const b=e.target.closest?.('#daLogout');if(!b)return;e.preventDefault();e.stopImmediatePropagation();if(confirm('هل تريد تسجيل الخروج؟'))window.DKLogout();},true);
})();
