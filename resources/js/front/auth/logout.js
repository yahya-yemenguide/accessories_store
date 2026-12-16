(()=>{
  'use strict';
  if(window.DKLogout)return;
  let busy=false,dialog,confirmButton,cancelButton,title,description,action;
  function ensureDialog(){
    if(dialog)return;
    const style=document.createElement('style');
    style.textContent=`
      .dk-logout-dialog{box-sizing:border-box;width:min(92vw,420px);max-height:90vh;margin:auto;padding:0;border:1px solid #c6a16b;border-radius:24px;background:#fff8ed;color:#432418;box-shadow:0 24px 70px #12070480,0 0 0 3px #a8713e55;font:inherit;text-align:center;overflow:auto}
      .dk-logout-dialog::backdrop{background:#1d0c09a8;backdrop-filter:blur(5px)}
      .dk-logout-card{padding:28px 22px;display:grid;justify-items:center;gap:14px}
      .dk-logout-icon{display:grid;place-items:center;width:66px;height:66px;border-radius:50%;background:#f3dfbc;color:#854e24;font-size:29px;border:1px solid #d8b47b}
      .dk-logout-dialog h2{font:inherit;font-size:22px;font-weight:800;color:inherit;margin:0}
      .dk-logout-dialog p{font-size:14px;line-height:1.7;margin:0;color:inherit;white-space:pre-line}
      .dk-logout-actions{display:flex;gap:10px;width:100%;margin-top:5px}
      .dk-logout-actions button{flex:1;min-height:44px;border-radius:12px;border:1px solid #b88e55;padding:9px 12px;font:inherit;font-weight:700;cursor:pointer}
      .dk-logout-actions button[hidden]{display:none!important}
      .dk-logout-actions [data-dk-logout-ok]{background:linear-gradient(130deg,#e9c88d,#ac783b);color:#29170c}
      .dk-logout-actions [data-dk-logout-cancel]{background:transparent;color:inherit}
      .dk-logout-actions button:disabled{opacity:.6;cursor:wait}
      html[data-theme="dark"] .dk-logout-dialog,body[data-theme="dark"] .dk-logout-dialog,body.dark-mode .dk-logout-dialog,html.dark .dk-logout-dialog{background:#352018;color:#fff0db;border-color:#ac7c41}
      @media(prefers-reduced-motion:no-preference){.dk-logout-dialog[open]{animation:dkLogoutEnter .22s ease-out both}@keyframes dkLogoutEnter{from{opacity:0;transform:translateY(8px) scale(.97)}to{opacity:1;transform:none}}}
    `;
    document.head.append(style);
    dialog=document.createElement('dialog');dialog.className='dk-logout-dialog';dialog.dir='rtl';
    dialog.setAttribute('aria-labelledby','dkLogoutTitle');dialog.setAttribute('aria-describedby','dkLogoutDescription');
    dialog.innerHTML='<div class="dk-logout-card"><span class="dk-logout-icon" aria-hidden="true"><i class="bi bi-box-arrow-left"></i></span><h2 id="dkLogoutTitle"></h2><p id="dkLogoutDescription"></p><div class="dk-logout-actions"><button type="button" data-dk-logout-ok></button><button type="button" data-dk-logout-cancel>إلغاء</button></div></div>';
    document.body.append(dialog);
    title=dialog.querySelector('h2');description=dialog.querySelector('p');confirmButton=dialog.querySelector('[data-dk-logout-ok]');cancelButton=dialog.querySelector('[data-dk-logout-cancel]');
    confirmButton.addEventListener('click',()=>{if(!busy)action?.()});
    cancelButton.addEventListener('click',()=>{if(!busy)dialog.close()});
    dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault()});
    dialog.addEventListener('click',e=>{if(e.target===dialog&&!busy)dialog.close()});
  }
  function message(heading,text,ok,callback,canCancel=false){
    ensureDialog();title.textContent=heading;description.textContent=text;confirmButton.textContent=ok;action=callback;cancelButton.hidden=!canCancel;
    if(!dialog.open)dialog.showModal();(canCancel?cancelButton:confirmButton).focus();
  }
  async function logout(){
    if(busy)return;
    ensureDialog();busy=true;confirmButton.disabled=true;cancelButton.disabled=true;
    title.textContent='تسجيل الخروج';description.textContent='جارٍ إنهاء الجلسة بأمان…';confirmButton.textContent='جارٍ التنفيذ';
    const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),30000);
    try{
      const c=window.DKLogoutConfig;
      if(!c?.url||!c?.token)throw Error('config');
      const r=await fetch(c.url,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'Accept':'application/json','X-CSRF-TOKEN':c.token,'X-Requested-With':'XMLHttpRequest'}});
      if(r.status===419){message('انتهت جلسة الحماية','حدّث الصفحة قبل إعادة محاولة تسجيل الخروج.','تحديث الصفحة',()=>location.reload());return;}
      if(!r.ok)throw Error('response');
      const data=await r.json();const redirect=new URL(data.redirect,location.href);
      if(redirect.origin!==location.origin||!data.redirect)throw Error('redirect');
      try{window.DKDraft?.clearAll();window.DKAdmin?.clearAll();sessionStorage.removeItem('dk-account-preview');sessionStorage.removeItem('dk-admin-drawer-open-v1');sessionStorage.removeItem('dkc-demo-order');}catch{}
      location.replace(redirect.href);
    }catch{message('تعذر تسجيل الخروج','تحقق من الاتصال ثم أعد المحاولة.','إعادة المحاولة',logout,true);}
    finally{clearTimeout(timeout);busy=false;confirmButton.disabled=false;cancelButton.disabled=false;}
  }
  // Existing callers already confirm in their own UI; the capture listener below
  // replaces legacy native confirmations in both account and administration pages.
  window.DKLogout=logout;
  document.addEventListener('click',e=>{
    const button=e.target.closest?.('#daLogout,[data-dk-logout],[data-section="logout"]');
    if(!button)return;
    e.preventDefault();e.stopImmediatePropagation();
    if(busy)return;
    message('تسجيل الخروج','هل تريد تسجيل الخروج من حسابك؟','تسجيل الخروج',logout,true);
  },true);
  window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
})();
