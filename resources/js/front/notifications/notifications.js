(()=>{'use strict';
function init(){
 const roots=[...document.querySelectorAll('[data-dkn]')];if(!roots.length)return;
 const panel=document.querySelector('#dknQuick'),btn=document.querySelector('.dkn-trigger');
 const csrf=()=>document.querySelector('meta[name=csrf-token]')?.content||'';
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const num=v=>window.DarDisplay?.number(v,0)??String(v);
 const states=new Map(roots.map(r=>[r,{page:1,pages:1,filter:'all',rows:[],unread:0,seq:0}]));
 let marking=false;
 function badge(unread){const b=btn?.querySelector('.dkn-count');if(b){b.hidden=!unread;b.textContent=unread>99?num(99)+'+':num(unread)}}
 function when(v){if(!v)return '';const d=new Date(String(v).replace(' ','T'));return Number.isNaN(d.getTime())?String(v):new Intl.DateTimeFormat('ar-YE',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Aden'}).format(d)}
 function render(root){const s=states.get(root),list=root.querySelector('[data-dkn-list]'),quick=root.dataset.dkn==='quick';root.querySelector('[data-dkn-total]').textContent=s.unread?num(s.unread)+' جديدة':'';
  const rows=quick?s.rows.slice(0,6):s.rows;
  list.innerHTML=rows.map(n=>{const cat=n.data?.category;
   const [href,icon]=cat==='offers'?[root.dataset.offers,'tag']:cat==='newProducts'?[root.dataset.products,'gem']:cat==='messages'?[root.dataset.chat,'chat-dots']:[root.dataset.orders,'box-seam'];
   const url=new URL(href,location.href);if(cat==='orders'&&n.data?.order_number)url.searchParams.set('q',String(n.data.order_number));
   return '<article class="dkn-row '+(!n.read?'is-new':'')+'"><a class="dkn-item" href="'+esc(url.href)+'" '+(!n.read?'data-notice-link="'+esc(n.id)+'"':'')+'><span class="dkn-medal" aria-hidden="true"><i class="bi bi-'+icon+'"></i></span><span class="dkn-text"><strong>'+esc(n.data?.title||'إشعار')+'</strong><span>'+esc(n.data?.body)+'</span><time>'+esc(when(n.created))+'</time></span>'+(!n.read?'<span class="dkn-dot" aria-label="غير مقروء"></span>':'')+'</a>'+(!n.read?'<button type="button" class="dkn-mark" data-read="'+esc(n.id)+'" aria-label="تحديد كمقروء" title="تحديد كمقروء"><i class="bi bi-check2"></i></button>':'')+'</article>'
  }).join('')||'<div class="dkn-empty"><i class="bi bi-bell" aria-hidden="true"></i> لا توجد إشعارات</div>';
  if(!quick&&s.pages>1)list.insertAdjacentHTML('beforeend','<div><button type="button" data-page="'+(s.page-1)+'" '+(s.page<=1?'disabled':'')+'>السابق</button> '+num(s.page)+' / '+num(s.pages)+' <button type="button" data-page="'+(s.page+1)+'" '+(s.page>=s.pages?'disabled':'')+'>التالي</button></div>');
 }
 async function load(root){const s=states.get(root),id=++s.seq;try{const u=new URL(root.dataset.api,location.href);u.searchParams.set('page',s.page);u.searchParams.set('filter',s.filter);if(root.dataset.dkn==='quick')u.searchParams.set('preview','1');const res=await fetch(u,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});if(!res.ok)throw Error();const d=await res.json();if(id!==s.seq)return;
  s.pages=d.pages;if(s.page>s.pages){s.page=Math.max(1,s.pages);return load(root)}s.rows=d.items;s.unread=d.unread;badge(d.unread);root.querySelector('[data-dkn-status]').textContent='';render(root);
 }catch{if(id===s.seq)root.querySelector('[data-dkn-status]').textContent='تعذر تحميل الإشعارات.'}}
 async function mark(root,payload,refresh=true){if(marking)return false;marking=true;try{const r=await fetch(root.dataset.mark,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf()},credentials:'same-origin',body:JSON.stringify(payload),keepalive:!refresh});if(!r.ok)throw Error();if(refresh)await Promise.all(roots.map(load));return true}catch{root.querySelector('[data-dkn-status]').textContent='تعذر تحديث الإشعارات.';return false}finally{marking=false}}
 function position(){if(!btn||!panel||panel.hidden)return;const r=btn.getBoundingClientRect(),w=Math.min(330,innerWidth-24),left=Math.max(12,Math.min(r.left+r.width/2-w/2,innerWidth-w-12)),top=Math.max(8,r.bottom+12);
 panel.style.setProperty('--dkn-left',left+'px');panel.style.setProperty('--dkn-top',top+'px');panel.style.setProperty('--dkn-height',Math.max(100,(window.visualViewport?.height||innerHeight)-top-12)+'px')}
 function close(focus=false){if(!panel)return;if(panel.open)panel.close();panel.hidden=true;btn?.setAttribute('aria-expanded','false');if(focus)btn?.focus({preventScroll:true})}
 function open(){if(!panel||!btn)return;panel.hidden=false;position();if(!panel.open)panel.show();btn.setAttribute('aria-expanded','true');const root=roots.find(r=>r.dataset.dkn==='quick');if(root)load(root)}
 if(panel)document.body.append(panel);
 roots.forEach(root=>{root.addEventListener('click',e=>{const link=e.target.closest('[data-notice-link]');if(link&&!e.ctrlKey&&!e.metaKey&&!e.shiftKey&&e.button===0){e.preventDefault();const href=link.href;mark(root,{id:link.dataset.noticeLink},false).finally(()=>location.assign(href));return}
 const b=e.target.closest('button');if(!b)return;const s=states.get(root);if(b.hasAttribute('data-dkn-close'))close(true);if(b.hasAttribute('data-dkn-all'))mark(root,{all:true});if(b.dataset.read)mark(root,{id:b.dataset.read});if(b.dataset.page){s.page=+b.dataset.page;load(root)}if(b.dataset.dknFilter){root.querySelectorAll('[data-dkn-filter]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));s.filter=b.dataset.dknFilter;s.page=1;load(root)}});load(root)});
 btn?.addEventListener('click',()=>{if(panel?.open)close(true);else open()});
 panel?.addEventListener('close',()=>{if(!panel.open){panel.hidden=true;btn?.setAttribute('aria-expanded','false')}});
 document.addEventListener('pointerdown',e=>{if(panel?.open&&!panel.contains(e.target)&&!btn?.contains(e.target))close()});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&panel?.open){e.preventDefault();close(true)}});
 addEventListener('resize',position);addEventListener('scroll',position,true);window.visualViewport?.addEventListener('resize',position);
 const refresh=()=>{if(!document.hidden)roots.filter(r=>r.isConnected).forEach(load)};
 addEventListener('pageshow',refresh);document.addEventListener('visibilitychange',refresh);document.addEventListener('dk:chat-read',refresh);setInterval(refresh,20000);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
