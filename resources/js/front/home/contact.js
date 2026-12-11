(() => {
  const root = document.getElementById('darContact');
  if (!root || root.dataset.dkcInitialized) return;
  root.dataset.dkcInitialized = 'true';
  const feedback = root.querySelector('#dkcFeedback');
  const notify = (message) => { if (feedback) { feedback.textContent = message; feedback.dataset.status = 'notice'; } };
  const form = root.querySelector('#dkcMessageForm');
  // Local preview using a fictional sender. Never retain the visitor's name, phone, email or actual message.
  if(form){
    const submitLabel=form.querySelector('button[type="submit"] span:not([aria-hidden])');if(submitLabel)submitLabel.textContent='إرسال تجربة محلية';
    notify('معاينة فقط: ينشئ النموذج رسالة اختبار في الأدمن على نفس المتصفح، دون حفظ بياناتكِ أو نص رسالتكِ.');
  }
  form?.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!form.checkValidity()) { form.reportValidity(); return; }
    const key='dk-stage2-contact-preview-v1',subject=form.elements.subject.value||'استفسار عن منتج',allowed=['استفسار عن منتج','استفسار عن طلب','اقتراح أو ملاحظة','موضوع آخر'];
    const safe=allowed.includes(subject)?subject:'استفسار عن منتج';
    const x={id:'MSG-'+(globalThis.crypto?.randomUUID?.()||Date.now().toString(36)).slice(0,8).toUpperCase(),name:'زائرة تجريبية',phone:'000000000',email:'',subject:safe,message:'رسالة اختبار من واجهة تواصل معنا — دون حفظ بيانات الزائرة أو نصها الفعلي.',type:safe==='اقتراح أو ملاحظة'?'suggestion':'contact',status:'new',at:Date.now(),reply:'',note:''};
    try{const old=JSON.parse(localStorage.getItem(key)||'[]');localStorage.setItem(key,JSON.stringify([x,...(Array.isArray(old)?old:[])].slice(0,100)));form.reset();notify('تم إنشاء رسالة اختبار محلية. افتحي الأدمن ← تفاعل العميلات ← المحادثات ← رسائل التواصل من نفس المتصفح. لم تُرسل بياناتكِ.')}catch{notify('تعذر إنشاء رسالة الاختبار المحلية.')}
  });
  root.querySelector('[data-dkc-whatsapp]')?.addEventListener('click', () => notify('رابط واتساب المتجر يحتاج تأكيدًا قبل تفعيله.'));
  root.querySelectorAll('[data-dkc-social]').forEach(button => {
    button.addEventListener('click', () => notify(`رابط ${button.dataset.dkcSocial} سيُضاف بعد تأكيد حساب المتجر.`));
  });
})();
