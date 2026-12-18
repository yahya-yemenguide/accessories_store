(()=>{'use strict';
 const root=document.querySelector('#dkdReviews[data-community]');if(!root)return;
 const $=s=>root.querySelector(s),panel=$('#smartReviewsContainer'),toggle=$('[data-toggle]'),q=s=>panel.querySelector(s),
 list=q('.reviews-list'),input=q('.review-text-input'),editor=q('[data-review-editor]'),guest=q('[data-login-prompt]');
 const product=Number(root.dataset.productId),base='products/'+product+'/reviews',action='customer/products/'+product+'/reviews/action';
 const mobile=matchMedia('(max-width:767px)'),notice=q('[data-review-notice]'),error=q('[data-error]');
 const node=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 const button=(text,fn,cls)=>{const b=node('button',cls,text);b.type='button';b.addEventListener('click',fn);return b;};
 const num=(v,p=0)=>window.DarDisplay?.number(v,p)??String(v);
 const stars=n=>'★'.repeat(Math.max(0,Math.min(5,Number(n)||0)))+'☆'.repeat(5-Math.max(0,Math.min(5,Number(n)||0)));
 let filter='all',page=1,pages=1,rows=[],permission={signed:false,canReview:false,message:''},opened=false,loaded=false,
 seq=0,busy=false,mode='create',rating=0,target=null,photo='',keepImage=false,photoVersion=0,photoLoading=false,
 previousOverflow='',scroll=0,lastFocus=null;
 const resultCache=new Map();
 const status=(message,isError=false)=>{(isError?error:notice).textContent=message||'';if(isError)notice.textContent='';else error.textContent='';};
 async function get(parent=null,p=1){const params=new URLSearchParams({filter,page:String(p)});if(parent)params.set('parent',parent);return DarLive.get(base+'?'+params.toString());}
 function summary(s){
  const count=Number(s.count)||0,average=s.average==null?'—':num(s.average,1);
  $('[data-average]').textContent=average;$('[data-stars]').textContent=stars(Math.round(Number(s.average)||0));
  $('[data-count]').textContent=num(count)+' تقييم';$('[data-experiences]').textContent=count?'بناءً على '+num(count)+' تجربة':'لا توجد تقييمات بعد';
  q('[data-mobile-count]').textContent=num(count)+' تقييم';
  const label=document.querySelector('[data-review-label]');if(label)label.textContent=count?average+' · '+num(count)+' تقييم':'لا توجد تقييمات بعد';
  const bars=$('[data-bars]');bars.replaceChildren();
  for(let n=5;n>=1;n--){const total=Number(s.bars?.[n])||0,r=node('div','rating-progress-row'),track=node('div','rating-progress-track'),fill=node('span');fill.style.width=(count?100*total/count:0)+'%';track.append(fill);r.append(node('span','',num(n)),track,node('small','',num(total)));bars.append(r);}
 }
 function portal(){
  if(opened&&mobile.matches&&panel.parentNode!==document.body){scroll=window.scrollY;previousOverflow=document.body.style.overflow;document.body.append(panel);document.body.style.overflow='hidden';panel.setAttribute('role','dialog');panel.setAttribute('aria-modal','true');}
  if((!opened||!mobile.matches)&&panel.parentNode===document.body){root.append(panel);document.body.style.overflow=previousOverflow;panel.removeAttribute('role');panel.removeAttribute('aria-modal');window.scrollTo(0,scroll);}
 }
 function open(value){if(value===opened)return;opened=value;panel.hidden=!value;toggle.setAttribute('aria-expanded',String(value));if(value)lastFocus=document.activeElement;portal();
  if(value){loadRoots();if(mobile.matches)q('.reviews-mobile-header [data-close]').focus({preventScroll:true});}
  else {q('.review-emoji-menu').hidden=true;lastFocus?.focus({preventScroll:true});}
 }
 function login(){status('سجّلي الدخول للمشاركة.',true);guest.hidden=false;guest.querySelector('a')?.focus();}
 function photoPreview(){
  const p=q('[data-preview]');p.replaceChildren();
  if(photo){const im=node('img','yg-attached');im.src=photo;im.alt='الصورة المرفقة';p.append(im,button('×',()=>{photoVersion++;photoLoading=false;photo='';keepImage=false;photoPreview();}));}
 }
 function setRating(n){rating=n;q('.rating-stars').querySelectorAll('[data-star]').forEach(b=>{const active=Number(b.dataset.star)<=n;b.textContent=active?'★':'☆';b.setAttribute('aria-pressed',String(active));});}
 function paintEditor(){
  guest.hidden=permission.signed;editor.hidden=!permission.signed||(mode==='create'&&!permission.canReview);
  const isRoot=mode==='create'||(mode==='edit'&&target?.stars!=null);
  q('.rating-stars').hidden=!isRoot;
  q('[data-indicator]').textContent=mode==='reply'?'الرد على '+target.name:mode==='edit'?'تعديل المشاركة':'ما هو تقييمكِ للقطعة؟';
  q('[data-cancel]').hidden=mode==='create';
  if(mode==='create'&&permission.message&&!permission.canReview&&!error.textContent&&!notice.textContent)notice.textContent=permission.message;
 }
 function prepare(next='create',item=null){if(!permission.signed&&next!=='create'){login();return;}mode=next;target=item;photoVersion++;photoLoading=false;photo=next==='edit'?(item.photo||''):'';keepImage=!!photo;
  input.value=next==='edit'?item.text:'';setRating(next==='edit'?(item.stars||0):0);status('');paintEditor();photoPreview();if(next!=='create')input.focus();
 }
 function imageDialog(src){const lb=document.getElementById('dkdLightbox');if(!lb||lb.open)return;const im=lb.querySelector('img'),old=im.src;im.src=src;lb.addEventListener('close',()=>{im.src=old;},{once:true});lb.showModal();}
 function comment(item,depth=0){
  const a=node('article','insta-comment-block '+(depth?'review-node-reply':'')),layout=node('div','review-node-layout'),content=node('div','review-node-content'),head=node('div','review-node-head'),main=node('div','review-node-main'),user=node('div','review-node-user-row');
  user.append(node('strong','review-node-user',item.name));if(item.stars)user.append(node('span','review-node-stars',stars(item.stars)));
  main.append(user,node('p','review-node-text',item.text));
  if(item.photo){const im=node('img','yg-attached');im.src=item.photo;im.alt='صورة مرفقة بالتقييم';im.loading='lazy';im.tabIndex=0;im.onclick=()=>imageDialog(item.photo);im.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();imageDialog(item.photo);}};main.append(im);}
  const like=button((item.liked?'♥':'♡')+' '+num(item.likes),async()=>{if(!permission.signed){login();return;}like.disabled=true;try{const r=await DarLive.post(action,{action:item.liked?'unlike':'like',id:Number(item.id)});item.liked=r.liked;item.likes=r.likes;like.textContent=(item.liked?'♥':'♡')+' '+num(item.likes);like.setAttribute('aria-pressed',String(item.liked));}catch(e){status(e.message,true);}finally{like.disabled=false;}},'review-like-button');
  like.setAttribute('aria-label','الإعجاب');like.setAttribute('aria-pressed',String(item.liked));head.append(main);if(!item.pending)head.append(like);
  const meta=node('div','review-node-meta'),date=item.created?new Date(String(item.created).replace(' ','T')):null;
  if(date&&!Number.isNaN(date.getTime()))meta.append(node('span','',date.toLocaleString('ar-YE',{dateStyle:'medium',timeStyle:'short'})));
  if(item.pinned)meta.append(node('span','','مثبّت'));
  if(item.pending)meta.append(node('span','','بانتظار المراجعة — ظاهر لكِ فقط'));
  if(depth<4&&!item.pending)meta.append(button('رد',()=>prepare('reply',item)));
  if(item.own){meta.append(button('تعديل',()=>prepare('edit',item)),button('حذف',async()=>{if(busy||!confirm('حذف مشاركتكِ من التقييمات؟'))return;busy=true;try{const r=await DarLive.post(action,{action:'delete',id:Number(item.id)});resultCache.clear();await loadRoots();prepare();status(r.message);}catch(e){status(e.message,true);}finally{busy=false;}}));}
  content.append(head,meta);
  if(Number(item.replies)>0&&depth<4){
   const children=node('div',''),n=Number(item.replies),replyToggle=button('عرض '+num(n)+' من الردود',async()=>{if(!children.hidden){children.hidden=true;replyToggle.textContent='عرض '+num(n)+' من الردود';replyToggle.setAttribute('aria-expanded','false');return;}children.hidden=false;replyToggle.textContent='إخفاء '+num(n)+' من الردود';replyToggle.setAttribute('aria-expanded','true');if(!children.hasChildNodes())await loadChildren(1);},'insta-toggle-replies');replyToggle.setAttribute('aria-expanded','false');children.hidden=true;
   async function loadChildren(p){replyToggle.disabled=true;try{const key=item.id+':'+p;let r=resultCache.get(key);if(!r){r=await get(item.id,p);resultCache.set(key,r);}children.replaceChildren(...r.items.map(x=>comment(x,depth+1)));if(r.page>1)children.append(button('السابق',()=>loadChildren(p-1),'review-filter-chip'));if(r.page<r.pages)children.append(button('المزيد من الردود',()=>loadChildren(p+1),'review-filter-chip'));}catch(e){children.replaceChildren(node('p','reviews-empty-message',e.message),button('إعادة المحاولة',()=>loadChildren(p),'review-filter-chip'));}finally{replyToggle.disabled=false;}}
   content.append(replyToggle,children);
  }
  layout.append(node('span','insta-avatar-initial',Array.from(item.name||'ع')[0]),content);a.append(layout);return a;
 }
 async function loadRoots(){
  const current=++seq;list.replaceChildren(node('p','reviews-empty-message','جارٍ تحميل التقييمات…'));
  try{const r=await get(null,page);if(current!==seq)return;permission=r.permission;pages=r.pages;rows=r.items;loaded=true;summary(r.summary);
   if(page>pages){page=Math.max(1,pages);return loadRoots();}
   list.replaceChildren(...(r.pending||[]).map(x=>comment(x)),...rows.map(x=>comment(x)));
   if(!rows.length)list.append(node('p','reviews-empty-message',r.summary.count?'لا توجد تقييمات تطابق هذا الفلتر.':'لا توجد تقييمات بعد.'));
   if(page>1)list.append(button('السابق',()=>{page--;loadRoots();},'review-filter-chip'));
   if(page<pages)list.append(button('عرض المزيد',()=>{page++;loadRoots();},'review-filter-chip'));
   paintEditor();
  }catch(e){if(current!==seq)return;list.replaceChildren(node('p','reviews-empty-message','تعذر تحميل التقييمات.'),button('إعادة المحاولة',loadRoots,'review-filter-chip'));status(e.message,true);}
 }
 toggle.onclick=()=>open(!opened);
 document.querySelector('.dkd-review-jump')?.addEventListener('click',()=>open(true));
 panel.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>open(false));mobile.addEventListener('change',portal);
 document.addEventListener('keydown',e=>{
  if(!opened||document.getElementById('dkdLightbox')?.open)return;
  if(e.key==='Escape'){open(false);return;}
  if(e.key==='Tab'&&mobile.matches){
   const focusable=[...panel.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),[tabindex="0"]')].filter(el=>el.getClientRects().length&&el!==q('.reviews-mobile-backdrop'));
   if(!focusable.length)return;const first=focusable[0],last=focusable[focusable.length-1];
   if(e.shiftKey&&(document.activeElement===first||!panel.contains(document.activeElement))){e.preventDefault();last.focus();}
   else if(!e.shiftKey&&(document.activeElement===last||!panel.contains(document.activeElement))){e.preventDefault();first.focus();}
  }
 });
 panel.querySelectorAll('[data-filter]').forEach(b=>b.onclick=()=>{filter=b.dataset.filter;page=1;resultCache.clear();panel.querySelectorAll('[data-filter]').forEach(c=>{c.classList.toggle('active',c===b);c.setAttribute('aria-pressed',String(c===b));});loadRoots();});
 panel.querySelectorAll('[data-star]').forEach(b=>b.onclick=()=>setRating(Number(b.dataset.star)));
 q('[data-cancel]').onclick=()=>prepare();
 q('[data-photo]').onclick=()=>q('[data-file]').click();
 q('[data-file]').onchange=()=>{const f=q('[data-file]').files[0];q('[data-file]').value='';if(!f)return;
  if(f.size>1500000||!/^image\/(jpeg|png|webp)$/.test(f.type)){status('اختاري صورة JPG أو PNG أو WebP أصغر من 1.5 ميغابايت.',true);return;}
  const version=++photoVersion;photoLoading=true;const reader=new FileReader();reader.onload=()=>{if(version!==photoVersion)return;photoLoading=false;photo=String(reader.result);keepImage=false;photoPreview();status('');};reader.onerror=()=>{if(version===photoVersion){photoLoading=false;status('تعذر فتح الصورة.',true);}};reader.readAsDataURL(f);
 };
 const menu=q('.review-emoji-menu');q('[data-emoji]').onclick=()=>{menu.hidden=!menu.hidden;};
 for(const emoji of ['😀','😍','🥰','😂','❤️','✨','💕','👍','🌹','💎','😊','🤍','👏','🤩','😢','🔥','🙏','🎁'])q('[data-fallback]').append(button(emoji,()=>{input.setRangeText(emoji,input.selectionStart,input.selectionEnd,'end');input.focus();menu.hidden=true;}));
 q('[data-publish]').onclick=async()=>{
  if(busy||!loaded)return;if(!permission.signed){login();return;}if(photoLoading){status('انتظري تحميل الصورة.',true);return;}
  const text=input.value.trim(),isRoot=mode==='create'||(mode==='edit'&&target?.stars!=null);
  if(!text||(isRoot&&!rating)){status('اكتبي مشاركتكِ واختاري النجوم عند التقييم.',true);return;}
  if(mode==='create'&&!permission.canReview){status(permission.message,true);return;}
  const data={action:mode,text};if(target)data.id=Number(target.id);if(isRoot)data.rating=rating;if(photo.startsWith('data:'))data.image=photo;if(mode==='edit')data.keepImage=keepImage;
  busy=true;q('[data-publish]').disabled=true;
  try{const r=await DarLive.post(action,data);resultCache.clear();page=1;await loadRoots();prepare();status(r.message);}
  catch(e){status(e.message,true);}finally{busy=false;q('[data-publish]').disabled=false;}
 };
 input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();q('[data-publish]').click();}});
})();
