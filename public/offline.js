'use strict';
// No simulated account, catalog or chat data while the network is unavailable.
document.getElementById('retry')?.addEventListener('click',()=>location.reload());
window.addEventListener('online',()=>location.reload());
