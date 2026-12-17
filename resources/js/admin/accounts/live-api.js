/* DK_ADMIN_STAGE2: live server state, no demo persistence. */
(()=>{
const root=document.getElementById('dkCustomers')||document.getElementById('dap');if(!root)return;
const api=root.dataset.api;
async function request(path,method='GET',data){
 const token=document.querySelector('meta[name="csrf-token"]');const res=await fetch(api+'/'+path,{method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token?.content||'',...(data!==undefined&&!(data instanceof FormData)?{'Content-Type':'application/json'}:{})},...(data!==undefined?{body:data instanceof FormData?data:JSON.stringify(data)}:{})});
 let v={};try{v=await res.json()}catch{}if(!res.ok){const errors=Object.values(v.errors||{}).flat();throw Error(res.status===401||res.status===419?'انتهت الجلسة؛ حدّث الصفحة ثم سجّل الدخول.':res.status===403?'لا تملك صلاحية هذه العملية.':errors.length?errors.join(' — '):res.status>=500?'تعذر إتمام العملية؛ راجع سجل الخادم.':v.message||'تعذر إتمام العملية.')}
 if(v.csrf_token&&token)token.content=v.csrf_token;return v;
}
async function all(path){let result=await request(path+'?page=1');const list=[...result.items];for(let i=2;i<=result.pages;i++){const page=await request(path+'?page='+i);list.push(...page.items)}return {...result,items:list}}
window.DKAccountsLive={request,all};
window.DKRolePreview??={roles:[],groups:[]};
})();
