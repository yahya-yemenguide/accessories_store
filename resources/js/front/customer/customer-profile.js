(async()=>{'use strict';
const root=document.getElementById('dkProfile');if(!root)return;
const $=s=>root.querySelector(s),personal=$('#dkpPersonal'),form=$('#dkpAddress'),dialog=$('#dkpDialog'),status=$('#dkpStatus');
const E=(tag,txt)=>{const e=document.createElement(tag);if(txt!==undefined)e.textContent=txt;return e};
let p={},photo='',addresses=[],regions=[],areas=[],editing=null,busy=false;
root.inert=true;status.textContent='جارٍ تحميل الحساب...';
try{const state=await window.DarLive.get('customer/profile/state');if(!root.isConnected)return;p=state.profile;photo=p.photo||'';addresses=p.addresses||[];regions=state.regions||[];areas=state.areas||[];}
catch(e){status.textContent=e.message||'تعذر تحميل الحساب.';root.querySelectorAll('input,button,select,textarea').forEach(el=>el.disabled=true);root.inert=false;return}
status.textContent='';root.inert=false;
const mobileLengths=Object.fromEntries('AC:5 AD:6,9 AE:9 AF:9 AG:10 AI:10 AL:9 AM:8 AO:9 AR:10,11 AS:10 AT:7-13 AU:9 AW:7 AX:6-10 AZ:9 BA:8,9 BB:10 BD:10 BE:9 BF:8 BG:8,9 BH:8 BI:8 BJ:10 BL:9 BM:10 BN:7 BO:8 BQ:7 BR:10,11 BS:10 BT:8 BW:8 BY:9 BZ:7 CA:10 CC:9 CD:7,9 CF:8 CG:9 CH:9 CI:10 CK:5 CL:9 CM:9 CN:11 CO:10 CR:8 CU:8 CV:7 CW:7,8 CX:9 CY:8 CZ:9 DE:10,11 DJ:8 DK:8 DM:10 DO:10 DZ:9 EC:9 EE:7,8 EG:10 EH:9 ER:7 ES:9 ET:9 FI:6-10 FJ:7 FK:5 FM:7 FO:6 FR:9 GA:7,8 GB:10 GD:10 GE:9 GF:9 GG:10 GH:9 GI:8 GL:6 GM:7,9 GN:9 GP:9 GQ:9 GR:10 GT:8 GU:10 GW:9 GY:7 HK:8 HN:8 HR:8,9 HT:8 HU:9 ID:9-12 IE:9 IL:9 IM:10 IN:10 IO:7 IQ:10 IR:10 IS:7,9 IT:9,10 JE:10 JM:10 JO:9 JP:10 KE:9 KG:9 KH:8,9 KI:8 KM:7 KN:10 KP:10 KR:9,10 KW:8 KY:10 KZ:10 LA:9,10 LB:7,8 LC:10 LI:7,9 LK:9 LR:7,9 LS:8 LT:8 LU:9 LV:8 LY:9 MA:9 MC:8,9 MD:8 ME:8 MF:9 MG:9 MH:7 MK:8 ML:8 MM:7-10 MN:8 MO:8 MP:10 MQ:9 MR:8 MS:10 MT:8 MU:8 MV:7 MW:9 MX:10 MY:9,10 MZ:9 NA:9 NC:6 NE:8 NF:6 NG:10 NI:8 NL:9,11 NO:8 NP:10 NR:7 NU:4,7 NZ:8-10 OM:8 PA:7,8 PE:9 PF:8 PG:8 PH:10 PK:10 PL:9 PM:6,9 PR:10 PS:9 PT:9 PW:7 PY:9 QA:8 RE:9 RO:9 RS:8-10 RU:10 RW:9 SA:9 SB:5,7 SC:7 SD:9 SE:9 SG:8 SH:5 SI:8 SJ:8 SK:9 SL:8 SM:8 SN:9 SO:7-9 SR:7 SS:9 ST:7 SV:8 SX:10 SY:9 SZ:8 TC:10 TD:8 TG:8 TH:9 TJ:9 TK:4-7 TL:8 TM:8 TN:8 TO:7 TR:10 TT:10 TV:6,7 TW:9 TZ:9 UA:9 UG:9 US:10 UY:8 UZ:9 VA:9,10 VC:10 VE:10 VG:10 VI:10 VN:9 VU:7 WF:6 WS:7,10 XK:8 YE:9 YT:9 ZA:5-9 ZM:9 ZW:9'.split(' ').map(entry=>{const [iso,raw]=entry.split(':');return [iso.toLowerCase(),raw.split(',').flatMap(n=>{const [a,b]=n.split('-').map(Number);return b?Array.from({length:b-a+1},(_,i)=>a+i):[a]})]}));
// Offline exact mobile patterns for commonly selected countries; no guess-based acceptance elsewhere.
const offlinePatterns={ye:/^7[0-378]\d{7}$/,cn:/^(?:1(?:610\d|740[0-5])\d{6}|1(?:[38]\d|4[57]|[59][0-35-9]|6[25-7]|7[0-35-8])\d{8})$/,sa:/^(?:579[0-8]\d{5}|5(?:[013-689]\d|7[0-8])\d{6})$/,ae:/^5[02-68]\d{7}$/,eg:/^1[0-25]\d{8}$/,qa:/^[35-7]\d{7}$/,iq:/^7[3-9]\d{8}$/,ru:/^9\d{9}$/,dj:/^77\d{6}$/,sd:/^(?:1[0-2]|9[0-3569])\d{7}$/,pk:/^3(?:[0-2479]\d|3[0-79]|55|64)\d{7}$/};
const utils=()=>window.intlTelInputUtils||window.intlTelInput?.utils;
function normalize(v){return v.replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-1632)).replace(/[۰-۹]/g,c=>String(c.charCodeAt(0)-1776));}
const phoneFields=['phone','phoneAlt'].map(name=>{
 const input=personal.elements[name],error=document.getElementById(input.id+'Error'),wrap=input.closest('.co-phone-wrap');
 const state={input,iti:null};let touched=false,changing=false;
 const country=()=>state.iti?.getSelectedCountryData()||{iso2:'ye',dialCode:'967'};
 const lengths=()=>mobileLengths[country().iso2]||[];
 const limit=()=>lengths().length?Math.max(...lengths()):15-country().dialCode.length;
 const full=()=>input.value?'+'+country().dialCode+input.value:'';
 function sanitize(){if(changing)return;changing=true;try{let raw=normalize(input.value);if(raw.trim().startsWith('+')&&state.iti){state.iti.setNumber('+'+raw.replace(/\D/g,''));raw=normalize(input.value);}input.maxLength=limit();input.value=raw.replace(/\D/g,'').slice(0,limit());}finally{changing=false;}}
 function validate(force=false){const value=input.value.trim(),iso=country().iso2,allowed=lengths();let msg='';if(!value){if(input.required)msg='أدخلي رقم الهاتف';}else if(allowed.length&&!allowed.includes(value.length)){msg='عدد الأرقام المطلوب: '+allowed.join(' أو ');}else{let valid=null;const u=utils();if(u){try{valid=u.isValidNumber(full(),iso);const type=u.getNumberType(full(),iso);const t=u.numberType;if(t)valid=valid&&(type===t.MOBILE||type===t.FIXED_LINE_OR_MOBILE);}catch{valid=null;}}if(valid===null&&offlinePatterns[iso])valid=offlinePatterns[iso].test(value);if(valid===null)msg='قواعد التحقق لهذه الدولة غير متاحة الآن. أعيدي المحاولة.';else if(!valid)msg='رقم الجوال غير صحيح للدولة المختارة';}input.setCustomValidity(msg);const show=(touched||force)&&!!msg;error.textContent=show?msg:'';wrap.classList.toggle('co-phone-invalid',show);wrap.classList.toggle('co-phone-valid',!!value&&!msg);input.setAttribute('aria-invalid',String(show));return !msg;}
 state.validate=()=>validate(true);state.full=full;state.refresh=()=>validate();state.country=()=>country().iso2;state.setCountry=iso=>{if(state.iti&&typeof iso==='string'&&/^[a-z]{2}$/.test(iso))try{state.iti.setCountry(iso)}catch{}};state.set=v=>{changing=true;try{if(state.iti)state.iti.setNumber(v||'');else input.value=(v||'').replace(/^\+967/,'');}finally{changing=false;}update();};
 if(window.intlTelInput){try{state.iti=window.intlTelInput(input,{initialCountry:'ye',preferredCountries:['ye','cn','sa','ae','eg','qa'],separateDialCode:true,formatOnDisplay:false,autoPlaceholder:'off',nationalMode:true,useFullscreenPopup:false,dropdownContainer:document.body,fixDropdownWidth:false});}catch{}}
 if(!state.iti){const prefix=document.createElement('span');prefix.className='co-phone-fallback';prefix.textContent='🇾🇪 +967';wrap.prepend(prefix);input.style.paddingLeft='88px';}
 function fitPrefix(){const prefix=wrap.querySelector('.iti__selected-country,.iti__selected-flag,.co-phone-fallback');if(!prefix)return;const width=prefix.getBoundingClientRect().width;if(width>0)wrap.style.setProperty('--co-phone-prefix-space',Math.ceil(width+12)+'px');}
 const prefix=wrap.querySelector('.iti__selected-country,.iti__selected-flag,.co-phone-fallback');if(prefix&&window.ResizeObserver){const observer=new ResizeObserver(fitPrefix);observer.observe(prefix);}window.addEventListener('resize',fitPrefix);window.addEventListener('load',fitPrefix);input.addEventListener('focus',fitPrefix);requestAnimationFrame(fitPrefix);
 function update(){sanitize();fitPrefix();requestAnimationFrame(fitPrefix);input.placeholder=country().iso2==='ye'?'771234567':country().iso2==='cn'?'13812345678':'';validate();}
 input.addEventListener('beforeinput',e=>{if(e.inputType.startsWith('insert')&&e.data&&/\D/.test(normalize(e.data))&&e.inputType!=='insertFromPaste')e.preventDefault();});
 input.addEventListener('paste',e=>{const text=e.clipboardData?.getData('text');if(text==null)return;e.preventDefault();const raw=normalize(text);if(raw.trim().startsWith('+')&&state.iti){changing=true;try{state.iti.setNumber('+'+raw.replace(/\D/g,''));}finally{changing=false;}}else{const a=input.selectionStart??input.value.length,b=input.selectionEnd??a;input.value=input.value.slice(0,a)+raw.replace(/\D/g,'')+input.value.slice(b);}touched=true;update();});input.addEventListener('input',()=>{touched=true;update()});input.addEventListener('countrychange',()=>{if(!changing){touched=!!input.value;update()}});input.addEventListener('blur',()=>{touched=!!input.value||input.required;validate()});input.addEventListener('invalid',()=>{touched=true;validate(true)});update();return state;
});
// Load utilities explicitly and retry using a different CDN. Validation never relies on a stale ready flag.
(async()=>{if(!utils()){for(const url of ['https://cdn.jsdelivr.net/npm/intl-tel-input@23.0.4/build/js/utils.js','https://unpkg.com/intl-tel-input@23.0.4/build/js/utils.js']){if(utils())break;await new Promise(resolve=>{const script=document.createElement('script');let timer=setTimeout(resolve,8000);script.src=url;script.onload=script.onerror=()=>{clearTimeout(timer);resolve()};document.head.append(script);});}}phoneFields.forEach(p=>p.refresh());})();
const phones=new Map(phoneFields.map(x=>[x.input,x]));
const lockedPhones=new Map();
function setPhone(f,k,v){const input=f.elements[k],state=phones.get(input);if(v&&!state.iti&&v.startsWith('+')&&!v.startsWith('+967')){lockedPhones.set(k,v);input.readOnly=true;input.removeAttribute('maxlength');input.value=v;state.validate=()=>true;state.refresh=()=>{};input.setCustomValidity('');input.title='يتطلب تعديل رقم دولي تحميل قائمة الدول.';return}state.set(v||'')}
function getPhone(f,k){return lockedPhones.get(k)??phones.get(f.elements[k]).full()}
function validate(f){phoneFields.forEach(x=>x.validate());return f.reportValidity()}
function paint(){const avatar=$('.dkp-avatar');avatar.replaceChildren();
 if(photo){const img=E('img');img.src=photo;img.alt='';avatar.append(img)}
 else if(p.name){avatar.textContent=Array.from(p.name.trim())[0]?.toLocaleUpperCase()||''}
 else{const i=E('i');i.className='bi bi-person';avatar.append(i)}
 $('#dkpDisplay').textContent=p.name||'حسابي';$('#dkpEmail').textContent=p.email||'';$('#dkpRemove').hidden=!photo;}
