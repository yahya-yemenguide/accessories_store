// Shared by the storefront, cart and order history. Plain numeric keys are V17 cart lines.
window.dkProductOptions = (() => {
    const sizes = ['6', '7', '8'];
    const digits = new Intl.NumberFormat('ar-EG');
    function readLine(key) {
        const [id, size, ...extra] = String(key).split(':');
        if (!/^[1-7]$/.test(id) || extra.length) return null;
        if (size === undefined) return {id, size: '', label: ''};
        if (id !== '6' || !sizes.includes(size)) return null;
        return {id, size, label: 'مقاس ' + digits.format(Number(size))};
    }
    function chooseOptions(id) {
        if (String(id) !== '6') return false;
        const base = document.body.dataset.catalogUrl.replace(/\/$/, '');
        location.assign(base + '/6');
        return true;
    }
    return {readLine, chooseOptions};
})();

(()=>{'use strict';function ready(){function read(){try{return JSON.parse(sessionStorage.getItem('dk-account-preview'))||{}}catch{return {}}}function paint(){const p=read();document.querySelectorAll('[data-dk-avatar]').forEach(el=>{el.replaceChildren();if(typeof p.photo==='string'&&/^data:image\/(png|jpeg|webp);base64,/.test(p.photo)){const img=document.createElement('img');img.src=p.photo;img.alt='';el.append(img)}else if(p.name){el.textContent=Array.from(p.name.trim())[0]||''}else{const i=document.createElement('i');i.className='bi bi-person';i.setAttribute('aria-hidden','true');el.append(i)}});document.querySelectorAll('[data-dk-name]').forEach(el=>el.textContent=p.name||'حسابي الشخصي');let bag={};try{bag=JSON.parse(localStorage.getItem('dkc-bag'))||{}}catch{}document.querySelectorAll('[data-dk-count],.cart-btn .badge-dot').forEach(el=>el.textContent=Object.values(bag).reduce((n,v)=>n+Math.max(0,Number(v)||0),0))}paint();addEventListener('pageshow',paint);addEventListener('storage',paint);addEventListener('dk:profile-updated',paint);addEventListener('dk:bag-updated',paint);}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready()})();
