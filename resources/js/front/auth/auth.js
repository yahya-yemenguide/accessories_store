/* Dar Al-Kurdi account UI — one AJAX entry, real server validation, no demo auth. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const shell = document.getElementById('dkAuth');
  if (!shell) return;
  const status = document.getElementById('dkAuthStatus');
  if (status) { status.hidden = true; status.textContent = ''; }
  // These legacy preview-only states are not part of the public authentication flow.
  shell.querySelectorAll('[data-view="invite"],[data-view="success"]').forEach(el => el.remove());
  const views = [...shell.querySelectorAll('[data-view]')];
  const sides = [...shell.querySelectorAll('[data-side]')];
  const panels = [...shell.querySelectorAll('[data-panel]')];
  let token = document.querySelector('meta[name="csrf-token"]')?.content;
  let flowId = shell.dataset.flowId || null;
  const states = ['login-verify','force-password','verify','reset-verify','reset','google-complete','google-link'];
  let pending = states.includes(shell.dataset.loginState) ? shell.dataset.loginState : null;
  let loginArea = shell.dataset.loginArea || 'front';
  let busy = false, current = 'login', switching = false, timer = 0, focusTimer = 0, fieldSequence = 0;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const timers = new Map();
  let expiryTimer = 0;

  // Native modal sits outside the animated/overflow-hidden shell and is keyboard accessible.
  const dialog = document.createElement('dialog');
  dialog.className = 'dk-auth-feedback';
  dialog.setAttribute('dir','rtl');
  dialog.setAttribute('aria-labelledby','dkFeedbackTitle');
  dialog.setAttribute('aria-describedby','dkFeedbackText');
  dialog.innerHTML = '<div class="dk-feedback-card"><div class="dk-feedback-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div><h2 id="dkFeedbackTitle"></h2><p id="dkFeedbackText"></p><button type="button" class="dk-primary" data-close-feedback>حسنًا</button></div>';
  document.body.append(dialog);
  const close = dialog.querySelector('[data-close-feedback]');
  close.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
  function modal(text, level='error') {
    dialog.dataset.level = level === 'success' ? 'success' : 'error';
    dialog.querySelector('#dkFeedbackTitle').textContent = level === 'success' ? 'تمت العملية بنجاح' : 'تعذر إكمال العملية';
    dialog.querySelector('#dkFeedbackText').textContent = text || 'حدث خطأ غير متوقع. أعد المحاولة.';
    dialog.querySelector('.dk-feedback-icon i').className = level === 'success' ? 'bi bi-check2-circle' : 'bi bi-exclamation-triangle';
    if (!dialog.open) dialog.showModal();
    close.focus();
  }
  const activeView = () => views.find(v => v.dataset.view === current);
  const activeForm = () => activeView()?.querySelector('form[data-demo-form]');
  const formKind = form => form?.dataset.demoForm || '';
  const inputMap = {
    login:{identifier:'#dkLoginEmail',password:'#dkLoginPass'},
    setup:{setup_key:'#dkSetupKey',name:'#dkSetupName',username:'#dkSetupUsername',email:'#dkSetupEmail',password:'#dkSetupPass',password_confirmation:'#dkSetupConfirm'},
    register:{name:'#dkName',email:'#dkRegEmail',password:'#dkRegPass',password_confirmation:'#dkRegConfirm'},
    forgot:{email:'#dkForgotEmail'},
    'google-link':{password:'#dkLinkPass'},
    'force-password':{password:'[data-strength]',password_confirmation:'[data-confirm]'},
    reset:{password:'[data-strength]',password_confirmation:'[data-confirm]'},
    'google-complete':{password:'[data-strength]',password_confirmation:'[data-confirm]'}
  };
  function fieldTarget(form,key) {
    if (!form) return null;
    if (key==='code') return form.querySelector('.dk-otp');
    const selector = inputMap[formKind(form)]?.[key];
    return selector ? form.querySelector(selector) : null;
  }
  function clearField(form,key) {
    const input=fieldTarget(form,key);
    if (!input) return;
    const group=input.closest('.dk-field')||input;
    group.classList.remove('dk-invalid');
    if(key==='code'){
      input.querySelectorAll('input').forEach(el=>{el.removeAttribute('aria-invalid');el.removeAttribute('aria-describedby');});
      const p=form.querySelector('.dk-otp-error');if(p)p.hidden=true;
    } else {input.removeAttribute('aria-invalid');input.removeAttribute('aria-describedby');}
    form.querySelectorAll('[data-field-error]').forEach(el=>{if(el.dataset.fieldError===key)el.remove();});
  }
  function clearErrors(form) {
    if (!form) return;
    for (const key of [...Object.keys(inputMap[formKind(form)]||{}),'code']) clearField(form,key);
  }
  function fieldError(form,key,message) {
    const input=fieldTarget(form,key);
    if (!input) return false;
    clearField(form,key);
    const group=input.closest('.dk-field')||input;
    group.classList.add('dk-invalid');
    const p=document.createElement('p');
    p.className='dk-field-error';p.dataset.fieldError=key;p.id='dk-field-error-'+(++fieldSequence);
    p.setAttribute('role','alert');p.textContent=message;
    group.insertAdjacentElement('afterend',p);
    const inputs=key==='code'?[...input.querySelectorAll('input')]:[input];
    inputs.forEach(el=>{el.setAttribute('aria-invalid','true');el.setAttribute('aria-describedby',p.id);});
    return true;
  }
  function showErrors(form,errors,fallback) {
    const general=[];let first=null;
    for (const [key,messages] of Object.entries(errors||{})) {
      const msg=Array.isArray(messages)?messages[0]:messages;
      if (!msg) continue;
      if (fieldError(form,key,String(msg))) { if(!first)first=fieldTarget(form,key); }
      else general.push(String(msg));
    }
    if (first) (first.matches('input')?first:first.querySelector('input'))?.focus();
    if (general.length) modal(general.join('\n'));
    else if (!first) modal(fallback);
  }
  function validate(form,data) {
    clearErrors(form);
    const errors={};
    for (const [key,selector] of Object.entries(inputMap[formKind(form)]||{})) {
      const input=form.querySelector(selector);
      if (!input || !(key in data)) continue;
      const value=String(data[key]??'');
      if(key==='setup_key'&&!/^[0-9a-f]{64}$/.test(value))errors[key]='أدخل مفتاح الإعداد السري المكون من 64 خانة.';
      else if(key==='username'&&!/^[A-Za-z0-9_-]+$/.test(value))errors[key]='أدخل اسم مستخدم بحروف إنجليزية أو أرقام أو شرطة.';
      else if (!value.trim() && !['password','password_confirmation'].includes(key)) errors[key]=key==='name'?'أدخل الاسم.':key==='email'?'أدخل البريد الإلكتروني.':'أدخل البريد الإلكتروني أو اسم المستخدم.';
      else if (!value.length) errors[key]=key==='password_confirmation'?'أعد كتابة كلمة المرور.':'أدخل كلمة المرور.';
      else if(key==='email' && input.validity.typeMismatch)errors[key]='أدخل بريدًا إلكترونيًا صحيحًا.';
      else if(input.maxLength>0 && value.length>input.maxLength)errors[key]='القيمة المدخلة طويلة جدًا.';
      else if(key==='password' && input.minLength>0 && value.length<input.minLength)errors[key]='كلمة المرور يجب ألا تقل عن '+input.minLength+' أحرف.';
      else if(['password','password_confirmation'].includes(key)&&new TextEncoder().encode(value).length>72)errors[key]='كلمة المرور طويلة جدًا.';
    }
    if ('password_confirmation' in data && data.password!==data.password_confirmation && !errors.password_confirmation)errors.password_confirmation='كلمتا المرور غير متطابقتين.';
    if ('code' in data && !/^\d{6}$/.test(data.code))errors.code='أدخل رمز التحقق المكون من 6 أرقام.';
    if(Object.keys(errors).length){showErrors(form,errors);return false;}
    return true;
  }
  // Same-origin session snapshot; only retry a request that Laravel rejected
  // with 419 before it reached its controller, and never replay another flow.
  async function readSession(signal) {
    const url=new URL(shell.dataset.loginUrl,location.href);
    if(url.origin!==location.origin)throw new Error('Unexpected auth origin');
    const res=await fetch(url.href,{method:'GET',credentials:'same-origin',cache:'no-store',signal,headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
    if(!res.ok)throw new Error('Session unavailable');
    const value=await res.json();
    if(typeof value.csrf_token!=='string'||!value.csrf_token)throw new Error('Session token unavailable');
    token=value.csrf_token;
    const meta=document.querySelector('meta[name="csrf-token"]');if(meta)meta.content=token;
    shell.querySelectorAll('input[name="_token"]').forEach(input=>input.value=token);
    return value;
  }
  async function request(url,data={},form=activeForm()) {
    if (busy) return null;
    if (!url || !token) {modal('تعذر تهيئة صفحة الحساب. حدّث الصفحة ثم حاول مجددًا.');return null;}
    busy=true;shell.setAttribute('aria-busy','true');
    const buttons=[...shell.querySelectorAll('button[type="submit"]')].filter(b=>!b.disabled);
    buttons.forEach(b=>{b.disabled=true;b.classList.add('dk-auth-loading');});
    if(form)clearErrors(form);
    const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),60000);
    try {
      const send=()=>fetch(url,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest',...(pending&&flowId?{'X-DK-Flow':flowId}:{})},body:JSON.stringify(data)});
      if(pending&&!flowId){
        modal('لا يمكن تحديد جلسة التحقق الحالية. حدّث الصفحة قبل المتابعة.');return null;
      }
      let res=await send();
      if(res.status===419){
        let snapshot;
        try{snapshot=await readSession(controller.signal);}catch(e){modal('تعذر تجديد جلسة الحماية. تحقق من الاتصال ثم أعد المحاولة.');return null;}
        if(snapshot.stage==='done'){applyState(snapshot);return null;}
        const sameFlow=pending&&flowId&&snapshot.stage===pending&&snapshot.flow_id===flowId;
        const sameGuest=!pending&&snapshot.stage==='login';
        if(sameFlow||sameGuest)res=await send();
        else if(states.includes(snapshot.stage)){
          modal('تغيرت جلسة التحقق في نافذة أخرى. حدّث الصفحة قبل المتابعة.');return null;
        }else{
          pending=null;flowId=null;show('login');modal('انتهت جلسة التحقق على الخادم. ابدأ العملية من جديد لطلب رمز جديد.');return null;
        }
        if(res.status===419){modal('تعذر حفظ جلسة الحماية. تحقق من إعدادات ملفات تعريف الارتباط ثم أعد المحاولة.');return null;}
      }
      let value;try{value=await res.json();}catch{modal('لم تصل استجابة صالحة من الخادم. تحقق من الاتصال وأعد المحاولة.');return null;}
      if (!res.ok) {
        if(value.stage==='expired'){pending=null;flowId=null;show('login');modal(value.message||'انتهت الجلسة. ابدأ العملية من جديد.');return null;}
        if(value.retry_after)countdown(activeView()?.querySelector('[data-resend]'),Number(value.retry_after));
        if(value.errors)showErrors(form,value.errors,value.message);
        else modal(res.status>=500?(res.status===503&&value.message?value.message:'حدث خطأ في النظام. أعد المحاولة.'):value.message||'تعذر إكمال الطلب.');
        return null;
      }
      return value;
    }catch(e){modal(e.name==='AbortError'?'استغرق الطلب وقتًا طويلًا. تحقق من بريدك أو أعد المحاولة.':'تعذر الاتصال. تحقق من الإنترنت ثم أعد المحاولة.');return null;}
    finally{clearTimeout(timeout);busy=false;shell.removeAttribute('aria-busy');buttons.forEach(b=>{b.disabled=false;b.classList.remove('dk-auth-loading');});}
  }
  function applyState(value) {
    if(!value)return;
    if(value.stage==='done'&&value.redirect){views.forEach(clearSecrets);location.assign(value.redirect);return;}
    if(states.includes(value.stage)){
      pending=value.stage;flowId=value.flow_id||null;loginArea=value.area||loginArea;
      const view=views.find(v=>v.dataset.view===value.stage);
      if(!view){modal('تعذر عرض مرحلة التحقق. حدّث الصفحة.');return;}
      const mask=view.querySelector('[data-login-mask],[data-account-mask]');if(mask)mask.textContent=value.masked_email||'';
      const form=view.querySelector('form');
      if(['verify','reset-verify','login-verify'].includes(value.stage)&&form){resetOtp(form);countdown(form.querySelector('[data-resend]'),value.retry_after||0);}
      show(value.stage);
      if(value.stage==='login-verify')startExpiry(view,value.expires_in);
      return;
    }
    if(['suspended','expired','login','forbidden'].includes(value.stage)){pending=null;flowId=null;show('login');if(value.setup_complete){shell.querySelectorAll('[data-setup-link]').forEach(el=>el.remove());const setup=views.find(v=>v.dataset.view==='setup');if(setup){clearSecrets(setup);setup.remove();}if(shell.dataset.accountUrl){const accountUrl=new URL(shell.dataset.accountUrl,location.href);if(accountUrl.origin===location.origin)history.replaceState(null,'',accountUrl.href);}}if(value.message)modal(value.message,value.level);return;}
    modal('لم يتم التعرف على حالة الطلب. حدّث الصفحة وحاول مجددًا.');
  }
  const setInteractive=(el,yes)=>{el.inert=!yes;el.setAttribute('aria-hidden',String(!yes));};
  function clearSecrets(view){
    if(!view)return;
    view.querySelectorAll('input[type="password"],input[data-strength],input[data-confirm],.dk-field input').forEach(input=>{
      if(input.type==='password'||input.hasAttribute('data-strength')||input.hasAttribute('data-confirm')||input.parentElement.querySelector('[data-password]')){
        input.value='';input.type='password';input.setCustomValidity('');
        const b=input.parentElement.querySelector('[data-password]');if(b){b.setAttribute('aria-label','إظهار كلمة المرور');b.querySelector('i').className='bi bi-eye';}
        if(input.hasAttribute('data-strength'))input.dispatchEvent(new Event('input'));
      }
    });
  }
  function show(name,focus=true,animate=true){
    const next=views.find(v=>v.dataset.view===name);
    if(!next||switching)return false;
    if(name!=='login-verify')stopExpiry();
    const old=activeView();if(old!==next){clearSecrets(old);clearErrors(old?.querySelector('form'));}
    const register=['register','verify'].includes(name),targetSide=register?'register':'login';
    // DAR_STANDALONE_AUTH_V1 — animate only between the two original account forms.
    const single=!['login','register'].includes(name);
    const wasSingle=shell.dataset.authMode==='single';
    const moved=!single&&!wasSingle&&(shell.classList.contains('active')!==register);
    shell.dataset.authMode=single?'single':'main';
    shell.dataset.authSide=targetSide;
    clearTimeout(timer);clearTimeout(focusTimer);current=name;
    if(shell.contains(document.activeElement))document.activeElement.blur();
    const reveal=()=>{views.forEach(v=>{v.hidden=v!==next;v.classList.remove('is-entering');});sides.forEach(s=>s.classList.toggle('is-covered',s.dataset.side!==targetSide));shell.dataset.authReady='true';};
    const finish=()=>{switching=false;shell.classList.remove('is-switching');sides.forEach(s=>setInteractive(s,s.dataset.side===targetSide));panels.forEach(p=>setInteractive(p,!single&&p.dataset.panel===targetSide));if(focus&&!dialog.open){const h=next.querySelector('h1');if(h){h.tabIndex=-1;h.focus({preventScroll:true});}}};
    if(moved&&animate&&!reduced.matches){switching=true;shell.classList.add('is-switching');sides.forEach(s=>setInteractive(s,false));panels.forEach(p=>setInteractive(p,false));shell.classList.toggle('active',register);timer=setTimeout(reveal,900);focusTimer=setTimeout(finish,1800);}
    else{shell.classList.toggle('active',register);reveal();finish();}
    return true;
  }
  function resetOtp(form){form.querySelectorAll('.dk-otp input').forEach(i=>i.value='');clearField(form,'code');}
  // Expiry is given by the server. Do not restart it on page refresh.
  function stopExpiry(){
    if(expiryTimer){clearInterval(expiryTimer);expiryTimer=0;}
  }
  function startExpiry(view,seconds){
    stopExpiry();
    const time=view?.querySelector('[data-otp-time]');
    const caption=view?.querySelector('[data-otp-caption]');
    if(!time||!caption)return;
    if(seconds===null||seconds===undefined||seconds===''||!Number.isFinite(Number(seconds))){
      caption.textContent='الوقت المتبقي:';
      time.textContent='--:--';
      return;
    }
    const until=Date.now()+Math.max(0,Number(seconds))*1000;
    function update(){
      const left=Math.max(0,Math.ceil((until-Date.now())/1000));
      const display=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');
      if(time.textContent!==display)time.textContent=display;
      const label=left?'الوقت المتبقي:':'انتهت صلاحية الرمز:';
      if(caption.textContent!==label)caption.textContent=label;
      if(!left)stopExpiry();
      return left;
    }
    if(update())expiryTimer=setInterval(update,250);
  }
  function countdown(button,seconds=45){
    if(!button)return;clearInterval(timers.get(button));const until=Date.now()+Math.max(0,Number(seconds)||0)*1000;
    function update(){const remaining=Math.max(0,Math.ceil((until-Date.now())/1000));button.disabled=remaining>0;button.textContent=remaining?'إعادة الإرسال بعد '+remaining+' ثانية':'إعادة إرسال الرمز';if(!remaining){clearInterval(timers.get(button));timers.delete(button);}}
    timers.set(button,setInterval(update,1000));update();
  }
  shell.querySelectorAll('[data-go]').forEach(b=>b.addEventListener('click',async()=>{if(busy||switching)return;if(pending){const result=await request(shell.dataset.cancelUrl);if(!result)return;pending=null;flowId=null;}show(b.dataset.go);}));
  shell.querySelectorAll('[data-google]').forEach(b=>b.addEventListener('click',()=>{if(!busy&&!switching)location.assign(shell.dataset.googleUrl);}));
  shell.querySelectorAll('[data-preview-skip]').forEach(b=>b.addEventListener('click',async()=>{if(!busy&&!switching&&pending==='google-complete')applyState(await request(shell.dataset.googleFinishUrl,{skip:true}));}));
  shell.querySelectorAll('[data-password]').forEach(b=>b.addEventListener('click',()=>{const input=b.parentElement.querySelector('input');const visible=input.type==='password';input.type=visible?'text':'password';b.setAttribute('aria-label',visible?'إخفاء كلمة المرور':'إظهار كلمة المرور');b.querySelector('i').className=visible?'bi bi-eye-slash':'bi bi-eye';}));
  shell.querySelectorAll('[data-strength]').forEach(input=>input.addEventListener('input',()=>{const value=input.value;const score=value.length?Number(value.length>=8)+Number(value.length>=12)+Number(/[0-9]/.test(value))+Number(/[^\p{L}\p{N}\s]/u.test(value)):0;const bar=input.closest('form').querySelector('.dk-strength');if(!bar)return;bar.querySelector('i').style.width=(value.length?Math.max(12,score*25):0)+'%';bar.querySelector('i').style.background=score>=3?'#57844c':score>=2?'#c78c38':'#b64d37';bar.querySelector('small').textContent=!value?'قوة كلمة المرور':score>=3?'قوية':score>=2?'متوسطة':'ضعيفة';}));
  const digits=v=>v.replace(/[٠-٩]/g,x=>String(x.charCodeAt(0)-1632)).replace(/[۰-۹]/g,x=>String(x.charCodeAt(0)-1776)).replace(/[^0-9]/g,'');
  shell.querySelectorAll('.dk-otp').forEach(group=>{const inputs=[...group.querySelectorAll('input')],form=group.closest('form');inputs.forEach((input,i)=>{input.addEventListener('input',()=>{const d=digits(input.value);if(d.length>1){inputs.forEach((x,j)=>x.value=d[j]||'');inputs[Math.min(d.length,5)].focus();}else{input.value=d.slice(0,1);if(input.value&&i<5)inputs[i+1].focus();}clearField(form,'code');});input.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!input.value&&i>0)inputs[i-1].focus();});input.addEventListener('paste',e=>{e.preventDefault();const value=digits(e.clipboardData.getData('text')||'').slice(0,6);inputs.forEach((x,j)=>x.value=value[j]||'');clearField(form,'code');inputs[Math.min(value.length,5)].focus();});});});
  shell.querySelectorAll('[data-resend]').forEach(button=>button.addEventListener('click',async()=>{
    if(busy||switching)return;const form=button.closest('form'),kind=formKind(form);
    const isLogin=pending==='login-verify'&&kind==='login-otp';
    const isAccount=(pending==='verify'&&kind==='register-otp')||(pending==='reset-verify'&&kind==='reset-otp');
    if(!isLogin&&!isAccount){modal('انتهت الجلسة. ابدأ العملية من جديد.');return;}
    button.disabled=true;const result=await request(isLogin?shell.dataset.resendUrl:shell.dataset.accountResendUrl,{},form);if(result){applyState(result);modal(kind==='reset-otp'?'إذا كان البريد مرتبطًا بحساب مؤهل، فسيُرسل رمز تحقق جديد. تحقق من بريدك.':'تم إرسال رمز تحقق جديد. تحقق من بريدك الإلكتروني.','success');}else if(!timers.has(button))button.disabled=false;
  }));
  shell.querySelectorAll('[data-demo-form]').forEach(form=>{
    form.noValidate=true;
    Object.entries(inputMap[formKind(form)]||{}).forEach(([key,selector])=>{form.querySelector(selector)?.addEventListener('input',()=>clearField(form,key));});
    form.addEventListener('submit',async e=>{
      e.preventDefault();if(switching||busy)return;const kind=formKind(form);
      const get=selector=>form.querySelector(selector)?.value??'';
      let url,data;
      if(kind==='setup'){url=shell.dataset.setupUrl;data={setup_key:get('#dkSetupKey'),name:get('#dkSetupName').trim(),username:get('#dkSetupUsername').trim(),email:get('#dkSetupEmail').trim(),password:get('#dkSetupPass'),password_confirmation:get('#dkSetupConfirm')};}
      else if(kind==='login'){url=shell.dataset.loginUrl;data={identifier:get('#dkLoginEmail').trim(),password:get('#dkLoginPass')};}
      else if(kind==='register'){url=shell.dataset.registerUrl;data={name:get('#dkName').trim(),email:get('#dkRegEmail').trim(),password:get('#dkRegPass'),password_confirmation:get('#dkRegConfirm')};}
      else if(kind==='forgot'){url=shell.dataset.recoveryUrl;data={email:get('#dkForgotEmail').trim()};}
      else if((kind==='login-otp'&&pending==='login-verify')||(kind==='register-otp'&&pending==='verify')||(kind==='reset-otp'&&pending==='reset-verify')){
        url=kind==='login-otp'?shell.dataset.verifyUrl:kind==='register-otp'?shell.dataset.registerVerifyUrl:shell.dataset.recoveryVerifyUrl;data={code:[...form.querySelectorAll('.dk-otp input')].map(i=>i.value).join('')};
      }else if(kind==='google-link'&&pending==='google-link'){url=shell.dataset.googleLinkUrl;data={password:get('#dkLinkPass')};}
      else if((kind==='reset'&&pending==='reset')||(kind==='google-complete'&&pending==='google-complete')||(kind==='force-password'&&pending==='force-password')){
        url=kind==='reset'?shell.dataset.recoveryResetUrl:kind==='google-complete'?shell.dataset.googleFinishUrl:loginArea==='front'?shell.dataset.customerPasswordUrl:shell.dataset.passwordUrl;
        data={password:get('[data-strength]'),password_confirmation:get('[data-confirm]')};
      }else{modal('انتهت صلاحية العملية. عُد لتسجيل الدخول وحاول مجددًا.');return;}
      if(!validate(form,data))return;
      const value=await request(url,data,form);
      if(value){clearSecrets(form);applyState(value);}
    });
  });
  let frame=0;shell.addEventListener('pointermove',e=>{if(reduced.matches||frame)return;const x=e.clientX,y=e.clientY;frame=requestAnimationFrame(()=>{const r=shell.getBoundingClientRect();shell.style.setProperty('--px',`${(x-r.left)/r.width*100}%`);shell.style.setProperty('--py',`${(y-r.top)/r.height*100}%`);frame=0;});},{passive:true});
  shell.addEventListener('pointerleave',()=>{shell.style.setProperty('--px','50%');shell.style.setProperty('--py','40%');});
  window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
  window.addEventListener('pagehide',()=>views.forEach(clearSecrets));
  show(pending||(shell.dataset.loginState==='setup'?'setup':'login'),false,false);
  if(pending)applyState({stage:pending,area:loginArea,flow_id:flowId,masked_email:shell.dataset.maskedEmail,retry_after:Number(shell.dataset.retryAfter)||0,expires_in:shell.querySelector('[data-otp-expiry]')?.dataset.expiresIn});
  if(shell.dataset.authMessage)modal(shell.dataset.authMessage);
});