function acceptProfile(data){p=data.profile;photo=p.photo||'';addresses=p.addresses||[];paint();render()}
for(const k of ['name','email'])personal.elements[k].value=p[k]||'';
setPhone(personal,'phone',p.phone);setPhone(personal,'phoneAlt',p.phoneAlt);paint();
async function run(box,fn){if(busy)return false;busy=true;root.setAttribute('aria-busy','true');box.textContent='جارٍ الحفظ...';
 try{await fn();return true}catch(e){box.textContent=e.message||'تعذر تنفيذ العملية.';return false}
 finally{busy=false;root.removeAttribute('aria-busy')}}
personal.addEventListener('submit',e=>{e.preventDefault();if(busy||!validate(personal))return;
 const name=personal.elements.name.value.trim();if(!name){personal.elements.name.setCustomValidity('أدخلي الاسم');personal.reportValidity();return}
 run(status,async()=>{const r=await DarLive.post('customer/profile/save',{name,phone:getPhone(personal,'phone'),phoneAlt:getPhone(personal,'phoneAlt')});acceptProfile(r);status.textContent=r.message;});
});
personal.elements.name.addEventListener('input',()=>personal.elements.name.setCustomValidity(''));
$('#dkpPhoto').addEventListener('change',async e=>{const file=e.target.files[0];e.target.value='';if(!file||busy)return;
 if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>1024*1024){status.textContent='اختاري صورة لا تتجاوز 1 ميغابايت';return}
 await run(status,async()=>{const data=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=()=>reject(new Error('تعذر قراءة الصورة.'));reader.readAsDataURL(file)});
 const r=await DarLive.post('customer/profile/avatar',{photo:data});acceptProfile(r);status.textContent=r.message;});
});
$('#dkpRemove').onclick=()=>run(status,async()=>{const r=await DarLive.post('customer/profile/avatar',{remove:true});acceptProfile(r);status.textContent=r.message;});
const fields=['label','city','district','street','landmark','building','floor','apartment','notes'];
const regionInput=form.elements.governorate,areaInput=form.elements.area_id;
function option(value,text){const o=E('option',text);o.value=String(value??'');return o}
regionInput.replaceChildren(option('','اختيار المحافظة'));
regions.forEach(r=>regionInput.append(option(r.id,r.name+(r.is_active?'':' — التوصيل غير متاح'))));
function updateAreas(selected=null){const list=areas.filter(a=>String(a.region_id)===regionInput.value&&(a.is_active||String(a.id)===String(selected)));areaInput.replaceChildren(option('','حسب المحافظة'));
 list.forEach(a=>areaInput.append(option(a.id,a.name+(a.is_active?'':' — غير متاحة'))));
 $('#dkpAreaLabel').hidden=!list.length;$('#dkpAreaLabel').style.display=list.length?'':'none';areaInput.value=selected?String(selected):'';if(!list.length)areaInput.value='';}
