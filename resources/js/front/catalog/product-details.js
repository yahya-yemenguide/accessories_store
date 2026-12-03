(()=>{'use strict';const root=document.getElementById('dkDetails');if(!root)return;const id=root.dataset.id,price=Number(root.dataset.price),money=n=>n.toLocaleString('ar-YE')+' ر.ي',qtyEl=root.querySelector('#dkdQty'),favBtn=root.querySelector('[data-favorite]'),lightbox=root.querySelector('#dkdLightbox'),toast=root.querySelector('.dkd-toast');let qty=1,timer;function load(key,fallback){try{return JSON.parse(localStorage.getItem(key))??fallback}catch{return fallback}}function save(key,value){try{localStorage.setItem(key,JSON.stringify(value));return true}catch{return false}}function favorites(){const a=load('dkc-favorites',[]);return Array.isArray(a)?a.map(String):[]}function bag(){const b=load('dkc-bag',{});return b&&typeof b==='object'&&!Array.isArray(b)?b:{}}function render(){qtyEl.textContent=qty;root.querySelectorAll('[data-total]').forEach(x=>x.textContent=money(price*qty));const on=favorites().includes(id);favBtn.setAttribute('aria-pressed',String(on));favBtn.setAttribute('aria-label',on?'إزالة من المفضلة':'إضافة للمفضلة');favBtn.querySelector('i').className=on?'bi bi-heart-fill':'bi bi-heart';const total=Object.values(bag()).reduce((n,v)=>n+(Number(v)||0),0);document.querySelectorAll('#siteHeader .cart-btn .badge-dot').forEach(b=>{b.textContent=total;b.setAttribute('aria-label',total+' عناصر')})}function notify(t){toast.textContent=t;toast.hidden=false;clearTimeout(timer);timer=setTimeout(()=>toast.hidden=true,3000)}root.addEventListener('click',async e=>{const b=e.target.closest('button');if(!b)return;if(b.hasAttribute('data-qty')){qty=Math.min(99,Math.max(1,qty+Number(b.dataset.qty)));render()}else if(b.hasAttribute('data-zoom')){if(!lightbox.open)lightbox.showModal()}else if(b.hasAttribute('data-favorite')){let a=favorites();a=a.includes(id)?a.filter(x=>x!==id):[...a,id];if(!save('dkc-favorites',a)){notify('تعذر حفظ المفضلة في المتصفح');return}render();notify(a.includes(id)?'أضيفت القطعة للمفضلة':'أزيلت القطعة من المفضلة')}else if(b.hasAttribute('data-buy')){const options=root.querySelector('[data-sizes]');
const selected=options?.querySelector('input:checked');
if(options&&!selected){
    options.querySelector('input').focus();
    notify('اختاري مقاس الخاتم أولًا');
    return;
}
const key=selected?id+':'+selected.value:id;
if(!window.dkProductOptions.readLine(key))return;
let a=bag();
if((Number(a[key])||0)+qty>99){notify('الحد الأقصى ٩٩ قطعة لكل اختيار');return;}
a[key]=(Number(a[key])||0)+qty;if(!save('dkc-bag',a)){notify('تعذر حفظ الحقيبة في المتصفح');return}render();notify('أضيفت القطعة إلى حقيبتكِ')}else if(b.hasAttribute('data-share')){try{if(navigator.share)await navigator.share({title:document.title,url:location.href});else if(navigator.clipboard){await navigator.clipboard.writeText(location.href);notify('تم نسخ رابط المنتج')}else notify('يمكن نسخ الرابط من شريط العنوان')}catch(e){if(e.name!=='AbortError')notify('يمكن نسخ الرابط من شريط العنوان')}}});lightbox.addEventListener('click',e=>{if(e.target===lightbox)lightbox.close()});window.addEventListener('storage',render);render();})();

