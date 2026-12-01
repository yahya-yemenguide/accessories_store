/* Set the existing offset before the sidebar is inserted, without changing its design. */
(function(){'use strict';const h=document.querySelector('.dka-store-header');if(h&&document.body){const height=Math.ceil(h.getBoundingClientRect().height);if(height>0)document.body.style.setProperty('--dka-shared-header-height',height+'px');}})();