regionInput.addEventListener('change',()=>updateAreas());
function open(id){if(busy)return;editing=id;form.reset();const a=addresses.find(x=>x.id===id)||{};
 for(const k of fields)form.elements[k].value=a[k]||'';
 regionInput.value=a.region_id?String(a.region_id):'';updateAreas(a.area_id);form.elements.default.checked=!!a.default||!addresses.length;
 $('#dkpDialogTitle').textContent=id===null?'إضافة عنوان':'تعديل العنوان';$('#dkpAddressStatus').textContent='';form.elements.street.setCustomValidity('');
 if(!regions.length){status.textContent='لا توجد محافظات معرفة حاليًا. تواصلي مع المتجر.';return}
 dialog.showModal();form.querySelector('.dkp-address-body').scrollTop=0;}
$('#dkpAdd').onclick=()=>open(null);$('#dkpClose').onclick=()=>{if(!busy)dialog.close()};
dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault()});
for(const k of ['street','landmark'])form.elements[k].addEventListener('input',()=>form.elements.street.setCustomValidity(''));
form.addEventListener('submit',async e=>{e.preventDefault();if(busy)return;
 if(!form.elements.street.value.trim()&&!form.elements.landmark.value.trim()){form.elements.street.setCustomValidity('أدخلي الشارع أو أقرب معلم');form.reportValidity();return}
 const a=Object.fromEntries(fields.map(k=>[k,form.elements[k].value.trim()]));
 a.region_id=Number(regionInput.value);a.area_id=areaInput.value?Number(areaInput.value):null;a.default=form.elements.default.checked;
 const path='customer/addresses'+(editing===null?'':'/'+editing);
 const ok=await run($('#dkpAddressStatus'),async()=>{const r=await DarLive.post(path,a);addresses=r.addresses;render();status.textContent=r.message;});
 if(ok)dialog.close();
});
function addressAction(id,action){return run(status,async()=>{const r=await DarLive.post('customer/addresses/'+id+'/action',{action});addresses=r.addresses;render();status.textContent=r.message;})}
function action(label,fn){const b=E('button',label);b.type='button';b.onclick=fn;return b}
function render(){const wrap=$('#dkpAddresses');wrap.replaceChildren();addresses.forEach(a=>{const card=E('article');card.className='dkp-address';
 card.append(E('h3',a.label||'عنوان التوصيل'),E('p',[a.governorate,a.areaName,a.city,a.district,a.street,a.landmark,a.building,a.floor,a.apartment].filter(Boolean).join(' — ')));
 if(a.default)card.append(E('small','العنوان الافتراضي'));else card.append(action('تعيين افتراضي',()=>addressAction(a.id,'default')));
 card.append(action('تعديل',()=>open(a.id)),action('حذف',()=>{if(!busy&&confirm('حذف العنوان؟'))addressAction(a.id,'delete')}));wrap.append(card);});}
render();
})();
