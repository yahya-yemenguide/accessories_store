window.dkProductOptions={chooseOptions(id){if(!/^\d+$/.test(String(id)))return false;location.assign(document.body.dataset.catalogUrl.replace(/\/$/,'')+'/'+id);return true},readLine(){return null}};

addEventListener('pageshow',e=>{if(e.persisted)location.reload()});

if(document.querySelector('#siteHeader')?.dataset.dkCustomer==='0'){try{for(let i=sessionStorage.length-1;i>=0;i--){const k=sessionStorage.key(i);if(k?.startsWith('dk-checkout-v3:'))sessionStorage.removeItem(k)}}catch{}}
