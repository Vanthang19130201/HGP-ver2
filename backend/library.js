(() => {
  const tab = document.querySelector('[data-originals]');
  const tabs = document.querySelector('main .tabs');
  if (tabs && tab) {
    if (tab.hasAttribute('aria-current')) tabs.querySelector('[aria-current]')?.removeAttribute('aria-current');
    tabs.append(tab);
  }
  for (const canvas of document.querySelectorAll('.lib canvas')) {
    const form = canvas.closest('form');
    const img = form.querySelector('img');
    const fields = form.elements;
    const editor = canvas.closest('details');
    editor.addEventListener('toggle', () => {
      if (editor.open) {
        const full = form.querySelector('a[target="_blank"]').href;
        if (img.src !== full) img.src = full;
        draw();
      }
    });
    const draw = () => {
      if (!editor.open) return;
      const w = img.naturalWidth, h = img.naturalHeight;
      if (!w || !h) return;
      const [a,b] = fields.ratio.value.split(':').map(Number);
      const cw = Math.max(1,Math.round(Math.min(w,h*a/b)));
      const ch = Math.max(1,Math.round(Math.min(h,w*b/a)));
      const x = Math.max(0,Math.min(w-cw,Math.round(w*fields.x.value/100-cw/2)));
      const y = Math.max(0,Math.min(h-ch,Math.round(h*fields.y.value/100-ch/2)));
      canvas.width = 480;
      canvas.height = Math.round(480*b/a);
      canvas.getContext('2d').drawImage(img,x,y,cw,ch,0,0,canvas.width,canvas.height);
      canvas.hidden = false;
    };
    form.addEventListener('input',draw);
    img.addEventListener('load',draw);
    draw();
  }
})();
