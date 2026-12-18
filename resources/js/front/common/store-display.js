(()=>{'use strict';
 const config=window.DarDisplayConfig||{}, rates=config.rates||{}, base=config.base==='south'?'south':'north', canonical=base==='south'?'YER-ADE':'YER-SAN';
 const prefs=()=>({...config,...(window.DarCustomerPreferences||{})});
 function number(value,precision=2){const n=Number(value);if(!Number.isFinite(n))return '—';return new Intl.NumberFormat('ar-YE',{numberingSystem:prefs().digits==='latn'?'latn':'arab',maximumFractionDigits:precision}).format(n)}
 const rate=k=>Number.isFinite(rates[k])&&rates[k]>0?rates[k]:null;
 function quote(value){const n=Number(value),c=prefs().currency||canonical;let factor=null,label='ر.ي';
  if(c===canonical)factor=1;
  else if(c==='USD'||c==='SAR'){const r=rate(base+(c==='USD'?'Usd':'Sar'));if(r)factor=1/r;label=c==='USD'?'USD':'ر.س'}
  else if(c==='YER-ADE'||c==='YER-SAN'){const target=c==='YER-ADE'?'south':'north',a=rate(base+'Usd'),b=rate(target+'Usd');if(a&&b)factor=b/a;label=target==='south'?'ر.ي (عدن)':'ر.ي (صنعاء)'}
  const available=factor!==null;
  return {value:available?n*factor:n,label:available?label:'ر.ي',converted:available&&c!==canonical,available};
 }
 function money(value,original=false){if(original)return number(value)+' ر.ي';const q=quote(value);return (q.converted?'≈ ':'')+number(q.value)+' '+q.label}
 // Explicit price elements only. Do not rewrite identifiers, form values, raw prices, or payment references.
 function render(){document.querySelectorAll('[data-dar-money]').forEach(el=>{
   const q=quote(el.dataset.darMoney),original=el.hasAttribute('data-dar-original'),omit=el.hasAttribute('data-dar-no-unit');
   const n=original?Number(el.dataset.darMoney):q.value, prefix=!original&&q.converted?'≈ ':'';
   const unit=original?'ر.ي':q.label;
   const child=el.querySelector(':scope > small[data-dar-unit]');
   const text=prefix+number(n);
   if(child){const value=el.querySelector(':scope > [data-dar-value]');if(value)value.textContent=text;else if(el.firstChild&&el.firstChild.nodeType===3)el.firstChild.nodeValue=text+' ';else el.prepend(document.createTextNode(text+' '));child.textContent=unit}
   else el.textContent=text+(omit?'':' '+unit);
 });
 document.querySelectorAll('[data-dar-cart-note]').forEach(el=>{const q=quote(1);el.hidden=q.available&&!q.converted;el.textContent=q.available?'الأسعار تقريبية؛ الدفع بالريال اليمني.':'سعر التحويل غير متاح؛ الأسعار بالريال اليمني.'});
 document.querySelectorAll('[data-dar-currency-note]').forEach(el=>{const q=quote(1);el.textContent=!q.available?'سعر التحويل غير متاح؛ تُعرض الأسعار بالريال اليمني.':'التحويل للعرض فقط؛ تُحسب قيمة الدفع بالريال اليمني.'});
 }
 window.DarDisplay={number,money,original:value=>money(value,true),quote,render};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',render);else render();
 window.addEventListener('dar:preferences',render);
})();
