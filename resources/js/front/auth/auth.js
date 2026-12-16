/* Dar unified sign-in. The other auth designs remain inactive until their backend phase. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const shell = document.getElementById('dkAuth');
  if (!shell) return;
  const status = document.getElementById('dkAuthStatus');
  const views = [...shell.querySelectorAll('[data-view]')];
  const sides = [...shell.querySelectorAll('[data-side]')];
  const panels = [...shell.querySelectorAll('[data-panel]')];
  const token = document.querySelector('meta[name="csrf-token"]')?.content;
  let pending = ['login-verify','force-password','verify','reset-verify','reset','google-complete','google-link'].includes(shell.dataset.loginState) ? shell.dataset.loginState : null;
  let loginArea = shell.dataset.loginArea || 'admin';
  let busy = false;
  const message = 'هذه الخدمة ستُفعّل في القسم التالي من البرمجة.';
  async function request(url, data={}) {
    if (busy) return null;
    busy = true; shell.setAttribute('aria-busy','true');
    const buttons = [...shell.querySelectorAll('button[type="submit"]')];
    buttons.forEach(b=>b.disabled=true);
    try {
      announce('جارٍ التحقق…');
      const res=await fetch(url,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(data)});
      if(res.status===419){throw new Error('انتهت جلسة الحماية. حدّث الصفحة ثم أعد المحاولة.');}
      let value;try{value=await res.json();}catch{throw new Error('تعذر إكمال الطلب. أعد المحاولة.');}
      if(res.status>=500)throw new Error('حدث خطأ في النظام. أعد المحاولة.');
      if(!res.ok && !value.stage){
        if(value.retry_after)countdown(views.find(v=>v.dataset.view===current)?.querySelector('[data-resend]'),value.retry_after);
        const first=Object.values(value.errors||{}).flat()[0];
        throw new Error(first||value.message||'تعذر إكمال الطلب.');
      }
      return value;
    } catch(e){announce(e instanceof TypeError?'تعذر الاتصال. تحقق من الإنترنت ثم أعد المحاولة.':e.message);return null;}
    finally{busy=false;shell.removeAttribute('aria-busy');buttons.forEach(b=>b.disabled=false);}
  }
  function applyState(value){
    if(!value)return;
    if(value.stage==='done'&&value.redirect){views.forEach(clearSecrets);location.assign(value.redirect);return;}
    if(value.stage==='login-verify'){
      pending=value.stage; const mask=shell.querySelector('[data-login-mask]');if(mask)mask.textContent=value.masked_email||'';
      const form=shell.querySelector('[data-demo-form="login-otp"]');resetOtp(form);show(value.stage);countdown(form.querySelector('[data-resend]'),value.retry_after||0);return;
    }
    if(['verify','reset-verify'].includes(value.stage)){
      pending=value.stage;const view=views.find(v=>v.dataset.view===value.stage);
      const mask=view.querySelector('[data-account-mask]');if(mask)mask.textContent=value.masked_email||'';
      const form=view.querySelector('form');resetOtp(form);show(value.stage);countdown(form.querySelector('[data-resend]'),value.retry_after||0);return;
    }
    if(['reset','google-complete','google-link'].includes(value.stage)){pending=value.stage;show(value.stage);return;}
    if(value.stage==='force-password'){pending=value.stage;loginArea=value.area||loginArea;show(value.stage);return;}
    if(['suspended','expired','login'].includes(value.stage)){pending=null;show(value.stage);if(value.message)announce(value.message);}
  }
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let current = 'login', switching = false, timer = 0, focusTimer = 0;
  const timers = new Map();
  const announce = text => { status.textContent = text; status.hidden = !text; };
  const setInteractive = (el, yes) => { el.inert = !yes; el.setAttribute('aria-hidden', String(!yes)); };
  function clearSecrets(view) {
    if (!view) return;
    view.querySelectorAll('input[type="password"], input[data-strength], input[data-confirm], .dk-field input').forEach(input=>{
      if (input.type==='password'||input.hasAttribute('data-strength')||input.hasAttribute('data-confirm')||input.parentElement.querySelector('[data-password]')) {
        input.value=''; input.type='password'; input.setCustomValidity('');
        const b=input.parentElement.querySelector('[data-password]');if(b){b.setAttribute('aria-label','إظهار كلمة المرور');b.querySelector('i').className='bi bi-eye';}
        if(input.hasAttribute('data-strength'))input.dispatchEvent(new Event('input'));
      }
    });
  }
  function show(name, focus = true) {
    const next = views.find(v => v.dataset.view === name);
    if (!next || switching) return false;
    const previousView=views.find(v=>v.dataset.view===current);
    if(previousView!==next)clearSecrets(previousView);
    const register = ['register','verify'].includes(name);
    const targetSide = register ? 'register' : 'login';
    const moved = shell.classList.contains('active') !== register;
    clearTimeout(timer); clearTimeout(focusTimer);
    current = name;
    const previous = document.activeElement;
    if (previous && shell.contains(previous)) previous.blur();
    const reveal = () => {
      next.closest('.dk-auth-content').appendChild(status);
      views.forEach(v => { v.hidden = v !== next; v.classList.remove('is-entering'); });
      sides.forEach(s => s.classList.toggle('is-covered',s.dataset.side !== targetSide));
    };
    const finish = () => {
      switching = false; shell.classList.remove('is-switching');
      sides.forEach(s => setInteractive(s,s.dataset.side===targetSide));
      panels.forEach(p => setInteractive(p,p.dataset.panel===targetSide));
      if (focus) { const h=next.querySelector('h1'); if(h){h.tabIndex=-1;h.focus({preventScroll:true});} }
    };
    if (moved && !reduced.matches) {
      switching = true; shell.classList.add('is-switching');
      sides.forEach(s => setInteractive(s,false)); panels.forEach(p => setInteractive(p,false));
      shell.classList.toggle('active',register);
      timer = setTimeout(reveal, 900); focusTimer = setTimeout(finish, 1800);
    } else { shell.classList.toggle('active',register); reveal(); finish(); }
    announce('');return true;
  }
  function resetOtp(form){form.querySelectorAll('.dk-otp input').forEach(i=>i.value='');form.querySelector('.dk-otp-error').hidden=true;}
  function countdown(button,seconds=45){if(!button)return;clearInterval(timers.get(button));const until=Date.now()+Math.max(0,seconds)*1000;function update(){const remaining=Math.max(0,Math.ceil((until-Date.now())/1000));button.disabled=remaining>0;button.textContent=remaining?'إعادة الإرسال بعد '+remaining+' ثانية':'إعادة إرسال الرمز';if(!remaining){clearInterval(timers.get(button));timers.delete(button);}}timers.set(button,setInterval(update,1000));update();}
  shell.querySelectorAll('[data-go]').forEach(b=>b.addEventListener('click',async()=>{if(busy||switching)return;if(pending){const result=await request(shell.dataset.cancelUrl);if(!result)return;pending=null;}show(b.dataset.go);}));
  shell.querySelectorAll('[data-google]').forEach(b=>b.addEventListener('click',()=>{if(!busy&&!switching)location.assign(shell.dataset.googleUrl);}));
  shell.querySelectorAll('[data-preview-skip]').forEach(b=>b.addEventListener('click',async()=>{if(busy||switching)return;if(pending==='google-complete')applyState(await request(shell.dataset.googleFinishUrl,{skip:true}));}));
  shell.querySelectorAll('[data-password]').forEach(b=>b.addEventListener('click',()=>{const input=b.parentElement.querySelector('input');const visible=input.type==='password';input.type=visible?'text':'password';b.setAttribute('aria-label',visible?'إخفاء كلمة المرور':'إظهار كلمة المرور');b.querySelector('i').className=visible?'bi bi-eye-slash':'bi bi-eye';}));
  shell.querySelectorAll('[data-strength]').forEach(input=>input.addEventListener('input',()=>{const value=input.value;const score=value.length?Number(value.length>=8)+Number(value.length>=12)+Number(/[0-9]/.test(value))+Number(/[^\p{L}\p{N}\s]/u.test(value)):0;const bar=input.closest('form').querySelector('.dk-strength');if(!bar)return;bar.querySelector('i').style.width=(value.length?Math.max(12,score*25):0)+'%';bar.querySelector('i').style.background=score>=3?'#57844c':score>=2?'#c78c38':'#b64d37';bar.querySelector('small').textContent=!value?'قوة كلمة المرور':score>=3?'قوية':score>=2?'متوسطة':'ضعيفة';}));
  const digits=v=>v.replace(/[٠-٩]/g,x=>String(x.charCodeAt(0)-1632)).replace(/[۰-۹]/g,x=>String(x.charCodeAt(0)-1776)).replace(/[^0-9]/g,'');
  shell.querySelectorAll('.dk-otp').forEach(group=>{const inputs=[...group.querySelectorAll('input')];inputs.forEach((input,i)=>{input.addEventListener('input',()=>{input.value=digits(input.value).slice(0,1);group.parentElement.querySelector('.dk-otp-error').hidden=true;if(input.value&&i<5)inputs[i+1].focus();});input.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!input.value&&i>0)inputs[i-1].focus();});input.addEventListener('paste',e=>{e.preventDefault();const value=digits(e.clipboardData.getData('text')||'').slice(0,6);inputs.forEach((x,j)=>x.value=value[j]||'');inputs[Math.min(value.length,5)].focus();});});});
  shell.querySelectorAll('[data-resend]').forEach(button=>button.addEventListener('click',async()=>{
    if(busy||switching)return;
    const kind=button.closest('form').dataset.demoForm;
    const isLogin=pending==='login-verify'&&kind==='login-otp';
    const isAccount=(pending==='verify'&&kind==='register-otp')||(pending==='reset-verify'&&kind==='reset-otp');
    if(!isLogin&&!isAccount){announce('انتهت الجلسة. ابدأ العملية من جديد.');return;}
    button.disabled=true;const result=await request(isLogin?shell.dataset.resendUrl:shell.dataset.accountResendUrl);if(result)applyState(result);else if(!timers.has(button))button.disabled=false;
  }));
  shell.querySelectorAll('[data-demo-form]').forEach(form=>form.addEventListener('submit',async e=>{
    e.preventDefault();if(switching||busy)return;
    const kind=form.dataset.demoForm;
    if(kind==='login'){
      const value=await request(shell.dataset.loginUrl,{identifier:form.querySelector('#dkLoginEmail').value.trim(),password:form.querySelector('#dkLoginPass').value});
      if(value)clearSecrets(form);applyState(value);return;
    }
    if(kind==='login-otp'&&pending==='login-verify'){
      const code=[...form.querySelectorAll('.dk-otp input')].map(i=>i.value).join('');
      if(code.length!==6){announce('أدخل رمز التحقق كاملًا.');return;}
      const value=await request(shell.dataset.verifyUrl,{code});resetOtp(form);applyState(value);return;
    }
    if(kind==='register'){
      const data={name:form.querySelector('#dkName').value.trim(),email:form.querySelector('#dkRegEmail').value.trim(),password:form.querySelector('#dkRegPass').value,password_confirmation:form.querySelector('#dkRegConfirm').value};
      if(data.password!==data.password_confirmation){announce('كلمتا المرور غير متطابقتين.');return;}
      const value=await request(shell.dataset.registerUrl,data);if(value){clearSecrets(form);applyState(value);}return;
    }
    if(kind==='forgot'){applyState(await request(shell.dataset.recoveryUrl,{email:form.querySelector('#dkForgotEmail').value.trim()}));return;}
    if((kind==='register-otp'&&pending==='verify')||(kind==='reset-otp'&&pending==='reset-verify')){
      const code=[...form.querySelectorAll('.dk-otp input')].map(i=>i.value).join('');
      if(code.length!==6){announce('أدخل رمز التحقق كاملًا.');return;}
      const value=await request(kind==='register-otp'?shell.dataset.registerVerifyUrl:shell.dataset.recoveryVerifyUrl,{code});resetOtp(form);applyState(value);return;
    }
    if(kind==='google-link'&&pending==='google-link'){
      const value=await request(shell.dataset.googleLinkUrl,{password:form.querySelector('#dkLinkPass').value});if(value)clearSecrets(form);applyState(value);return;
    }
    if((kind==='reset'&&pending==='reset')||(kind==='google-complete'&&pending==='google-complete')){
      const password=form.querySelector('[data-strength]').value,password_confirmation=form.querySelector('[data-confirm]').value;
      if(password!==password_confirmation){announce('كلمتا المرور غير متطابقتين.');return;}
      const value=await request(kind==='reset'?shell.dataset.recoveryResetUrl:shell.dataset.googleFinishUrl,{password,password_confirmation});if(value)clearSecrets(form);applyState(value);return;
    }
    if(kind==='force-password'&&pending==='force-password'){
      const password=form.querySelector('[data-strength]').value,password_confirmation=form.querySelector('[data-confirm]').value;
      if(password!==password_confirmation){announce('كلمتا المرور غير متطابقتين.');return;}
      const value=await request(loginArea==='front'?shell.dataset.customerPasswordUrl:shell.dataset.passwordUrl,{password,password_confirmation});if(value)clearSecrets(form);applyState(value);return;
    }
    clearSecrets(form);announce(message);
  }));
  let frame=0; shell.addEventListener('pointermove',e=>{if(reduced.matches||frame)return;const x=e.clientX,y=e.clientY;frame=requestAnimationFrame(()=>{const r=shell.getBoundingClientRect();shell.style.setProperty('--px',`${(x-r.left)/r.width*100}%`);shell.style.setProperty('--py',`${(y-r.top)/r.height*100}%`);frame=0;});},{passive:true});
  shell.addEventListener('pointerleave',()=>{shell.style.setProperty('--px','50%');shell.style.setProperty('--py','40%');});
  window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
  window.addEventListener('pagehide',()=>views.forEach(clearSecrets));
  show('login',false);
  if(pending)applyState({stage:pending,masked_email:shell.dataset.maskedEmail,retry_after:Number(shell.dataset.retryAfter)||0});
  if(shell.dataset.authMessage)announce(shell.dataset.authMessage);
});
