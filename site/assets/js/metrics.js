// No visitor identifiers, page URLs, form fields or query parameters.
(() => {
  if (navigator.doNotTrack === '1' || navigator.globalPrivacyControl) return;
  function count(event) {
    fetch('/api/metric', {method:'POST', credentials:'omit', referrerPolicy:'no-referrer',
      keepalive:true, body:new URLSearchParams({event})}).catch(() => {});
  }
  count('view');
  if (location.pathname.startsWith('/du-an/')) count('project');
  document.addEventListener('click', e => {
    const link = e.target.closest?.('a');
    if (!link) return;
    if (link.protocol === 'tel:') count('phone');
    if (link.hostname === 'zalo.me') count('zalo');
  }, true);
})();
