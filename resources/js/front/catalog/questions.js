(()=>{'use strict';
const root=document.getElementById('dkQuestions');if(!root)return;
const list=root.querySelector('[data-questions]'),count=root.querySelector('[data-dkq-count]'),scroll=root.querySelector('.dkq-scroll'),fold=root.querySelector('.dkq-fold'),summary=root.querySelector('.dkq-summary'),body=root.querySelector('.dkq-body'),sheet=root.querySelector('.dkq-sheet'),host=sheet.querySelector('.dkq-sheet-content'),mobile=matchMedia('(max-width:767px)');
let oldOverflow='',oldHtmlOverflow='',locked=false;
function update(){const n=String(list.children.length+1);count.textContent=n;sheet.querySelector('[data-dkq-sheet-count]').textContent=n;}
new MutationObserver(update).observe(list,{childList:true});update();
function open(){if(sheet.open)return;fold.open=false;host.append(body);oldOverflow=document.body.style.overflow;oldHtmlOverflow=document.documentElement.style.overflow;document.body.style.overflow='hidden';document.documentElement.style.overflow='hidden';locked=true;sheet.showModal();summary.setAttribute('aria-expanded','true');}
function restore(){fold.append(body);if(locked){document.body.style.overflow=oldOverflow;document.documentElement.style.overflow=oldHtmlOverflow;locked=false;}summary.setAttribute('aria-expanded',String(fold.open));summary.focus({preventScroll:true});}
summary.addEventListener('click',e=>{if(!mobile.matches)return;e.preventDefault();open();});
fold.addEventListener('toggle',()=>{if(!sheet.open)summary.setAttribute('aria-expanded',String(fold.open));});
sheet.querySelector('[data-dkq-close]').addEventListener('click',()=>sheet.close());
sheet.addEventListener('close',restore);
sheet.addEventListener('click',e=>{if(e.target!==sheet)return;const r=sheet.getBoundingClientRect();if(e.clientY<r.top||e.clientY>r.bottom||e.clientX<r.left||e.clientX>r.right)sheet.close();});
mobile.addEventListener('change',()=>{if(sheet.open)sheet.close();else if(mobile.matches&&fold.open)open();});
root.querySelector('form').addEventListener('submit',()=>{if(scroll)scroll.scrollTop=0;});
})();
