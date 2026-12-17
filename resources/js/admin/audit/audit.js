/* Real user-grouped audit: 8 accounts / 8 events per request. */
(()=>{
'use strict';
const root=document.getElementById('cuAudit');if(!root)return;
const $=id=>root.querySelector('#'+id),esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=n=>Number(n).toLocaleString('ar-YE');
const date=v=>Number.isFinite(Date.parse(v))?new Intl.DateTimeFormat('ar-YE',{dateStyle:'medium',timeStyle:'short'}).format(new Date(v)):'غير مسجل';
const live=window.DKAccountsLive;
const userPager=live.pager('audit',{track:'auUsers',rail:'auUsersRail',range:'auUsersRange',gem:'auUsersGem',count:'auUsersCount',prev:'auUsersPrev',next:'auUsersNext'});
let accounts=[],selected=null,unknownCount=0,userTotal=0,metricsData=[0,0,0,0],userError='',userLoaded=false;
let shown=[],historyPage=1,historyPages=1,historyTotal=0,historyBusy=false,historyError='',historySeq=0,historyTimer=null;
const icons={'auth.login':'box-arrow-in-right','auth.logout':'box-arrow-right','auth.login_otp':'shield-check','admin.accounts.employee.created':'person-plus','admin.accounts.employee.updated':'person-gear','admin.accounts.employee.status':'person-check','admin.accounts.role.created':'shield-plus','admin.accounts.role.updated':'shield-check','admin.accounts.role.status':'shield-exclamation','admin.accounts.role.deleted':'shield-minus','admin.accounts.customer.status':'person-check','admin.accounts.profile.password':'key','admin.accounts.profile.email':'envelope-check'};
const fields={name:'الاسم',description:'الوصف',permissionKeys:'الصلاحيات',role:'الدور',status:'الحالة'};
const states={active:'نشط',inactive:'موقوف',disabled:'موقوف',suspended:'موقوف',pending:'بانتظار التحقق',archived:'مؤرشف',review:'بانتظار التأكيد',confirmed:'تم التأكيد',preparing:'قيد التجهيز',ready:'جاهز',shipping:'قيد التوصيل',delivered:'تم التسليم',cancelled:'ملغي'};
function sanitizeSnapshot(x){if(!x||typeof x!=='object')return null;const y={name:x.name,description:x.description,permissionKeys:x.permissions,role:x.role_name??(x.role_id!=null?'دور رقم '+num(x.role_id):undefined),status:x.status_code??(x.status_id!=null?'حالة رقم '+num(x.status_id):undefined)};return Object.fromEntries(Object.entries(y).filter(([k,v])=>Object.hasOwn(fields,k)&&v!==undefined).map(([k,v])=>[k,Array.isArray(v)?v.filter(i=>typeof i==='string').slice(0,300):typeof v==='object'?null:v]))}
const label=x=>x.label||'عملية مسجلة في النظام',target=x=>x.entityName||(x.type.startsWith('auth.')?'حساب غير معروف':'غير مسجل'),id=x=>x.id?num(x.id):'غير مسجل',success=x=>x.result==='success',permissionLabel=v=>live.permissionLabel(v);
function value(k,v){if(v===undefined||v===null||v==='')return '—';if(k==='permissionKeys'&&Array.isArray(v))return v.map(permissionLabel).join('\n')||'لا توجد صلاحيات';if(k==='status')return states[v]||(/^[a-z_]+$/i.test(String(v))?'حالة غير محددة':String(v));return String(v)}
function line(a,b){return `<div class="au-line"><span>${esc(a)}</span><b>${esc(b)}</b></div>`}
function badge(x){return `<span class="au-badge ${success(x)?'':'fail'}">${success(x)?'● ناجحة':x.result==='denied'?'● مرفوضة':'● فاشلة'}</span>`}
function metrics(){const items=[['clipboard-data','إجمالي العمليات',metricsData[0]],['calendar-check','عمليات اليوم',metricsData[1]],['check-circle','العمليات الناجحة',metricsData[2]],['exclamation-circle','العمليات غير الناجحة',metricsData[3]]];$('auMetrics').innerHTML=items.map(([ico,t,n],i)=>`<article class="cu-metric" style="--i:${i}"><span class="cu-medal"><i class="bi bi-${ico}"></i></span><div class="cu-metric-copy"><span>${t}</span><strong>${num(n)}</strong></div></article>`).join('')}
const kindLabel=u=>u.kind==='admin'?'الأدمن':u.kind==='employee'?(u.role||'موظف'):u.kind==='customer'?'عميلة':'حساب';
const accountIcon=u=>u.kind==='admin'?'shield-fill-check':u.kind==='unknown'?'person-x':'person-fill';
const selectedId=()=>selected?String(selected.id):'';
function userCard(u,i){const on=String(u.id)===selectedId();return `<button type="button" class="cu-card au-account" style="--i:${i%8}" data-account="${esc(u.id)}" aria-pressed="${on}" aria-controls="auHistory"><span class="cu-avatar"><i class="bi bi-${accountIcon(u)}" aria-hidden="true"></i></span><span class="au-account-copy"><strong>${esc(u.name||'حساب غير مسمى')}</strong><small>${esc(kindLabel(u))}${u.deleted?' · محذوف':''}</small><b>${num(u.operations_count)} عملية</b></span><i class="bi bi-${on?'check-circle-fill':'chevron-left'}" aria-hidden="true"></i></button>`}
function markSelected(){root.querySelectorAll('[data-account]').forEach(b=>{const on=b.dataset.account===selectedId();b.setAttribute('aria-pressed',String(on));const icon=b.lastElementChild;if(icon)icon.className='bi bi-'+(on?'check-circle-fill':'chevron-left')});$('auUnknown').setAttribute('aria-pressed',String(selectedId()==='unassigned'))}
function renderUsers(){metrics();$('auUsersTotal').textContent=userLoaded?num(userTotal)+' حساب':'';$('auUsers').innerHTML=accounts.length?accounts.map(userCard).join(''):`<div class="au-empty">${esc(userError||(!userLoaded?'جارٍ تحميل المستخدمين...':'لا توجد حسابات مطابقة'))}</div>`;$('auUnknown').hidden=!unknownCount;$('auUnknownCount').textContent=num(unknownCount);markSelected();userPager.rendered()}
async function loadUsers(page=userPager.current,edge='start'){
 try{const d=await userPager.fetch(page,{view:'accounts',q:$('auUserSearch').value.trim(),kind:$('auUserKind').value},edge);if(!d)return;
 accounts=d.items;metricsData=d.metrics;unknownCount=Number(d.unassigned_count)||0;userTotal=Number(d.total)||0;userLoaded=true;userError='';renderUsers()
 }catch(e){accounts=[];userError=e.message;renderUsers()}
}
function setSelectedHeader(){if(!selected)return;$('auSelectedName').textContent=selected.kind==='unknown'?selected.name:'سجل '+(selected.name||'المستخدم');$('auSelectedIcon').className='bi bi-'+accountIcon(selected);$('auSelectedMeta').textContent=(selected.kind==='unknown'?'':kindLabel(selected)+' · ')+num(selected.operations_count||0)+' عملية'}
function clearFilters(){for(const i of ['auSearch','auResult','auFrom','auTo'])$(i).value='';$('auType').innerHTML='<option value="">كل العمليات</option>';$('auDates').hidden=true;$('auFilter').setAttribute('aria-expanded','false')}
function closeHistory(){clearTimeout(historyTimer);++historySeq;selected=null;shown=[];$('auHistory').hidden=true;markSelected()}
function choose(u){if(!u)return;clearTimeout(historyTimer);++historySeq;selected=u;clearFilters();historyPage=historyPages=1;historyTotal=0;shown=[];historyError='';historyBusy=true;$('auHistory').hidden=false;setSelectedHeader();markSelected();renderHistory();loadHistory(1)}
function row(x,i){
 const relation=x.relation==='affected'?'تمت على الحساب':x.relation==='performed'?'نفّذها الحساب':'';
 const related=x.relation==='affected'&&x.actor?'بواسطة: '+x.actor:x.entityName&&x.entityName!==selected?.name?'على: '+x.entityName:x.relation==null&&x.actor?'بواسطة: '+x.actor:'';
 return `<article class="au-history-row" role="listitem"><div class="au-row-main"><span class="au-row-icon"><i class="bi bi-${icons[x.type]||'clipboard-data'}" aria-hidden="true"></i></span><div class="au-row-copy"><strong>${esc(label(x))}</strong>${relation||related?`<small>${esc([relation,related].filter(Boolean).join(' · '))}</small>`:''}</div></div><div class="au-row-result">${badge(x)}</div><div class="au-row-date"><i class="bi bi-calendar3" aria-hidden="true"></i> ${esc(date(x.at))}</div><button type="button" class="cu-gold au-row-detail" data-detail="${i}" aria-label="تفاصيل ${esc(label(x))}"><i class="bi bi-eye" aria-hidden="true"></i> عرض</button></article>`
}
function renderHistory(){
 $('auList').setAttribute('aria-busy',String(historyBusy));$('auError').hidden=!historyError;$('auError').textContent=historyError;
 $('auList').innerHTML=historyBusy?'<div class="au-empty">جارٍ تحميل العمليات...</div>':shown.length?shown.map(row).join(''):`<div class="au-empty"><i class="bi bi-clipboard-check" aria-hidden="true"></i>${esc(historyError|| (selected?.operations_count?'لا توجد نتائج مطابقة':'لا توجد عمليات مسجلة لهذا الحساب'))}</div>`;
 $('auHistoryPaging').hidden=historyBusy||historyPages<=1;
 $('auHistoryCount').textContent='صفحة '+num(historyPage)+' من '+num(historyPages)+' · '+num(historyTotal)+' نتيجة';
 $('auPrev').disabled=historyBusy||historyPage<=1;$('auNext').disabled=historyBusy||historyPage>=historyPages;
}
async function loadHistory(page=1){
 if(!selected)return;clearTimeout(historyTimer);const ticket=++historySeq,account=String(selected.id),from=$('auFrom').value,to=$('auTo').value;
 shown=[];historyBusy=true;historyError='';renderHistory();
 if(from&&to&&from>to){historyBusy=false;historyPages=1;historyError='تاريخ البداية يجب أن يسبق تاريخ النهاية.';renderHistory();return}
 const status=$('auResult').value;
 const params=new URLSearchParams(Object.entries({account,page:String(page),q:$('auSearch').value.trim(),type:$('auType').value,result:status==='ok'?'success':status==='fail'?'failed':'',from,to}).filter(([,v])=>v!==''&&v!=null));
 try{
   let d=await live.request('audit?'+params.toString());if(ticket!==historySeq||account!==selectedId())return;
   if(d.page>d.pages){params.set('page',String(Math.max(1,d.pages)));d=await live.request('audit?'+params.toString());if(ticket!==historySeq||account!==selectedId())return}
   historyPage=Number(d.page)||1;historyPages=Math.max(1,Number(d.pages)||1);historyTotal=Number(d.total)||0;
   const select=$('auType'),chosen=select.value;select.innerHTML='<option value="">كل العمليات</option>'+d.types.map(t=>`<option value="${esc(t.code)}">${esc(t.label)}</option>`).join('');if([...select.options].some(o=>o.value===chosen))select.value=chosen;
   selected={...selected,operations_count:Number(d.account_total)||0};setSelectedHeader();
   shown=d.items.map(x=>({id:x.id,type:x.action_code,label:x.label,entityName:x.entity_name,actor:x.actor,at:x.created_at,result:x.result,relation:x.relation,before:x.old_values,after:x.new_values}));
 }catch(e){if(ticket!==historySeq||account!==selectedId())return;historyError=e.message;historyPage=historyPages=1;historyTotal=0;shown=[]}
 finally{if(ticket===historySeq&&account===selectedId()){historyBusy=false;renderHistory()}}
}
function scheduleHistory(delay=0){if(!selected)return;clearTimeout(historyTimer);++historySeq;historyBusy=true;shown=[];renderHistory();historyTimer=setTimeout(()=>loadHistory(1),delay)}
function detail(x){const before=sanitizeSnapshot(x.before)||{},after=sanitizeSnapshot(x.after)||{};const keys=[...new Set([...Object.keys(before),...Object.keys(after)])].filter(k=>JSON.stringify(before[k])!==JSON.stringify(after[k]));const changes=keys.map(k=>{if(k==='permissionKeys'){const old=Array.isArray(before[k])?before[k]:[],next=Array.isArray(after[k])?after[k]:[],added=next.filter(v=>!old.includes(v)),removed=old.filter(v=>!next.includes(v));return `<section class="au-change"><h4><i class="bi bi-key"></i> الصلاحيات</h4>${added.length?`<div class="au-perm plus"><b>+ ${num(added.length)} مضافة</b>${added.map(v=>`<span>${esc(permissionLabel(v))}</span>`).join('')}</div>`:''}${removed.length?`<div class="au-perm minus"><b>− ${num(removed.length)} مزالة</b>${removed.map(v=>`<span>${esc(permissionLabel(v))}</span>`).join('')}</div>`:''}</section>`}return `<section class="au-change"><h4>${esc(fields[k])}</h4><div class="au-diff">${before[k]!==undefined?`<div><small>قبل</small><b>${esc(value(k,before[k]))}</b></div><i class="bi bi-arrow-left"></i>`:''}<div><small>${before[k]===undefined?'القيمة':'بعد'}</small><b>${esc(value(k,after[k]))}</b></div></div></section>`}).join('');$('auDetail').innerHTML=`<div class="au-hero"><span class="cu-medal"><i class="bi bi-${icons[x.type]||'clipboard-data'}"></i></span><strong>${esc(label(x))}</strong>${badge(x)}<small>${esc(target(x))}</small></div><div class="au-meta">${line('المنفذ',x.actor||'غير مسجل')+(x.relation?line('ارتباط العملية',x.relation==='performed'?'نفّذها الحساب':'تمت على الحساب'):'')}${line('رقم العملية',id(x))}${line('التاريخ',date(x.at))}</div>${changes||'<div class="au-empty">لا توجد تغييرات محفوظة</div>'}`;$('auDialog').showModal();$('auDetail').scrollTop=0}

userPager.bind(loadUsers);
$('auUserSearch').addEventListener('input',()=>userPager.filter(300));$('auUserKind').addEventListener('change',()=>userPager.filter());
$('auUsers').addEventListener('click',e=>{const b=e.target.closest('[data-account]');if(b)choose(accounts.find(u=>String(u.id)===b.dataset.account))});
$('auUnknown').onclick=()=>choose({id:'unassigned',name:'عمليات بلا حساب محدد',kind:'unknown',operations_count:unknownCount});
$('auHistoryClose').onclick=closeHistory;
for(const i of ['auSearch','auType','auResult','auFrom','auTo'])$(i).addEventListener(i==='auSearch'?'input':'change',()=>scheduleHistory(i==='auSearch'?300:0));
$('auReset').onclick=()=>{clearFilters();scheduleHistory()};
$('auFilter').onclick=()=>{const d=$('auDates');d.hidden=!d.hidden;$('auFilter').setAttribute('aria-expanded',String(!d.hidden))};
$('auPrev').onclick=()=>{if(!historyBusy&&historyPage>1)loadHistory(historyPage-1)};$('auNext').onclick=()=>{if(!historyBusy&&historyPage<historyPages)loadHistory(historyPage+1)};
$('auList').addEventListener('click',e=>{const b=e.target.closest('[data-detail]');if(b&&shown[+b.dataset.detail])detail(shown[+b.dataset.detail])});
$('auClose').onclick=$('auDone').onclick=()=>$('auDialog').close();
root.addEventListener('au:show',()=>{loadUsers();if(selected)loadHistory(historyPage)});
renderUsers();if(!root.hidden)loadUsers();
})();
