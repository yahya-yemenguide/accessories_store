(()=>{'use strict';
const body=document.body,mobile=matchMedia('(max-width:1024px)');
const read=(storage,key)=>{try{return window[storage].getItem(key)==='1'}catch{return false}};
const write=(storage,key,value)=>{try{window[storage].setItem(key,value?'1':'0')}catch{}};
let collapsed=read('localStorage','dk-admin-collapse-v2');
let drawerOpen=read('sessionStorage','dk-admin-drawer-open-v1');
// Restore before sidebar/shell markup is rendered, avoiding a width flash.
function apply(){body.classList.toggle('is-collapsed',!mobile.matches&&collapsed);body.classList.toggle('is-menu-open',mobile.matches&&drawerOpen)}
apply();
function init(){
const sidebar=document.getElementById('daSidebar'), menu=document.getElementById('daMenu'), arrow=document.getElementById('daCollapse'), cross=document.getElementById('daDrawerClose'), overlay=document.querySelector('.da-overlay'), shell=document.getElementById('daShell');
if(!sidebar||!menu||!arrow||!cross||!overlay||!shell)return;
function sync(){apply();const open=mobile.matches&&drawerOpen;overlay.hidden=!open;sidebar.inert=mobile.matches&&!open;shell.inert=open;menu.setAttribute('aria-expanded',String(open));arrow.setAttribute('aria-expanded',String(!collapsed));arrow.setAttribute('aria-label',collapsed?'فتح القائمة الجانبية':'طي القائمة الجانبية');arrow.title=arrow.getAttribute('aria-label');arrow.firstElementChild.className=collapsed?'bi bi-chevron-double-left':'bi bi-chevron-double-right';if(open){sidebar.setAttribute('role','dialog');sidebar.setAttribute('aria-modal','true')}else{sidebar.removeAttribute('role');sidebar.removeAttribute('aria-modal')}}
function setDrawer(open){drawerOpen=open;write('sessionStorage','dk-admin-drawer-open-v1',open);sync();if(mobile.matches)(open?cross:menu).focus({preventScroll:true})}
menu.onclick=()=>{if(mobile.matches)setDrawer(true)};cross.onclick=()=>setDrawer(false);overlay.onclick=()=>setDrawer(false);
arrow.onclick=()=>{if(mobile.matches)return;collapsed=!collapsed;write('localStorage','dk-admin-collapse-v2',collapsed);sync()};
document.getElementById('daLogout')?.addEventListener('click',()=>{write('sessionStorage','dk-admin-drawer-open-v1',false);location.assign(body.dataset.storeUrl)});
mobile.addEventListener('change',sync);
window.addEventListener('pageshow',()=>{collapsed=read('localStorage','dk-admin-collapse-v2');drawerOpen=read('sessionStorage','dk-admin-drawer-open-v1');sync()});
document.addEventListener('keydown',e=>{if(!mobile.matches||!drawerOpen)return;if(e.key==='Escape'){e.preventDefault();setDrawer(false)}if(e.key==='Tab'){const f=[...sidebar.querySelectorAll('a[href],button')].filter(el=>el.getClientRects().length);if(e.shiftKey&&document.activeElement===f[0]){e.preventDefault();f.at(-1).focus({preventScroll:true})}else if(!e.shiftKey&&document.activeElement===f.at(-1)){e.preventDefault();f[0].focus({preventScroll:true})}}});sync();if(mobile.matches&&drawerOpen)cross.focus({preventScroll:true});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
