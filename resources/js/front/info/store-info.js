/* Keep the selected information tab visible on narrow screens. */
(function () {
  'use strict';
  function init() {
    const tabs = document.querySelector('.dki-tabs');
    const active = tabs && tabs.querySelector('[aria-current="page"]');
    if (!active || tabs.scrollWidth <= tabs.clientWidth) return;
    const outer = tabs.getBoundingClientRect();
    const inner = active.getBoundingClientRect();
    tabs.scrollBy({left: (inner.left + inner.right - outer.left - outer.right) / 2, behavior: 'instant'});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
  else init();
})();