(()=>{const root=document.querySelector('.yg-reviews');if(!root)return;const $=s=>root.querySelector(s),panel=$('#smartReviewsContainer'),list=$('.reviews-list'),input=$('.review-text-input'),key='dkd-yg-v1-'+document.querySelector('#dkDetails').dataset.id;let items=[{id:'a',name:'سارة محمد',stars:5,text:'القطعة جميلة جدًا والتغليف أنيق 😍',likes:12},{id:'b',name:'ريم أحمد',parent:'a',text:'كيف اللون على الطبيعة؟',likes:2},{id:'c',name:'سارة محمد',parent:'b',text:'@ريم أحمد اللون جميل جدًا ❤️',likes:1},{id:'d',name:'نور علي',stars:4,text:'حبيتها كثير، شكراً لكم ✨',likes:5},{id:'e',name:'هدى صالح',stars:3,text:'جميلة ولكن توقعت حجمًا أكبر.',likes:1},{id:'f',name:'مريم حسن',stars:5,text:'تجربة جميلة، أنصح بها 💕',likes:8,photo:document.querySelector('.dkd-photo img').src},{id:'g',name:'ليان علي',stars:2,text:'كنت أتوقع تصميماً مختلفاً.',likes:0}];try{items=JSON.parse(localStorage.getItem(key))||items}catch{}let filter='all',rating=0,parent=null,edit=null,photo='',expanded=new Set(),mobile=matchMedia('(max-width:767px)'),scroll=0;const node=(tag,cls,t)=>{const e=document.createElement(tag);e.className=cls||'';if(t!=null)e.textContent=t;return e},btn=(t,fn,cls)=>{const b=node('button',cls,t);b.type='button';b.onclick=fn;return b},save=()=>{try{localStorage.setItem(key,JSON.stringify(items));return true}catch{panel.querySelector('[data-error]').textContent='تعذر الحفظ المحلي';return false}},stars=n=>'★'.repeat(n)+'☆'.repeat(5-n);function toggle(open){if(open===!panel.hidden)return;panel.hidden=!open;$('[data-toggle]').setAttribute('aria-expanded',open);if(open&&mobile.matches){scroll=window.scrollY;document.body.append(panel);document.body.style.overflow='hidden'}else if(!open&&panel.parentNode===document.body){root.append(panel);document.body.style.overflow='';window.scrollTo(0,scroll)} } // panel remains in root for query selectors via portal-safe lookup below
function render(){const rs=items.filter(x=>!x.parent),avg=rs.length?rs.reduce((s,x)=>s+x.stars,0)/rs.length:0;root.querySelector('[data-average]').textContent=avg.toFixed(1);root.querySelector('[data-stars]').textContent=stars(Math.round(avg));root.querySelector('[data-count]').textContent=rs.length+' تقييم';root.querySelector('[data-experiences]').textContent='بناءً على '+rs.length+' تجربة';panel.querySelector('[data-mobile-count]').textContent=rs.length+' تقييم';document.querySelector('[data-review-label]').textContent=avg.toFixed(1)+' · '+rs.length+' تقييم';const bars=root.querySelector('[data-bars]');bars.replaceChildren();for(let i=5;i>=1;i--){let n=rs.filter(x=>x.stars===i).length,r=node('div','rating-progress-row'),track=node('div','rating-progress-track'),fill=node('span');fill.style.width=(rs.length?n/rs.length*100:0)+'%';track.append(fill);r.append(node('span','',i),track,node('small','',n));bars.append(r)}list.replaceChildren();function comment(x,depth){let a=node('article','insta-comment-block '+(depth?'review-node-reply':'')),layout=node('div','review-node-layout'),content=node('div','review-node-content'),head=node('div','review-node-head'),main=node('div','review-node-main'),user=node('div','review-node-user-row');user.append(node('strong','review-node-user',x.name));if(x.stars)user.append(node('span','review-node-stars',stars(x.stars)));main.append(user,node('p','review-node-text',x.text));if(x.photo){let im=node('img','yg-attached');im.src=x.photo;im.alt='صورة تجريبية مرفقة';im.onclick=()=>{let lb=document.querySelector('#dkdLightbox'),img=lb.querySelector('img'),old=img.src;img.src=x.photo;lb.addEventListener('close',()=>img.src=old,{once:true});lb.showModal()};main.append(im)}head.append(main,btn((x.liked?'♥':'♡')+' '+(x.likes||0),()=>{x.liked=!x.liked;x.likes=(x.likes||0)+(x.liked?1:-1);save();render()},'review-like-button'));let meta=node('div','review-node-meta');meta.append(node('span','','الآن'),btn('رد',()=>prepare(x)));if(x.own)meta.append(btn('تعديل',()=>prepare(null,x)),btn('حذف',()=>{if(confirm('حذف التعليق؟')){const ids=new Set([x.id]);let before;do{before=ids.size;items.forEach(y=>{if(ids.has(y.parent))ids.add(y.id)})}while(ids.size!==before);items=items.filter(y=>!ids.has(y.id));save();render()}}));content.append(head,meta);let children=items.filter(y=>y.parent===x.id);if(children.length){content.append(btn((expanded.has(x.id)?'إخفاء':'عرض')+' '+children.length+' من الردود',()=>{expanded.has(x.id)?expanded.delete(x.id):expanded.add(x.id);render()},'insta-toggle-replies'));if(expanded.has(x.id))children.forEach(y=>content.append(comment(y,depth+1)))}layout.append(node('span','insta-avatar-initial',x.name[0]),content);a.append(layout);return a}let selected=rs.filter(x=>filter==='all'||(filter==='positive'?x.stars>=4:filter==='negative'?x.stars<=2:x.stars===+filter));selected.forEach(x=>list.append(comment(x,0)));if(!selected.length)list.append(node('p','reviews-empty-message','لا توجد مراجعات تطابق هذا الفلتر'))}function q(s){return panel.querySelector(s)}function setRating(n){rating=n;panel.querySelectorAll('[data-star]').forEach(b=>b.textContent=+b.dataset.star<=n?'★':'☆')}function prepare(p=null,e=null){parent=p||items.find(x=>x.id===e?.parent)||null;edit=e;photo=e?.photo||'';input.value=e?.text||(parent?'@'+parent.name+' ':'');q('[data-indicator]').textContent=e?'تعديل المشاركة':parent?'الرد على '+parent.name:'ما هو تقييمك للقطعة؟';q('.rating-stars').hidden=!!parent;q('[data-cancel]').hidden=!parent&&!e;setRating(e?.stars||0);preview();if(p||e)input.focus()}function preview(){q('[data-preview]').replaceChildren();if(photo){let im=node('img','yg-attached');im.src=photo;q('[data-preview]').append(im,btn('×',()=>{photo='';preview()}))}}root.querySelector('[data-toggle]').onclick=()=>toggle(panel.hidden);panel.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>toggle(false));document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden)toggle(false)});panel.querySelectorAll('[data-filter]').forEach(b=>b.onclick=()=>{filter=b.dataset.filter;panel.querySelectorAll('[data-filter]').forEach(c=>c.classList.toggle('active',c===b));render()});panel.querySelectorAll('[data-star]').forEach(b=>b.onclick=()=>setRating(+b.dataset.star));q('[data-cancel]').onclick=()=>prepare();q('[data-photo]').onclick=()=>q('[data-file]').click();q('[data-file]').onchange=()=>{let f=q('[data-file]').files[0];if(!f)return;if(f.size>1500000||!/^image\/(jpeg|png|webp)$/.test(f.type)){q('[data-error]').textContent='اختاري صورة JPG أو PNG أو WebP أقل من 1.5MB';return}let reader=new FileReader();reader.onload=()=>{photo=reader.result;preview()};reader.readAsDataURL(f);q('[data-file]').value=''};const menu=q('.review-emoji-menu');q('[data-emoji]').onclick=()=>menu.hidden=!menu.hidden;function insert(v){let a=input.selectionStart,b=input.selectionEnd;input.setRangeText(v,a,b,'end');input.focus();menu.hidden=true}q('emoji-picker').addEventListener('emoji-click',e=>insert(e.detail.unicode));for(const v of ['😀','😍','🥰','😂','❤️','✨','💕','👍','🌹','💎','😊','🤍','👏','🤩','😢','🔥','🙏','🎁'])q('[data-fallback]').append(btn(v,()=>insert(v)));q('[data-publish]').onclick=()=>{let text=input.value.trim();if(!text||(!parent&&!rating)){q('[data-error]').textContent='اكتبي تعليقك واختاري النجوم للتقييم';return}let entry={id:edit?.id||Date.now().toString(),name:edit?.name||'أنتِ (تجريبي)',parent:parent?.id,stars:parent?0:rating,text,photo,own:true,likes:edit?.likes||0};items=edit?items.map(x=>x.id===entry.id?entry:x):[entry,...items];for(let p=parent;p;p=items.find(y=>y.id===p.parent))expanded.add(p.id);save();q('[data-error]').textContent='';filter='all';panel.querySelectorAll('[data-filter]').forEach(b=>b.classList.toggle('active',b.dataset.filter==='all'));prepare();render()};input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();q('[data-publish]').click()}});mobile.addEventListener('change',()=>{if(!panel.hidden)toggle(false)});render()})();

