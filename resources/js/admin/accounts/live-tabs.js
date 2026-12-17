/* DK_ADMIN_STAGE2: original tab navigation, filtered by actual permission. */
(()=>{const root=document.getElementById('dkCustomers');if(!root)return;const portal=root.querySelector('[data-royal-path]'),body=root.querySelector('#cuBody'),nodes=[...portal.querySelectorAll('.dsp-node')],tabs=root.dataset.tabs.split(','),panels={customers:['cuPanel','cu:show'],employees:['epPanel','ep:show'],roles:['rpPanel','rp:show'],audit:['cuAudit','au:show']};portal.querySelector('.dsp-content')?.append(body);
function select(i){root.dispatchEvent(new Event('dk:user-tab-changing'));for(const [name,[id,event]] of Object.entries(panels)){const el=root.querySelector('#'+id);if(!el)continue;el.hidden=name!==tabs[i];if(!el.hidden)el.dispatchEvent(new Event(event))}nodes.forEach((n,j)=>{n.classList.toggle('is-active',j===i);n.setAttribute('aria-pressed',String(j===i))})}
nodes.forEach((n,i)=>n.addEventListener('click',()=>select(i)));select(0);
})();
