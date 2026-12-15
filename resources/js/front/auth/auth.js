/* Royal authentication design. No actual credentials, network requests or authorization. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const shell = document.getElementById('dkAuth');
  if (!shell) return;
  const status = document.getElementById('dkAuthStatus');
  const views = [...shell.querySelectorAll('[data-view]')];
  const sides = [...shell.querySelectorAll('[data-side]')];
  const panels = [...shell.querySelectorAll('[data-panel]')];
  const local = shell.dataset.localPreview === '1';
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
  function countdown(button){if(!button)return;clearInterval(timers.get(button));const until=Date.now()+30000;button.disabled=true;function update(){const remaining=Math.max(0,Math.ceil((until-Date.now())/1000));button.textContent=remaining?'إعادة الإرسال بعد '+remaining+' ثانية':'إعادة إرسال الرمز (تجريبي)';if(!remaining){clearInterval(timers.get(button));timers.delete(button);button.disabled=false;}}timers.set(button,setInterval(update,1000));update();}
  function startOtp(kind){const form=shell.querySelector('[data-demo-form="'+kind+'-otp"]');if(!form)return;resetOtp(form);if(show(kind==='register'?'verify':kind==='login'?'login-verify':'reset-verify'))countdown(form.querySelector('[data-resend]'));}
  function success(message){if(show('success'))document.getElementById('dkSuccessText').textContent=message+' — معاينة فقط، لم يُعدّل أي حساب.';}
  shell.querySelectorAll('[data-go]').forEach(b => b.addEventListener('click',()=>show(b.dataset.go)));
  shell.querySelectorAll('[data-google]').forEach(b=>b.addEventListener('click',()=>{if(local)show('google-complete');else announce('تسجيل Google غير متاح قبل الربط البرمجي.');}));
  shell.querySelectorAll('[data-preview-skip]').forEach(b=>b.addEventListener('click',()=>{if(local)success('اكتملت معاينة المتابعة باستخدام Google');}));
  shell.querySelectorAll('[data-password]').forEach(b=>b.addEventListener('click',()=>{const input=b.parentElement.querySelector('input');const visible=input.type==='password';input.type=visible?'text':'password';b.setAttribute('aria-label',visible?'إخفاء كلمة المرور':'إظهار كلمة المرور');b.querySelector('i').className=visible?'bi bi-eye-slash':'bi bi-eye';}));
  shell.querySelectorAll('[data-strength]').forEach(input=>input.addEventListener('input',()=>{const value=input.value;const score=value.length?Number(value.length>=8)+Number(value.length>=12)+Number(/[0-9]/.test(value))+Number(/[^\p{L}\p{N}\s]/u.test(value)):0;const bar=input.closest('form').querySelector('.dk-strength');if(!bar)return;bar.querySelector('i').style.width=(value.length?Math.max(12,score*25):0)+'%';bar.querySelector('i').style.background=score>=3?'#57844c':score>=2?'#c78c38':'#b64d37';bar.querySelector('small').textContent=!value?'قوة كلمة المرور':score>=3?'قوية':score>=2?'متوسطة':'ضعيفة';}));
  const digits=v=>v.replace(/[٠-٩]/g,x=>String(x.charCodeAt(0)-1632)).replace(/[۰-۹]/g,x=>String(x.charCodeAt(0)-1776)).replace(/[^0-9]/g,'');
  shell.querySelectorAll('.dk-otp').forEach(group=>{const inputs=[...group.querySelectorAll('input')];inputs.forEach((input,i)=>{input.addEventListener('input',()=>{input.value=digits(input.value).slice(0,1);group.parentElement.querySelector('.dk-otp-error').hidden=true;if(input.value&&i<5)inputs[i+1].focus();});input.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!input.value&&i>0)inputs[i-1].focus();});input.addEventListener('paste',e=>{e.preventDefault();const value=digits(e.clipboardData.getData('text')||'').slice(0,6);inputs.forEach((x,j)=>x.value=value[j]||'');inputs[Math.min(value.length,5)].focus();});});});
  shell.querySelectorAll('[data-resend]').forEach(button=>button.addEventListener('click',()=>{if(!local){announce('إعادة الإرسال غير متاحة قبل الربط البرمجي.');return;}resetOtp(button.closest('form'));countdown(button);announce('معاينة إعادة الإرسال فقط؛ استخدم الرمز التجريبي 123456.');}));
  shell.querySelectorAll('[data-demo-form]').forEach(form=>form.addEventListener('submit',e=>{
    e.preventDefault();if(switching)return;
    if(!local){clearSecrets(form);announce('الخدمة غير متاحة قبل اكتمال الربط البرمجي.');return;}
    const p=form.querySelector('[data-strength]'),confirm=form.querySelector('[data-confirm]');
    if(p&&confirm&&p.value!==confirm.value){announce('كلمتا المرور غير متطابقتين.');confirm.focus();return;}
    switch(form.dataset.demoForm){
      case 'login':clearSecrets(form);announce('واجهة الدخول جاهزة للربط؛ لم يتم تسجيل دخول حقيقي.');break;
      case 'register':startOtp('register');break;
      case 'forgot':startOtp('reset');break;
      case 'register-otp':case 'reset-otp':case 'login-otp':{
        const code=[...form.querySelectorAll('.dk-otp input')].map(i=>i.value).join('');
        if(code!=='123456'){form.querySelector('.dk-otp-error').hidden=false;return;}
        resetOtp(form);
        if(form.dataset.demoForm==='register-otp')success('اكتملت معاينة التحقق من البريد');
        else if(form.dataset.demoForm==='reset-otp')show('reset');else success('اكتملت معاينة التحقق الأمني');break;
      }
      case 'reset':case 'force-password':case 'invite':case 'google-complete':case 'google-link':success('اكتملت معاينة الخطوة');break;
    }
  }));
  let frame=0; shell.addEventListener('pointermove',e=>{if(reduced.matches||frame)return;const x=e.clientX,y=e.clientY;frame=requestAnimationFrame(()=>{const r=shell.getBoundingClientRect();shell.style.setProperty('--px',`${(x-r.left)/r.width*100}%`);shell.style.setProperty('--py',`${(y-r.top)/r.height*100}%`);frame=0;});},{passive:true});
  shell.addEventListener('pointerleave',()=>{shell.style.setProperty('--px','50%');shell.style.setProperty('--py','40%');});
  window.addEventListener('pagehide',()=>views.forEach(clearSecrets));
  show('login',false);
  // Local-only URL previews; the normal login has no extra design controls.
  if(local){
    const preview=new URLSearchParams(location.search).get('preview');
    if(preview==='login-verify')startOtp('login');
    else if(preview==='verify')startOtp('register');
    else if(preview==='reset-verify')startOtp('reset');
    else if(['force-password','invite','google-complete','google-link','suspended','expired','forbidden','otp-expired','reset','register','forgot'].includes(preview))show(preview,false);
  }
});
