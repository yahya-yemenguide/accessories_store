(()=>{'use strict';
function init(){
 const roots=[...document.querySelectorAll('[data-dkn]')];if(!roots.length)return;
 const dialog=document.querySelector('#dknQuick'),btn=document.querySelector('.dkn-trigger');
 const csrf=document.querySelector('meta[name=csrf-token]')?.content,esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const num=v=>window.DarDisplay?.number(v,0)??String(v);
 const states=new Map(roots.map(r=>[r,{page:1,pages:1,filter:'all',rows:[],unread:0,seq:0}]));
 function badge(unread){const b=btn?.querySelector('.dkn-count');if(b){b.hidden=!unread;b.textContent=unread>99?num(99)+'+':num(unread)}}
 function render(root){const s=states.get(root),list=root.querySelector('[data-dkn-list]');root.querySelector('[data-dkn-total]').textContent=s.unread?num(s.unread)+' جديدة':'';
  list.innerHTML=s.rows.map(n=>{const cat=n.data?.category;
   const [href,label]=cat==='offers'?[root.dataset.offers,'عرض العروض']:cat==='newProducts'?[root.dataset.products,'عرض المنتجات']:cat==='messages'?[root.dataset.chat,'عرض المحادثات']:[root.dataset.orders,'عرض الطلبات'];
   return '<article class="dkn-item '+(!n.read?'is-unread':'')+'"><span class="dkn-icon"><i class="bi bi-bell"></i></span><div><strong>'+esc(n.data?.title||'إشعار')+'</strong><p>'+esc(n.data?.body)+'</p><small>'+esc(n.created)+'</small><a href="'+esc(href)+'">'+label+'</a> '+(!n.read?'<button class="dkn-mark" data-read="'+esc(n.id)+'">تمت القراءة</button>':'')+'</div></article>'
  }).join('')||'<div class="dkn-empty">لا توجد إشعارات</div>';
  if(root.dataset.dkn==='full'&&s.pages>1)list.insertAdjacentHTML('beforeend','<div><button data-page="'+(s.page-1)+'" '+(s.page<=1?'disabled':'')+'>السابق</button> '+num(s.page)+' / '+num(s.pages)+' <button data-page="'+(s.page+1)+'" '+(s.page>=s.pages?'disabled':'')+'>التالي</button></div>');
 }
 async function load(root){const s=states.get(root),id=++s.seq;try{const u=new URL(root.dataset.api,location.href);u.searchParams.set('page',s.page);u.searchParams.set('filter',s.filter);const res=await fetch(u,{headers:{Accept:'application/json'},cache:'no-store'});if(!res.ok)throw Error();const d=await res.json();if(id!==s.seq)return;
  s.pages=d.pages;if(s.page>s.pages){s.page=Math.max(1,s.pages);return load(root)}s.rows=d.items;s.unread=d.unread;badge(d.unread);root.querySelector('[data-dkn-status]').textContent='';render(root)
 }catch{if(id===s.seq)root.querySelector('[data-dkn-status]').textContent='تعذر تحميل الإشعارات.'}}
 async function mark(root,payload){try{const r=await fetch(root.dataset.mark,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(payload)});if(!r.ok)throw Error();await Promise.all(roots.map(load))}catch{root.querySelector('[data-dkn-status]').textContent='تعذر تحديث الإشعارات.'}}
 roots.forEach(root=>{root.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const s=states.get(root);if(b.hasAttribute('data-dkn-close'))dialog?.close();if(b.hasAttribute('data-dkn-all'))mark(root,{all:true});if(b.dataset.read)mark(root,{id:b.dataset.read});if(b.dataset.page){s.page=+b.dataset.page;load(root)}if(b.dataset.dknFilter){root.querySelectorAll('[data-dkn-filter]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));s.filter=b.dataset.dknFilter;s.page=1;load(root)}});load(root)});
 btn?.addEventListener('click',()=>{dialog?.showModal();btn.setAttribute('aria-expanded','true');roots.filter(r=>r.dataset.dkn==='quick').forEach(load)});
 dialog?.addEventListener('close',()=>btn?.setAttribute('aria-expanded','false'));
 const refresh=()=>{if(!document.hidden)roots.filter(r=>r.isConnected).forEach(load)};
 addEventListener('pageshow',refresh);document.addEventListener('visibilitychange',refresh);
 document.addEventListener('dk:chat-read',refresh);
 setInterval(refresh,30000);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
