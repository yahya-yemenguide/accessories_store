window.DarMarketing={async request(path,method='GET',data){
const root=document.getElementById('dkMarketing');
const response=await fetch(root.dataset.api+'/'+path,{method,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(data===undefined?{}:{body:JSON.stringify(data)})});
const result=await response.json().catch(()=>({}));if(!response.ok)throw Error(Object.values(result.errors||{}).flat()[0]||result.message||'تعذر الاتصال بالخادم.');return result;
}};
