/* Live administrative self-service. No credentials or profile data in browser storage. */
(()=>{
'use strict';
const root=document.getElementById('dap');if(!root)return;
const $=id=>document.getElementById(id),base=root.dataset.api,form=$('dapForm'),emailDialog=$('dapVerification'),emailForm=$('dapVerifyForm'),sessionDialog=$('dapSecurityConfirm');
let profile=null,emailStage=false,timer=0,resendAt=0,expiry=0;
function updateToken(token){if(!token)return;const meta=document.querySelector('meta[name="csrf-token"]');if(meta)meta.content=token;document.querySelectorAll('input[name="_token"]').forEach(i=>i.value=token);}
async function req(path='',method='GET',data){
 const multipart=data instanceof FormData,token=document.querySelector('meta[name="csrf-token"]')?.content;
 const r=await fetch(base+path,{method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token||'',...(data!==undefined&&!multipart?{'Content-Type':'application/json'}:{})},...(data!==undefined?{body:multipart?data:JSON.stringify(data)}:{})});
 let v={};try{v=await r.json()}catch{}
 if(!r.ok){const f=Object.values(v.errors||{}).flat();throw Error(r.status===401||r.status===419?'انتهت الجلسة؛ حدّث الصفحة.':r.status===403?'تعذر تنفيذ العملية؛ تحقق من صلاحيات الحساب.':f.length?f.join('، '):r.status>=500?'تعذر الاتصال بالخدمة أو إرسال البريد.':v.message||'تعذر تنفيذ العملية.')}
 updateToken(v.csrf_token);return v;
}
function text(id,t){$(id).textContent=t||''}
function image(target,url){target.replaceChildren();const el=document.createElement(url?'img':'i');if(url){el.src=url;el.alt='';Object.assign(el.style,{width:'100%',height:'100%',objectFit:'cover',borderRadius:'50%'});el.onerror=()=>image(target,null)}else el.className='bi bi-person-fill';target.append(el)}
function paint(p){
 profile=p;image($('dapAvatar'),p.avatar);const header=document.querySelector('.da-profile .da-avatar');if(header)image(header,p.avatar);const n=document.querySelector('[data-live-profile-name]');if(n)n.textContent=p.name;
 text('dapName',p.name);text('dapEmail',p.email);text('dapVerified',p.verified?'✓ بريد موثّق':'البريد غير موثّق');text('dapLastLogin',p.last_login_at?'آخر دخول: '+p.last_login_at.replace('T',' ').slice(0,16):'الجلسة الحالية');
 $('dapRemove').hidden=!p.avatar;form.elements.name.value=p.name||'';form.elements.email.value=p.email||'';form.elements.phone.value=p.phone||'';
}
function busy(el,fn){return async e=>{e?.preventDefault();if(el.dataset.busy)return;el.dataset.busy='1';const submit=el.matches('form')?el.querySelector('[type=submit]'):el;const old=submit?.disabled;if(submit)submit.disabled=true;try{await fn(e)}finally{if(submit)submit.disabled=!!old;delete el.dataset.busy;}}}
form.addEventListener('submit',busy(form,async()=>{try{const f=new FormData(form),p=await req('','PATCH',{name:f.get('name'),phone:f.get('phone')});paint(p);text('dapFormStatus',p.message)}catch(e){text('dapFormStatus',e.message)}}));
$('dapPhoto').addEventListener('change',busy($('dapPhoto'),async()=>{const file=$('dapPhoto').files[0];if(!file)return;if(file.size>1024*1024){text('dapStatus','حجم الصورة يجب ألا يتجاوز 1 ميجابايت.');$('dapPhoto').value='';return;}const f=new FormData();f.append('photo',file);try{const p=await req('/avatar','POST',f);paint(p);text('dapStatus',p.message)}catch(e){text('dapStatus',e.message)}finally{$('dapPhoto').value=''}}));
$('dapRemove').addEventListener('click',busy($('dapRemove'),async()=>{if(!confirm('حذف الصورة الشخصية؟'))return;try{const p=await req('/avatar','DELETE');paint(p);text('dapStatus',p.message)}catch(e){text('dapStatus',e.message)}}));
function emailReset(){clearInterval(timer);emailStage=false;emailForm.reset();emailForm.elements.new_email.readOnly=false;emailForm.elements.current_password.readOnly=false;emailForm.elements.current_password.required=true;emailForm.elements.code.required=false;$('dapCodeWrap').hidden=true;text('dapVerifyStatus','');text('dapVerifySubmit','إرسال رمز التحقق');}
function clock(){clearInterval(timer);const update=()=>{const rem=Math.max(0,Math.ceil((expiry-Date.now())/1000));text('dapCodeTimer',String(Math.floor(rem/60)).padStart(2,'0')+':'+String(rem%60).padStart(2,'0'));$('dapResend').disabled=Date.now()<resendAt;};update();timer=setInterval(update,250)}
async function sendEmail(){const f=emailForm.elements;if(!f.new_email.reportValidity()||!f.current_password.reportValidity())return;const p=await req('/email/start','POST',{email:f.new_email.value,current_password:f.current_password.value});emailStage=true;f.new_email.readOnly=true;f.current_password.readOnly=true;f.code.required=true;f.code.value='';$('dapCodeWrap').hidden=false;text('dapDestination','تم إرسال الرمز إلى '+f.new_email.value);text('dapVerifySubmit','تأكيد البريد الجديد');text('dapVerifyStatus',p.message);expiry=Date.now()+Number(p.expires_in)*1000;resendAt=Date.now()+45000;clock();f.code.focus();}
$('dapVerify').onclick=()=>{emailReset();emailDialog.showModal()};emailDialog.querySelector('[data-dap-close]').onclick=()=>emailDialog.close();emailDialog.addEventListener('close',emailReset);
emailForm.addEventListener('submit',busy(emailForm,async()=>{try{if(!emailStage){await sendEmail();return}const p=await req('/email/verify','POST',{code:emailForm.elements.code.value});paint(p);emailDialog.close();text('dapFormStatus',p.message)}catch(e){text('dapVerifyStatus',e.message)}}));
$('dapResend').onclick=busy($('dapResend'),async()=>{if(Date.now()<resendAt)return;try{await sendEmail()}catch(e){text('dapVerifyStatus',e.message)}});
const pass=$('dapPassForm');pass.addEventListener('submit',busy(pass,async()=>{const f=new FormData(pass);try{const p=await req('/password','POST',{current_password:f.get('current'),password:f.get('next'),password_confirmation:f.get('confirm')});pass.reset();pass.querySelectorAll('input').forEach(i=>i.type='password');text('dapPassStatus',p.message)}catch(e){text('dapPassStatus',e.message)}}));
root.querySelectorAll('[data-dap-eye]').forEach(b=>b.onclick=()=>{const i=b.parentElement.querySelector('input'),visible=i.type==='password';i.type=visible?'text':'password';b.querySelector('i').className='bi bi-'+(visible?'eye-slash':'eye');b.setAttribute('aria-label',visible?'إخفاء كلمة المرور':'إظهار كلمة المرور')});
$('dapEndSessions').onclick=()=>{ $('dapSessionsForm').reset();text('dapSessionsStatus','');sessionDialog.showModal()};
sessionDialog.querySelectorAll('[data-dap-security-close]').forEach(b=>b.onclick=()=>sessionDialog.close());sessionDialog.addEventListener('close',()=>{$('dapSessionsForm').reset()});
const sf=$('dapSessionsForm');sf.addEventListener('submit',busy(sf,async()=>{try{const p=await req('/sessions','POST',{current_password:sf.elements.current_password.value});sessionDialog.close();text('dapSecurityStatus',p.message)}catch(e){text('dapSessionsStatus',e.message)}}));
req().then(paint).catch(e=>{text('dapStatus',e.message);root.querySelectorAll('form button,form input,#dapPhoto,#dapRemove,#dapEndSessions').forEach(e=>e.disabled=true)});
})();
