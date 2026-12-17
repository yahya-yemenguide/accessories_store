/* DK_ADMIN_STAGE2: live server state, no demo persistence. */
(()=>{
const root=document.getElementById('dkCustomers')||document.getElementById('dap');if(!root)return;
const api=root.dataset.api;
async function request(path,method='GET',data){
 const token=document.querySelector('meta[name="csrf-token"]');const res=await fetch(api+'/'+path,{method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token?.content||'',...(data!==undefined&&!(data instanceof FormData)?{'Content-Type':'application/json'}:{})},...(data!==undefined?{body:data instanceof FormData?data:JSON.stringify(data)}:{})});
 let v={};try{v=await res.json()}catch{}if(!res.ok){const errors=Object.values(v.errors||{}).flat();const error=Error(res.status===401||res.status===419?'انتهت الجلسة؛ حدّث الصفحة ثم سجّل الدخول.':res.status===403?'لا تملك صلاحية هذه العملية.':errors.length?errors.join(' — '):res.status>=500?'تعذر إتمام العملية؛ راجع سجل الخادم.':v.message||'تعذر إتمام العملية.');error.fields=v.errors||{};throw error}
 if(v.csrf_token&&token)token.content=v.csrf_token;return v;
}
// Real server pagination. The original gold rail is reused; no new layout or bulk preload.
function pager(path,ids){
 const get=id=>document.getElementById(id),track=get(ids.track),rail=get(ids.rail),range=get(ids.range),gem=get(ids.gem),count=get(ids.count),prev=get(ids.prev),next=get(ids.next);
 const fmt=n=>Number(n).toLocaleString('ar-YE');
 let page=1,pages=1,total=0,busy=false,seq=0,timer=null,edge='start',load=null;
 function geometry(){const max=Math.max(0,track.scrollWidth-track.clientWidth);return {max,pos:Math.min(max,Math.abs(track.scrollLeft)),cards:[...track.querySelectorAll('.cu-card')]}}
 function sync(){
   const {max,pos,cards}=geometry(),multi=pages>1;
   rail.hidden=!cards.length||(!multi&&max<2);track.setAttribute('aria-busy',String(busy));
   range.min=multi?'1':'0';range.max=multi?String(pages):'1000';range.step='1';
   range.value=multi?String(page):String(max?Math.round(pos/max*1000):0);
   range.disabled=busy||(!multi&&max<2);
   range.setAttribute('aria-label',multi?'التنقل بين صفحات النتائج':'التنقل بين البطاقات');
   let near=0,best=Infinity,right=track.getBoundingClientRect().right;
   cards.forEach((c,i)=>{const d=Math.abs(c.getBoundingClientRect().right-right);if(d<best){best=d;near=i}});
   if(max>2&&pos>=max-2)near=cards.length-1;
   const pct=multi?(page-1)/(pages-1)*100:max?pos/max*100:0;
   gem.style.insetInlineStart=pct+'%';
   count.textContent=cards.length?(multi?fmt(page)+' / '+fmt(pages):fmt(near+1)+' / '+fmt(cards.length)):'';
   count.title=multi?'الصفحة '+fmt(page)+' من '+fmt(pages)+' — '+fmt(total)+' نتيجة':'البطاقات '+fmt(cards.length);
   range.setAttribute('aria-valuetext',multi?count.title:fmt(near+1)+' من '+fmt(cards.length));
   prev.disabled=busy||(page===1&&pos<2);next.disabled=busy||(page===pages&&pos>=max-2);
 }
 async function fetchPage(target=page,filters={},position='start'){
   clearTimeout(timer);const ticket=++seq;busy=true;edge=position;sync();
   const params=new URLSearchParams(Object.entries(filters).filter(([,v])=>v!==''&&v!=null));params.set('page',String(target));
   try{
     let d=await request(path+'?'+params.toString());if(ticket!==seq)return null;
     if(!Array.isArray(d.items))throw Error('تعذر قراءة بيانات الصفحة.');
     if(d.page>d.pages){params.set('page',String(Math.max(1,d.pages)));d=await request(path+'?'+params.toString());if(ticket!==seq)return null}
     page=Number(d.page)||1;pages=Math.max(1,Number(d.pages)||1);total=Number(d.total)||0;return d;
   }catch(e){if(ticket!==seq)return null;page=pages=1;total=0;throw e}
   finally{if(ticket===seq){busy=false;sync()}}
 }
 function rendered(){const direction=edge;edge='start';requestAnimationFrame(()=>{track.scrollLeft=direction==='end'?-(track.scrollWidth-track.clientWidth):0;sync()})}
 function filter(delay=0){clearTimeout(timer);++seq;busy=true;sync();timer=setTimeout(()=>load?.(1),delay)}
 function move(dir){
   if(busy)return;const {max,pos,cards}=geometry();
   if(dir>0&&pos>=max-2&&page<pages){load?.(page+1);return}
   if(dir<0&&pos<2&&page>1){load?.(page-1,'end');return}
   if(cards[0])track.scrollBy({left:-dir*(cards[0].getBoundingClientRect().width+(parseFloat(getComputedStyle(track).gap)||0)),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
 }
 function bind(fn){
   load=fn;prev.onclick=()=>move(-1);next.onclick=()=>move(1);track.addEventListener('scroll',sync,{passive:true});
   range.oninput=()=>{if(pages===1){track.scrollLeft=-(track.scrollWidth-track.clientWidth)*Number(range.value)/1000}else{gem.style.insetInlineStart=((+range.value-1)/(pages-1)*100)+'%';count.textContent=fmt(+range.value)+' / '+fmt(pages)}};
   range.onchange=()=>{if(pages>1&&+range.value!==page&&!busy)load(+range.value)};
   if(window.ResizeObserver)new ResizeObserver(sync).observe(track);
 }
 function cancel(){clearTimeout(timer);++seq;busy=false;page=pages=1;total=0;sync()}
 return {fetch:fetchPage,rendered,filter,bind,sync,cancel,get current(){return page}};
}
const permissionModules={dashboard:'لوحة القيادة',categories:'الأقسام',products:'المنتجات',stock:'المخزون',inventory:'المخزون',orders:'الطلبات',payments:'المدفوعات',returns:'الاستبدال والاسترجاع',customers:'العميلات',employees:'الموظفين',roles:'الأدوار والصلاحيات',audit:'سجل العمليات',settings:'الإعدادات',reports:'التقارير',content:'المحتوى',offers:'العروض',reviews:'التقييمات',chat:'المحادثات',shipping:'الشحن',delivery:'التوصيل',invoices:'الفواتير',system:'النظام',notifications:'الإشعارات',branches:'الفروع',addresses:'العناوين',media:'الصور',refunds:'المبالغ المستردة',advertisements:'الإعلانات',pages:'الصفحات والسياسات',navigation:'التنقل',statuses:'الحالات',financial_settings:'الإعدادات المالية',support:'الدعم',backups:'النسخ الاحتياطي',account:'الحساب',profile:'الملف الشخصي'};
const permissionActions={view:'عرض',manage:'إدارة',create:'إضافة',edit:'تعديل',update:'تعديل',delete:'حذف',status:'تغيير حالة',addresses:'عرض عناوين',orders:'عرض طلبات',export:'تصدير',approve:'اعتماد',cancel:'إلغاء',reply:'الرد على',adjust:'تعديل كميات',track:'تتبع',publish:'نشر',transition:'تغيير حالة',schedule:'جدولة',reject:'رفض',cash:'تحصيل',process:'معالجة',issue:'إصدار',moderate:'مراجعة',restore:'استعادة',proof:'عرض إثبات'};
function permissionLabel(code,name){if(typeof name==='string'&&/[\u0600-\u06ff]/.test(name))return name;if(typeof code==='string'&&/[\u0600-\u06ff]/.test(code))return code;const [module,action]=String(code||'').toLowerCase().split('.');return permissionModules[module]&&permissionActions[action]?permissionActions[action]+' '+permissionModules[module]:'صلاحية أخرى في النظام'}

window.DKAccountsLive={request,pager,permissionLabel};
window.DKRolePreview??={roles:[],groups:[]};
})();
