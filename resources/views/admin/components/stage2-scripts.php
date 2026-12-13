<?php
/** Dar Al-Kurdi / Stage 2. Admin-only script assembly, read-only on disk.
 * Called from the two existing admin layouts. No installation command, writes,
 * routes, remote requests, or changes to storefront scripts are performed.
 */
return new class {
    private array $modules;
    private array $originals = [];
    private array $compiled = [];

    public function __construct() {
        $this->modules = json_decode(<<<'DK_STAGE2_MANIFEST'
{
  "js/admin/advertisements/advertisements.js": {
    "sha": "28fe62735359f842eac06f7ff54daa6efdb3a1de",
    "replacements": [
      [
        "function start(a=null){uploadVersion++;uploading=false;editing=a;draft=a?{...a}:blank();",
        "function start(a=null,resume=null){uploadVersion++;uploading=false;editing=a;draft=resume?{...blank(),...resume}:a?{...a}:blank();"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: advertisement drafts with encrypted media */\n{const A=window.DKAdmin;if(A)A.register('ads',()=>{const f=$('adForm');if(!dialog.open||!draft||!f)return null;f.sync?.();return {id:editing?.id??null,base:A.hash(editing),draft:A.copy(draft),fields:A.fields(f)};},(s,ctx)=>{if(panel.hidden)return;const a=s.id==null?null:ads.find(x=>x.id===s.id);if(s.id!=null&&(!a||A.hash(a)!==s.base)){A.toast('تغير الإعلان؛ افتحيه من جديد.','error');return;}if(!s.draft)return;if(!ctx.mediaOK){s.draft.media=a?.media||'';s.draft.fileName=a?.fileName||'';}start(a,s.draft);A.apply($('adForm'),s.fields);});}\n",
    "end": "})();"
  },
  "js/admin/advertisements/strip.js": {
    "sha": "e7764fa3f17b28ed429bb0bdaf8d353e125ba0ce",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: advertisement strip draft */\n{const A=window.DKAdmin;if(A)A.register('strip',()=>({base:A.hash(read().strip||defaults),items:A.copy(items),visible:$('asVisible').checked,speed:$('asSpeed').value}),s=>{if(s.base!==A.hash(read().strip||defaults))return;if(Array.isArray(s.items))items=s.items.slice(0,100).map(x=>({text:String(x.text||''),icon:Object.hasOwn(icons,x.icon)?x.icon:'gem'}));$('asVisible').checked=!!s.visible;$('asSpeed').value=String(s.speed||20);render();});}\n",
    "end": "})();"
  },
  "js/admin/audit/audit.js": {
    "sha": "168e20c5781d78e59140cba4e56f65c17fc8aadf",
    "replacements": [
      [
        "function detail(x){",
        "var __dkAuditRecord=null;function detail(x){__dkAuditRecord=window.DKAdmin?.hash(x);"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: audit filters, paging and safe read-only detail */\n{const A=window.DKAdmin;if(A)A.register('audit',()=>({source,page,filters:A.ids(['auSearch','auType','auResult','auFrom','auTo']),dates:!$('auDates').hidden,record:$('auDialog').open?__dkAuditRecord:null}),s=>{if(root.hidden)return;if(['live','sample'].includes(s.source))source=s.source;render(true);A.applyIDs(s.filters);page=Number.isInteger(s.page)?Math.max(0,s.page):0;render();$('auDates').hidden=!s.dates;$('auFilter').setAttribute('aria-expanded',String(!!s.dates));if(s.record){const x=(source==='sample'?samples:read()).find(v=>A.hash(v)===s.record);if(x)detail(x);}});}\n",
    "end": "})();"
  },
  "js/admin/chat/chat.js": {
    "sha": "c3d2803856b384dba559d5e66e4d814ae79a3de7",
    "replacements": [
      [
        "function settings(){show('إعدادات الردود');dialog.classList.add('ac-settings-modal');let draft=JSON.parse(JSON.stringify({auto:data.auto,quick:data.quick,ready:data.ready})),tab='quick',opened=-1;",
        "var __dkChatSettings=null;function settings(resume=null){show('إعدادات الردود');dialog.classList.add('ac-settings-modal');let draft=JSON.parse(JSON.stringify(resume?.draft||{auto:data.auto,quick:data.quick,ready:data.ready})),tab=resume?.tab==='ready'?'ready':'quick',opened=Number.isInteger(resume?.opened)?resume.opened:-1;__dkChatSettings=()=>({draft,tab,opened});"
      ],
      [
        "if(editing){if(!allowed(editing,600000))return error('انتهت مدة التعديل');if(!text)return;editing.text=text;editing.edited=true}else c.messages.push({...msg(text,true),image:attachment||null,reply:reply?summary(reply).slice(0,160):null});clear();save();renderList();renderMessages()",
        "if(editing){if(!allowed(editing,600000))return error('انتهت مدة التعديل');if(!text)return;const oldText=editing.text,oldEdited=editing.edited;editing.text=text;editing.edited=true;if(!save()){editing.text=oldText;editing.edited=oldEdited;return;}}else{c.messages.push({...msg(text,true),image:attachment||null,reply:reply?summary(reply).slice(0,160):null});if(!save()){c.messages.pop();return;}}clear();renderList();renderMessages()"
      ],
      [
        "clear();active=id;c.unread=0;save();",
        "clear();active=id;if(!window.DKAdmin?.restoring||c.unread){c.unread=0;save();}"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: active chat, reply/edit, unsent content and response settings */\n{const A=window.DKAdmin;if(A)A.register('chat',()=>root.hidden?null:{active,filter,text:input.value,reply:reply?.id??null,editing:editing?.id??null,attachment,emoji:!$('acEmoji').hidden,ready:!$('acReady').hidden,settings:dialog.open&&dialog.classList.contains('ac-settings-modal')?__dkChatSettings?.():null,orders:dialog.open&&!dialog.classList.contains('ac-settings-modal')&&!!active},(s,ctx)=>{if(root.hidden)return;if(typeof s.filter==='string')filter=s.filter;renderList();const c=data.chats.find(x=>x.id===s.active);if(c&&!$('dkmChatPane').hidden){open(c.id);const edit=visible(c).find(m=>m.id===s.editing&&allowed(m,600000)&&m.text),rep=visible(c).find(m=>m.id===s.reply&&!m.deleted);if(edit)setTarget(edit,true);else if(rep)setTarget(rep);input.value=String(s.text||'').slice(0,2000);if(ctx.mediaOK&&safePhoto(s.attachment)&&!editing){attachment=s.attachment;$('acPreview').querySelector('img').src=attachment;$('acPreview').hidden=false;}$('acEmoji').hidden=!s.emoji;if(s.ready&&$('acReady').hidden)$('acReadyBtn').click();}\n if(s.settings&&Array.isArray(s.settings.draft?.quick)&&Array.isArray(s.settings.draft?.ready))settings(s.settings);else if(s.orders&&active)$('acOrders').click();});}\n",
    "end": "})();"
  },
  "js/admin/chat/contact-messages.js": {
    "sha": "7712eccd5912b898133f84e498c6e6b512836624",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: contact messages */\n{const A=window.DKAdmin;if(A)A.register('contact-messages',()=>({view:pane.hidden?'chat':'messages',dialog:dialog.open&&active?{id:active,base:A.hash(data.find(x=>x.id===active)),fields:A.fields(form)}:null}),s=>{if(root.hidden)return;switchView(s.view==='messages'?'messages':'chat');if(s.dialog&&s.view==='messages'){const x=read().find(x=>x.id===s.dialog.id);if(x&&A.hash(x)===s.dialog.base){open(x.id);A.apply(form,s.dialog.fields)}else A.toast('تغيرت الرسالة؛ أعيدي فتحها.','error');}});}\n",
    "end": "})();"
  },
  "js/admin/components/sidebar.js": {
    "sha": "54a1e956838329ae85b290281e5bfe612cb2033a",
    "replacements": [
      [
        "document.getElementById('daLogout')?.addEventListener('click',()=>{write('sessionStorage','dk-admin-drawer-open-v1',false);location.assign(body.dataset.storeUrl)});",
        "document.getElementById('daLogout')?.addEventListener('click',()=>{write('sessionStorage','dk-admin-drawer-open-v1',false);window.DKAdmin?.clearAll();location.assign(body.dataset.storeUrl)});"
      ]
    ],
    "hook": null,
    "end": "})();"
  },
  "js/admin/content/content.js": {
    "sha": "ccc7fc69e3eb3640c4a2e03797023d3e06eb006f",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: content folds, pending edits and image drafts */\n{const A=window.DKAdmin;if(A)A.register('content',()=>({base:A.hash(data),current,drafts:[...drafts.entries()],draft:current?A.copy(draft):null,edit:edit?A.copy(edit):null}),(s,ctx)=>{if(s.base!==A.hash(data)){A.toast('تغير المحتوى المحفوظ؛ راجعي التعديلات من جديد.','error');return;}if(Array.isArray(s.drafts))for(const [k,v] of s.drafts)if(Object.hasOwn(defs,k)&&v)drafts.set(k,v);if(['hero','why','contact','footer'].includes(s.current)&&s.draft){if(!ctx.mediaOK)A.toast('استعيدت النصوص؛ أعيدي اختيار أي صورة ناقصة قبل الحفظ.','error');drafts.set(s.current,s.draft);open(s.current);if(s.edit){edit=s.edit;render();}}});}\n",
    "end": "})();"
  },
  "js/admin/customers/customers.js": {
    "sha": "dcff269286712892524d74995dc282193afc2481",
    "replacements": [
      [
        "function detail(c){",
        "var __dkCustomerDialog=null;function __dkCustomerCtx(kind,c){__dkCustomerDialog={kind,id:c.id,base:window.DKAdmin?.hash({id:c.id,state:c.state,reason:c.reason,name:c.name,email:c.email,phone:c.phone})}}\nfunction detail(c){__dkCustomerCtx('detail',c);"
      ],
      [
        "function addresses(c){",
        "function addresses(c){__dkCustomerCtx('addresses',c);"
      ],
      [
        "function history(c){",
        "function history(c){__dkCustomerCtx('history',c);"
      ],
      [
        "function change(c){",
        "function change(c){__dkCustomerCtx('change',c);"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: customer detail and status draft */\n{const A=window.DKAdmin,fp=c=>A.hash(c?{id:c.id,state:c.state,reason:c.reason,name:c.name,email:c.email,phone:c.phone}:null);if(A)A.register('customers',()=>dialog.open&&__dkCustomerDialog?{...__dkCustomerDialog,fields:A.fields(dialog)}:null,s=>{if($('cuPanel').hidden)return;const c=customers.find(x=>x.id===s.id);if(!c||fp(c)!==s.base){A.toast('تغيرت بيانات العميلة؛ أعيدي فتح السجل.','error');return;}const fn={detail,addresses,history,change}[s.kind];if(fn){fn(c);A.apply(dialog,s.fields);}});}\n",
    "end": "})();"
  },
  "js/admin/dashboard/dashboard.js": {
    "sha": "c6ff5218857380e78060e13773e93dd02eac1ebf",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: dashboard period */\n{const A=window.DKAdmin;if(A)A.register('dashboard',()=>({period}),s=>{if(Object.hasOwn(periods,s.period)){period=s.period;render();}});}\n",
    "end": "})();"
  },
  "js/admin/employees/employees.js": {
    "sha": "53b94efbd27c46a208e6d2abb238ee863b554e31",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: employee wizard without persisting passwords */\n{const A=window.DKAdmin,fp=e=>A.hash(e?Object.fromEntries(['id','first','last','username','email','phone','role','state','system'].map(k=>[k,e[k]])):null);if(A)A.register('employees',()=>{if(!dialog.open||!draft||!$('epForm'))return null;syncDraft();const data={};for(const k of ['first','last','username','email','phone','role','mode'])data[k]=draft[k]??'';return {id:editing?.id??null,base:fp(editing),step,data};},s=>{if(root.hidden)return;const e=s.id==null?null:employees.find(x=>x.id===s.id);if(s.id!=null&&(!e||e.system||fp(e)!==s.base)){A.toast('تغير سجل الموظف؛ افتحيه من جديد.','error');return;}start(e);for(const k of ['first','last','username','email','phone','role','mode'])if(typeof s.data?.[k]==='string')draft[k]=s.data[k];if(!editing){draft.mode=draft.mode==='manual'?'manual':'auto';draft.password=draft.mode==='auto'?randomPass():'';draft.confirm='';}step=Math.max(0,Math.min(editing?1:2,Number.isInteger(s.step)?s.step:0));if(!editing&&draft.mode==='manual'&&step===2){step=1;A.toast('تم حفظ بقية بيانات الموظف؛ أعيدي إدخال كلمة المرور فقط.');}wizard();});}\n",
    "end": "})();"
  },
  "js/admin/notifications/notifications.js": {
    "sha": "a5dfaf525432645dae87f392cf5f49aab6411d82",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: full notification filters */\n{const A=window.DKAdmin;if(A&&full)A.register('notices',()=>({filter}),s=>{if([...full.querySelectorAll('[data-dan-filter]')].some(b=>b.dataset.danFilter===s.filter)){filter=s.filter;render();}});}\n",
    "end": "\n});})();"
  },
  "js/admin/offers/offers.js": {
    "sha": "3d22a75e4a9421a479e479f761dddbca1a88392d",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: offer editor */\n{const A=window.DKAdmin;if(A)A.register('offers',()=>{const f=$('ofForm');if(!dialog.open||!draft||!f)return null;const d=A.copy(draft),start=d.start,end=d.end;pull();const result=A.copy(draft);draft.start=start;draft.end=end;if(result.start&&result.start.length===10)result.start=result.start===String(start).slice(0,10)?start:result.start+'T00:00';if(result.end&&result.end.length===10)result.end=result.end===String(end).slice(0,10)?end:result.end+'T23:59';return {id:editing?.id??null,base:A.hash(editing),draft:result,fields:A.fields(f)};},s=>{if(panel.hidden)return;const o=s.id==null?null:offers.find(x=>x.id===s.id);if(s.id!=null&&(!o||A.hash(o)!==s.base)){A.toast('تغير العرض؛ افتحيه من جديد.','error');return;}if(!s.draft||!types[s.draft.type])return;editing=o;draft={...blank(),...s.draft};step=0;wizard();A.apply($('ofForm'),s.fields);});}\n",
    "end": "})();"
  },
  "js/admin/opinions/opinions.js": {
    "sha": "facd7a038456df52593db84a3be54aa0e2cd1417",
    "replacements": [
      [
        "function open(x,del){",
        "var __dkOpinionId=null;function open(x,del){__dkOpinionId=x.id;"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: opinions filters and read-only details */\n{const A=window.DKAdmin;if(A)A.register('opinions',()=>({filter,id:dlg.open&&!confirmId?__dkOpinionId:null}),s=>{if(root.hidden)return;if(['all','visible','hidden','pinned'].includes(s.filter))filter=s.filter;render();if(s.id){const x=rows().find(y=>y.id===s.id);if(x)open(x,false);}});}\n",
    "end": "})();"
  },
  "js/admin/profile/profile.js": {
    "sha": "d4f2471578e5d4f2554f4fd571e24d6c3342c43f",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: admin profile, excluding password and verification */\n{const A=window.DKAdmin;if(A)A.register('profile',()=>({base:A.hash(p),fields:A.fields(form),country:iti?.getSelectedCountryData()?.iso2||'ye'}),s=>{if(s.base!==A.hash(p))return;if(typeof s.country==='string'&&/^[a-z]{2}$/.test(s.country))iti?.setCountry(s.country);A.apply(form,s.fields);});}\n",
    "end": "})();"
  },
  "js/admin/reviews/reviews.js": {
    "sha": "df153b4409f00ada5c03566b98ade807e09a9a91",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: comment filters, replies, open panel */\n{const A=window.DKAdmin;if(A)A.register('reviews',()=>panel.hidden?null:{open:!sheet.hidden,product,replyStatus,rating,query,text:$('rvText').value,target:target?.id??null,editing,expanded:[...expanded],attachment,emoji:!$('rvEmojis').hidden},(s,ctx)=>{if(panel.hidden)return;if(typeof s.product==='string')product=s.product;if(['all','waiting','answered'].includes(s.replyStatus))replyStatus=s.replyStatus;if(['all','positive','negative','1','2','3','4','5'].includes(s.rating))rating=s.rating;query=String(s.query||'');$('rvProduct').value=product;$('rvSearch').value=query;expanded.clear();for(const k of s.expanded||[])expanded.add(k);render();if(s.open)toggle(true);const x=rows.find(y=>y.id===s.target);if(x){const i=Number.isInteger(s.editing)&&replies(x)[s.editing]?s.editing:null;prepare(x,i);$('rvText').value=String(s.text||'').slice(0,1000);if(ctx.mediaOK){attachment=s.attachment||'';preview();}$('rvEmojis').hidden=!s.emoji;}});}\n",
    "end": "})();"
  },
  "js/admin/roles/roles.js": {
    "sha": "27dc3b9a84f4456f896f14c493ec1d60040c4f4f",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: roles and permissions */\n{const A=window.DKAdmin;if(A)A.register('roles',()=>dialog.open&&draft&&$('rpForm')?{id:editing?.id??null,base:A.hash(editing),name:draft.name,description:draft.description,active:draft.active,selected:[...draft.selected],expanded:[...expanded],search:$('rpPermissionSearch').value}:null,s=>{if(root.hidden)return;const r=s.id==null?null:roles.find(x=>x.id===s.id);if(s.id!=null&&(!r||r.system||A.hash(r)!==s.base)){A.toast('تغير الدور؛ افتحيه مجددًا.','error');return;}start(r);draft.name=String(s.name??'');draft.description=String(s.description??'');draft.active=s.active!==false;draft.selected=new Set((s.selected||[]).filter(k=>allKeys.includes(k)));expanded=new Set(s.expanded||[]);$('rpName').value=draft.name;$('rpDescription').value=draft.description;$('rpActive').checked=draft.active;$('rpPermissionSearch').value=String(s.search||'');renderGroups();validateName(false);});}\n",
    "end": "})();"
  },
  "js/admin/sales/sales.js": {
    "sha": "d11b002520fc0736726a52dd8d20f7bb10f7c972",
    "replacements": [
      [
        "let tab=0,period=30,custom=null,charts=[],saveFn=null,menuAnchor=null,timer;",
        "var __dkSalesAction=null;const __dkSalesAdmin=window.DKAdmin;\nconst __dkSavedSales=__dkSalesAdmin?.demoRead('sales-records');\nif(__dkSavedSales&&Array.isArray(__dkSavedSales.orders)&&__dkSavedSales.orders.length===orders.length&&__dkSavedSales.orders.every((o,i)=>o?.reference===orders[i].reference&&Array.isArray(o.items)&&Array.isArray(o.returnCases))&&Number.isInteger(__dkSavedSales.caseSeq)){orders=__dkSavedSales.orders;caseSeq=__dkSavedSales.caseSeq;}else __dkSalesAdmin?.demoWrite('sales-records',{orders,caseSeq});\nfunction __dkSalesContext(a,id){const item=byRef(id)||allCases().find(x=>x.c.id===id);return {kind:'action',action:a,id,tab,base:window.DKAdmin?.hash(item)};}\nlet tab=0,period=30,custom=null,charts=[],saveFn=null,menuAnchor=null,timer;"
      ],
      [
        "function stageNewCase(){",
        "function stageNewCase(){__dkSalesAction={kind:'new'};"
      ],
      [
        "function action(a,id){let o=byRef(id);closeMenu();",
        "function action(a,id){let o=byRef(id);closeMenu();__dkSalesAction=__dkSalesContext(a,id);"
      ],
      [
        "function detail(o){const st=steps(o);",
        "function detail(o){const st=steps(o);__dkSalesAction=__dkSalesContext('details',o.reference);"
      ],
      [
        "reportKind=b.dataset.reportOpen||b.dataset.reportPrint;if(b.dataset.reportPrint)return printReport();",
        "reportKind=b.dataset.reportOpen||b.dataset.reportPrint;if(b.dataset.reportPrint)return printReport();__dkSalesAction={kind:'report',id:reportKind};"
      ],
      [
        "saveFn(d);$('slDialog').close();render();toast('تم تحديث المعاينة التجريبية')",
        "const before=JSON.parse(JSON.stringify(orders)),seq=caseSeq,ctx=__dkSalesAction,fields=window.DKAdmin?.fields($('slForm'));try{saveFn(d);if(__dkSalesAdmin&&!__dkSalesAdmin.demoWrite('sales-records',{orders,caseSeq}))throw Error('تعذر حفظ المعاينة');}catch(e){orders=before;caseSeq=seq;try{if(ctx?.kind==='new')newCase();else if(ctx?.kind==='action')action(ctx.action,ctx.id);window.DKAdmin?.apply($('slForm'),fields)}catch{}throw e;}const pos=$('slCards').scrollLeft;$('slDialog').close();render();requestAnimationFrame(()=>$('slCards').scrollLeft=pos);toast('تم تحديث المعاينة التجريبية')"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: sales filters, reports, and safe dialog drafts */\n{const A=window.DKAdmin;if(A)A.register('sales',()=>({period,custom,datesOpen:!$('slDates').hidden,dates:A.ids(['slFrom','slTo']),dialog:$('slDialog').open&&__dkSalesAction?{...__dkSalesAction,fields:A.fields($('slForm')),title:$('slDialogTitle').textContent}:null}),s=>{\n if([1,7,30,365].includes(s.period))period=s.period;if(Array.isArray(s.custom)&&s.custom.length===2&&s.custom.every(v=>/^\\d{4}-\\d{2}-\\d{2}$/.test(v)))custom=s.custom;\n if(tab===3){$('slPeriod').querySelectorAll('[data-period]').forEach(b=>b.classList.toggle('is-active',!custom&&Number(b.dataset.period)===period));$('slDates').hidden=!s.datesOpen;A.applyIDs(s.dates);render();}\n const d=s.dialog;if(!d)return;if(d.kind==='new'&&tab===2)newCase();else if(d.kind==='report'&&tab===3){[...$('slCards').querySelectorAll('[data-report-open]')].find(b=>b.dataset.reportOpen===d.id)?.click();}else if(d.kind==='action'&&d.tab===tab){const item=d.id&& (byRef(d.id)||allCases().find(x=>x.c.id===d.id));if(!item||A.hash(item)!==d.base){A.toast('تغيرت بيانات الطلب؛ راجعيه قبل تنفيذ أي إجراء.','error');return;}if(['details','payDetails','proof','schedule','advance','cancel','reject','refund','caseDetails','caseAdvance'].includes(d.action))action(d.action,d.id);}\n if($('slDialog').open&&$('slDialogTitle').textContent===d.title)A.apply($('slForm'),d.fields);else if($('slDialog').open)$('slDialog').close();\n});}\n",
    "end": "})();"
  },
  "js/admin/store/store.js": {
    "sha": "be8f7c89c0b2a491fab9e44d2c365f77de8d98d0",
    "replacements": [
      [
        "function stageCatalog(){",
        "var __dkPreviewId=null;\nconst __dkStoreKey='dk-admin-store-preview-v2';\nfunction __dkStoreSnapshot(){return JSON.parse(JSON.stringify({categories,products,history}));}\nfunction __dkStoreRollback(s){categories=s.categories;products=s.products;history=s.history;}\nfunction __dkStorePersist(){let old,prev,captured=false;try{old=localStorage.getItem(__dkStoreKey);prev=localStorage.getItem(stageKey);captured=true;localStorage.setItem(__dkStoreKey,JSON.stringify({categories,products,history}));localStorage.setItem(stageKey,JSON.stringify(products.map(p=>({id:p.id,name:p.name,featured:!!p.featured,active:p.active!==false,variants:(p.variants||[{color:p.variant||'',size:'',qty:p.qty}]).map(v=>({color:v.color||'',size:v.size||'',qty:Number(v.qty)||0}))}))));return true;}catch{if(captured)try{old===null?localStorage.removeItem(__dkStoreKey):localStorage.setItem(__dkStoreKey,old);prev===null?localStorage.removeItem(stageKey):localStorage.setItem(stageKey,prev)}catch{}toast('تعذر حفظ بيانات المعاينة؛ لم تعتمد التغييرات.');return false;}}\ntry{const s=JSON.parse(localStorage.getItem(__dkStoreKey)||'null');if(s&&Array.isArray(s.categories)&&Array.isArray(s.products)&&Array.isArray(s.history)&&s.categories.every(x=>x&&Number.isFinite(x.id)&&typeof x.name==='string')&&s.products.every(x=>x&&Number.isFinite(x.id)&&typeof x.name==='string'))__dkStoreRollback(s);}catch{}\nfunction stageCatalog(){"
      ],
      [
        "function stagePreview(p){",
        "function stagePreview(p){__dkPreviewId=p?.id??null;"
      ],
      [
        "$('dsForm').addEventListener('submit',e=>{e.preventDefault();if(stageSaveButton().hidden)return;",
        "$('dsForm').addEventListener('submit',e=>{e.preventDefault();if(stageSaveButton().hidden)return;const __dkBefore=__dkStoreSnapshot();"
      ],
      [
        "$('dsDialog').close();setup();toast('تم الحفظ في المعاينة التجريبية')",
        "if(!__dkStorePersist()){__dkStoreRollback(__dkBefore);return;}const __dkFilters=window.DKAdmin?.ids(['dsSearch','dsCategory','dsFilter']),__dkLeft=$('dsRows').scrollLeft;$('dsDialog').close();setup();window.DKAdmin?.applyIDs(__dkFilters);requestAnimationFrame(()=>$('dsRows').scrollLeft=__dkLeft);toast('تم الحفظ في المعاينة التجريبية')"
      ],
      [
        "case 'toggle':item.active=item.active===false;render();",
        "case 'toggle':{const __dkOld=item.active;item.active=item.active===false;if(!__dkStorePersist()){item.active=__dkOld;return;}}render();"
      ],
      [
        "if(tab===1)categories=categories.filter(x=>x.id!==id);else products=products.filter(x=>x.id!==id);render();",
        "const __dkBefore=__dkStoreSnapshot();if(tab===1)categories=categories.filter(x=>x.id!==id);else products=products.filter(x=>x.id!==id);if(!__dkStorePersist()){__dkStoreRollback(__dkBefore);return;}render();"
      ]
    ],
    "hook": ";/* DK_ADMIN_STAGE2: catalog editor */\n{const A=window.DKAdmin;if(A)A.register('store',()=>{\n const d=$('dsDialog');if(!d.open)return null;if(stageSaveButton().hidden)return __dkPreviewId?{preview:__dkPreviewId}:null;\n const item=editing==null?null:(tab===1?categories:products).find(x=>x.id===editing);\n return {tab,id:editing,base:A.hash(item),fields:A.fields($('dsForm')),media:A.copy(media),variants:A.copy(variants)};\n},(s,ctx)=>{\n if(s.preview){const p=products.find(x=>x.id===s.preview);if(p&&tab===0)stagePreview(p);return;}\n if(s.tab!==tab||![0,1,2].includes(tab))return;const item=s.id==null?null:(tab===1?categories:products).find(x=>x.id===s.id);if(s.id!=null&&(!item||A.hash(item)!==s.base)){A.toast('تغير العنصر؛ افتحيه من جديد قبل التعديل.','error');return;}if(tab===2&&!item)return;\n open(s.id);if(ctx.mediaOK&&s.media)media=s.media;if(Array.isArray(s.variants)&&tab===0){const base=variants;variants=s.variants.map((v,i)=>({...v,image:ctx.mediaOK?v.image:(base[i]?.image||'')}));showVariants();}showMedia();A.apply($('dsForm'),s.fields);\n});}\n",
    "end": "})();"
  },
  "js/admin/system/backup.js": {
    "sha": "d039b7e9fc102a34576c3bab8ff966a668b4b43c",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: backup configuration only. Never retain restore file or confirmation. */\n{const A=window.DKAdmin;if(A)A.register('backup',()=>({base:A.hash(state.auto),create:!$('dbCreate').hidden,upload:!$('dbUpload').hidden,createFields:A.fields($('dbCreateForm')),autoFields:A.fields($('dbAutoForm'))}),s=>{if(s.base===A.hash(state.auto))A.apply($('dbAutoForm'),s.autoFields,false);$('dbCreate').hidden=!s.create;$('dbUpload').hidden=!!s.create||!s.upload;if(s.create)A.apply($('dbCreateForm'),s.createFields,false);if(s.upload)A.toast('أعيدي اختيار ملف النسخة عند الاستعادة؛ لا يتم حفظ ملفات النسخ أو تنفيذ الاستعادة تلقائيًا.');});}\n",
    "end": "})();"
  },
  "js/admin/system/delivery.js": {
    "sha": "05f387496241937174969bcad90759c435bcbc78",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: all delivery regions and incomplete area form */\n{const A=window.DKAdmin;if(A)A.register('delivery',()=>({current,dirty,base:A.hash(read()),draft:dirty?A.copy(draft):null,form:A.fields(form),area:dialog.open?{index:edit,fields:A.fields(areaForm)}:null}),s=>{if(s.base!==A.hash(read())){A.toast('تغيرت إعدادات التوصيل المحفوظة؛ راجعي المسودة.','error');return;}if(govs.includes(s.current))current=s.current;if(s.dirty&&s.draft&&govs.every(g=>s.draft.regions?.[g])){draft=s.draft;dirty=true;}select.replaceChildren();fill();A.apply(form,s.form,false);select.value=current;if(dirty)changed();if(s.area&&Number.isInteger(s.area.index)&&s.area.index>=-1&&s.area.index<draft.regions[current].areas.length){openArea(s.area.index);if(dialog.open)A.apply(areaForm,s.area.fields);}});}\n",
    "end": "})();"
  },
  "js/admin/system/financial.js": {
    "sha": "6e8a1589020de137e0718f912bc5751363e59a78",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: finance form context. Account number is deliberately not saved as a draft. */\n{const A=window.DKAdmin;if(A)A.register('finance',()=>({base:A.hash(data),wallet:{id:contexts.wallet?.id??null,logo:contexts.wallet?.logo||'',fields:A.fields($('dfFormwallet'))},account:{id:contexts.account?.id??null,fields:Object.fromEntries(Object.entries(A.fields($('dfFormaccount'))).filter(([k])=>k!=='n:number'))},rates:A.fields(rates)}),(s,ctx)=>{if(s.base!==A.hash(data)){A.toast('تغيرت البيانات المالية المحفوظة؛ راجعيها من جديد.','error');return;}for(const type of ['wallet','account']){const rec=s[type];if(!rec)continue;const arr=type==='wallet'?data.wallets:data.accounts,x=rec.id==null?null:arr.find(y=>y.id===rec.id);if(rec.id!=null&&!x)continue;open(type,x);A.apply($('dfForm'+type),rec.fields);if(type==='wallet'&&ctx.mediaOK&&safe(rec.logo)){contexts.wallet.logo=rec.logo;const f=$('dfFormwallet');f.elements.logo.required=false;$('dfLogoPreview').innerHTML=icon({logo:rec.logo});f.querySelector('.df-file-caption').textContent='تم استعادة الشعار';}}A.apply(rates,s.rates);});}\n",
    "end": "})();"
  },
  "js/admin/system/notifications.js": {
    "sha": "04e7d940c6d8c08ab38fe5642d1084d659fe1012",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: notification preference draft */\n{const A=window.DKAdmin;if(A)A.register('notification-settings',()=>({base:A.hash(localStorage.getItem(key)||''),fields:A.fields(form)}),s=>{if(s.base===A.hash(localStorage.getItem(key)||''))A.apply(form,s.fields,false);});}\n",
    "end": "})();"
  },
  "js/admin/system/pages.js": {
    "sha": "6e75c2725e05d7e26c74f3564cdef2a69ed9bdf9",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: public pages and FAQ content drafts */\n{const A=window.DKAdmin;if(A)A.register('pages',()=>({base:A.hash(saved),selected:select.value,drafts:A.copy(drafts)}),s=>{if(s.base!==A.hash(saved)){A.toast('تغير محتوى الصفحات المحفوظ؛ راجعيه من جديد.','error');return;}if(s.drafts&&typeof s.drafts==='object')for(const k of Object.keys(defaults))if(Array.isArray(s.drafts[k]))drafts[k]=s.drafts[k].slice(0,150);if(Object.hasOwn(defaults,s.selected))select.value=s.selected;render();});}\n",
    "end": "})();"
  },
  "js/admin/system/system.js": {
    "sha": "7cef0aead23ddb9ec6857290bbba45973ae7f738",
    "replacements": [],
    "hook": ";/* DK_ADMIN_STAGE2: platform identity fields and images */\n{const A=window.DKAdmin;if(A)A.register('identity',()=>({base:A.hash(JSON.parse(localStorage.getItem(key)||'{}')?.identity||null),name:$('dsName').value,logo:draft.logo,icon:draft.icon}), (s,ctx)=>{let latest;try{latest=JSON.parse(localStorage.getItem(key)||'{}')?.identity||null}catch{return;}if(s.base!==A.hash(latest))return;$('dsName').value=String(s.name||'');if(ctx.mediaOK){if(s.logo)draft.logo=s.logo;if(s.icon)draft.icon=s.icon;}paint();});}\n",
    "end": "})();"
  }
}
DK_STAGE2_MANIFEST
        , true, 512, JSON_THROW_ON_ERROR);
    }
    private function original(string $path): ?string {
        if (!array_key_exists($path, $this->originals)) {
            $source = @file_get_contents(resource_path($path));
            $this->originals[$path] = is_string($source) ? $source : null;
        }
        return $this->originals[$path];
    }
    private function blob(string $source): string {
        return sha1('blob '.strlen($source)."\0".$source);
    }
    private function matches(string $source, string $sha): bool {
        $lf = str_replace("\r\n", "\n", $source);
        return in_array($sha, [$this->blob($source), $this->blob($lf), $this->blob(str_replace("\n", "\r\n", $lf))], true);
    }
    private function fallback(string $path, string $source, string $reason): string {
        // Never emit a partially modified script or replace an unknown version.
        error_log('Dar AlKurdi Stage 2: '.$path.' - '.$reason.'; original preserved.');
        return $source;
    }
    private function assemble(string $path, string $source): string {
        if (array_key_exists($path, $this->compiled)) return $this->compiled[$path];
        $module = $this->modules[$path] ?? null;
        if (!$module) return $source;
        // The previous optional installer may already have merged this file.
        if (str_contains($source, 'DK_ADMIN_STAGE2')) return $this->compiled[$path] = $source;
        if (!$this->matches($source, $module['sha'])) {
            return $this->compiled[$path] = $this->fallback($path, $source, 'different source version');
        }
        $merged = str_replace("\r\n", "\n", $source);
        foreach ($module['replacements'] as [$from, $to]) {
            if (substr_count($merged, $from) !== 1) {
                return $this->compiled[$path] = $this->fallback($path, $source, 'patch anchor mismatch');
            }
            $merged = str_replace($from, $to, $merged);
        }
        if ($module['hook'] !== null) {
            $end = strrpos($merged, $module['end']);
            if ($end === false) return $this->compiled[$path] = $this->fallback($path, $source, 'closure not found');
            $merged = substr($merged, 0, $end)."\n".$module['hook']."\n".substr($merged, $end);
        } else {
            $merged = "/* DK_ADMIN_STAGE2 */\n".$merged;
        }
        return $this->compiled[$path] = $merged;
    }
    public function source(string $path): string {
        if (!isset($this->modules[$path])) return '';
        $source = $this->original($path);
        if ($source === null) { error_log('Dar AlKurdi Stage 2: missing '.$path); return ''; }
        return $this->assemble($path, $source);
    }
    public function html(string $html): string {
        // Blade emits these existing JS files verbatim in plain <script> tags.
        // Replace only a whole, exact original script block, never text/markup.
        // Use a single non-recursive replacement pass for each fragment.
        $replace = [];
        foreach ($this->modules as $path => $module) {
            $source = $this->original($path);
            if ($source === null || $source === '') continue;
            $block = '<script>'.$source.'</script>';
            if (!str_contains($html, $block)) continue;
            $merged = $this->assemble($path, $source);
            if ($merged !== $source) $replace[$block] = '<script>'.$merged.'</script>';
        }
        return $replace ? strtr($html, $replace) : $html;
    }
};