(() => {
    const root = document.querySelector('#dkDetails');
    if (!root) return;
    const buy = root.querySelector('[data-buy]');
    const stock = root.querySelector('[data-stock]');
    const sizes = root.querySelector('[data-sizes]');
    function updateSize() {
        const selected = sizes?.querySelector('input:checked');
        const soldOut = selected && !window.dkProductOptions.readLine(root.dataset.id + ':' + selected.value);
        buy.disabled = Boolean(soldOut);
        root.querySelectorAll('[data-qty]').forEach(button => button.disabled = Boolean(soldOut));
        stock.textContent = soldOut ? 'نفدت كمية هذا المقاس في المعاينة' : 'متاحة للطلب التجريبي';
    }
    sizes?.addEventListener('change', updateSize);
    window.addEventListener('pageshow', updateSize);
    updateSize();

    const thumbs = [...root.querySelectorAll('[data-gallery-src]')];
    const photo = root.querySelector('.dkd-photo');
    const mainImage = photo.querySelector('img');
    const zoom = root.querySelector('#dkdLightbox');
    let current = 0;
    function select(index) {
        current = (index + thumbs.length) % thumbs.length;
        const selected = thumbs[current];
        mainImage.src = selected.dataset.gallerySrc;
        mainImage.alt = root.querySelector('h1').textContent + ' · ' + selected.textContent.trim();
        photo.classList.toggle('is-detail', selected.dataset.detail === '1');
        thumbs.forEach((button, i) => button.setAttribute('aria-pressed', String(i === current)));
    }
    thumbs.forEach((button, index) => button.addEventListener('click', () => select(index)));
    photo.addEventListener('click', () => {
        const image = zoom.querySelector('img');
        image.src = mainImage.src;
        image.alt = mainImage.alt;
        zoom.classList.toggle('is-detail', photo.classList.contains('is-detail'));
    });
    zoom.addEventListener('close', () => zoom.classList.remove('is-detail'));
    if (thumbs.length > 1) {
        let start;
        let swiped = false;
        photo.addEventListener('pointerdown', event => {
            start = {x: event.clientX, y: event.clientY};
            swiped = false;
            photo.setPointerCapture(event.pointerId);
        });
        photo.addEventListener('pointercancel', () => { start = null; });
        photo.addEventListener('pointerup', event => {
            if (!start) return;
            const dx = event.clientX - start.x;
            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(event.clientY - start.y)) {
                select(current + (dx > 0 ? 1 : -1));
                swiped = true;
            }
            start = null;
        });
        photo.addEventListener('click', event => {
            if (!swiped) return;
            swiped = false;
            event.stopImmediatePropagation();
        }, true);
    }

    const key = 'dk-product-questions-' + root.dataset.id;
    const form = root.querySelector('[data-question-form]');
    const list = root.querySelector('[data-questions]');
    const status = root.querySelector('[data-question-status]');
    const input = form.querySelector('textarea');
    function readQuestions() {
        try {
            const saved = JSON.parse(localStorage.getItem(key));
            return Array.isArray(saved) ? saved.filter(text => typeof text === 'string') : [];
        } catch { return []; }
    }
    function render() {
        list.replaceChildren();
        for (const text of readQuestions()) {
            const row = document.createElement('article');
            const question = document.createElement('p');
            const badge = document.createElement('small');
            question.textContent = text;
            badge.textContent = 'بانتظار الردّ';
            row.append(question, badge);
            list.append(row);
        }
    }
    input.addEventListener('input', () => input.setCustomValidity(''));
    form.addEventListener('submit', event => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text) {
            input.setCustomValidity('اكتبي سؤالكِ أولًا');
            input.reportValidity();
            return;
        }
        try {
            localStorage.setItem(key, JSON.stringify([text, ...readQuestions()]));
            input.value = '';
            render();
            status.textContent = 'حُفظ سؤالكِ في هذه المعاينة.';
        } catch { status.textContent = 'تعذّر حفظ السؤال في هذا المتصفح.'; }
    });
    window.addEventListener('storage', event => { if (event.key === key) render(); });
    render();
})();
