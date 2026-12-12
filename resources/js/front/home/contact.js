(() => {
  const root = document.getElementById('darContact');
  if (!root || root.dataset.dkcInitialized) return;
  root.dataset.dkcInitialized = 'true';
  const feedback = root.querySelector('#dkcFeedback');
  const notify = (message) => { if (feedback) { feedback.textContent = message; feedback.dataset.status = 'notice'; } };
  const form = root.querySelector('#dkcMessageForm');
  const draft=window.DKDraft?.bindForm(form,'contact',['name','phone','email','subject','message']);
  const hours=root.querySelector('.dkc__hours-text'),days=root.querySelector('.dkc__contact-card--hours .dkc__card-note');
  const originalHours=hours?.textContent||'',originalDays=days?.textContent||'';
  const keyHours='dk-stage2-fulfillment-preview-v1',dayNames=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
  function paintHours(){if(!hours||!days)return;let s;try{s=JSON.parse(localStorage.getItem(keyHours)||'null')}catch{};const ok=v=>typeof v==='string'&&/^([01]\d|2[0-3]):[0-5]\d$/.test(v);if(!s||!ok(s.open)||!ok(s.close)||s.open>=s.close||!Array.isArray(s.days)){hours.textContent=originalHours;days.textContent=originalDays;return}const enabled=[6,0,1,2,3,4,5].filter(d=>s.days.includes(d));hours.textContent='من '+s.open+' إلى '+s.close+' (بتوقيت اليمن)';days.textContent=enabled.length===7?'يوميًا':enabled.map(d=>dayNames[d]).join('، ')||'المواعيد بانتظار التأكيد';}
  paintHours();window.addEventListener('pageshow',paintHours);window.addEventListener('storage',e=>{if(e.key===keyHours||e.key===null)paintHours()});
  // Local preview uses fictional sender data; unsent form draft remains only in the current tab.
  if(form){
    const submitLabel=form.querySelector('button[type="submit"] span:not([aria-hidden])');if(submitLabel)submitLabel.textContent='إرسال تجربة محلية';
    notify('معاينة فقط: ينشئ النموذج رسالة اختبار في الأدمن على نفس المتصفح، دون إرسال بياناتكِ أو نص رسالتكِ؛ تحفظ المسودة مؤقتًا في هذه الجلسة فقط.');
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
