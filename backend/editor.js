(() => {
  'use strict';
  const form = document.querySelector('form.editor');
  if (!form) return;
  const button = (parent, label, click) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'secondary ed-button';
    b.textContent = label;
    b.addEventListener('click', click);
    parent.append(b);
    return b;
  };
  const moves = (row, selector, update) => {
    for (const up of [true, false]) {
      const b = button(row, up ? '↑ Lên' : '↓ Xuống', () => {
        const other = up ? row.previousElementSibling : row.nextElementSibling;
        if (!other?.matches(selector)) return;
        if (up) other.before(row);
        else other.after(row);
        update();
        b.focus();
      });
    }
  };
  const original = form.elements.original_cover;
  const cover = form.elements.cover_id;
  const image = form.querySelector('[data-original]');
  const refresh = () => {
    const src = original.value || original.dataset.default;
    image.hidden = !src || !!cover?.value;
    if (!image.hidden) image.src = '/assets/images/design21/' + encodeURIComponent(src) + '.webp';
  };
  original?.addEventListener('change', () => {
    if (original.value && cover) cover.value = '';
    refresh();
  });
  cover?.addEventListener('change', () => {
    if (cover.value) original.value = '';
    refresh();
  });
  if (original) refresh();
  const gallery = form.querySelector('[data-gallery]');
  let dragging=null;
  gallery?.querySelectorAll('.choice').forEach(row => {
    const check = row.querySelector('input');
    const grip=button(row,'⠿ Kéo để xếp',()=>check.focus());
    grip.draggable=true;
    grip.addEventListener('dragstart',e=>{
      dragging=row;
      e.dataTransfer.setData('text/plain',check.value);
    });
    grip.addEventListener('dragend',()=>{dragging=null});
    row.addEventListener('dragover',e=>{if(dragging&&check.checked)e.preventDefault()});
    row.addEventListener('drop',e=>{
      if(!dragging||!check.checked||dragging===row)return;
      e.preventDefault();
      const rect=row.getBoundingClientRect();
      if(e.clientY<rect.top+rect.height/2)row.before(dragging);else row.after(dragging);
      dragging=null;
    });
    moves(row, '.choice', () => {});
    check.addEventListener('change', () => {
      if (check.checked) {
        const last = [...gallery.querySelectorAll('.choice')].filter(el => el !== row && el.querySelector('input').checked).pop();
        (last || gallery.querySelector('legend')).after(row);
      } else gallery.append(row);
      check.focus();
    });
  });

  const editor = form.querySelector('[data-article-editor]');
  const body = form.elements.body;
  const dialog = document.createElement('dialog');
  dialog.className = 'ed-dialog';
  dialog.setAttribute('aria-label', 'Xem trước nội dung chưa lưu');
  const header = document.createElement('header');
  header.append('Xem trước · Chưa lưu');
  button(header, 'Đóng', () => dialog.close());
  const preview = document.createElement('article');
  preview.className = 'ed-preview';
  dialog.append(header, preview);
  document.body.append(dialog);
  dialog.addEventListener('close', () => preview.replaceChildren());
  const append = (tag, text, parent = preview) => {
    const el = document.createElement(tag);
    el.textContent = text;
    parent.append(el);
    return el;
  };
  const files = new Map([...form.querySelectorAll('[data-gallery] .choice[data-url]')].map(
    row => [row.querySelector('input').value, row.dataset]
  ));
  const asset = (id, label) => {
    if (!id) return;
    const file = files.get(String(id));
    const isVideo = file?.type === 'video/mp4';
    if (!file && ![...original.options].some(opt => opt.value === id)) return;
    const el = append(isVideo ? 'video' : 'img', '');
    if (isVideo) {
      el.controls = true;
      el.preload = 'metadata';
    } else el.alt = label;
    el.src = file?.url || '/assets/images/design21/' + encodeURIComponent(id) + '.webp';
  };
  let renderArticle;
  const openPreview = () => {
    preview.replaceChildren();
    const title = form.elements.namedItem('title').value.trim();
    append('h2', title || 'Chưa có tiêu đề');
    asset(cover?.value || original.value || original.dataset.default, title);
    if (renderArticle) renderArticle();
    else append('p', body.value);
    for (const field of form.querySelectorAll('input[name^="ed_"]:not([type]),textarea[name^="ed_"],select[name="ed_before"],select[name="ed_after"],select[name="room"],select[name="wood"]')) {
      if (!field.value.trim()) continue;
      const label = field.closest('label').firstChild.textContent.trim();
      append('h3', label);
      if (field.name === 'ed_process') {
        const list = append('ol', '');
        field.value.split(/\n+/).forEach(line => append('li', line, list));
      } else if (field.name === 'ed_faq') {
        for (const line of field.value.split(/\n+/)) {
          const [q, ...a] = line.split('|');
          const details = append('details', '');
          append('summary', q.trim(), details);
          append('p', a.join('|').trim(), details);
        }
      } else if (['ed_before','ed_after'].includes(field.name)) asset(field.value, label);
      else append('p', field.selectedOptions?.[0]?.textContent || field.value);
    }
    const related = form.querySelectorAll('.ed-links input:checked');
    if (related.length) {
      append('h3', form.querySelector('.ed-links legend').textContent.split(' (')[0]);
      const ul = append('ul', '');
      related.forEach(check => append('li', check.closest('label').textContent, ul));
    }
    const selected = form.querySelectorAll('[data-gallery] .choice[data-url] input:checked');
    if (selected.length) append('h3', 'Hình ảnh và video');
    selected.forEach(check => asset(check.value, check.closest('label').textContent));
    dialog.showModal();
    dialog.scrollTop = 0;
  };
  button(form.querySelector('[data-editor-preview]'), editor ? 'Xem trước bài viết' : 'Xem trước nội dung', openPreview);
  if (!editor) return;
  const template = editor.querySelector('template');
  const list = document.createElement('div');
  let ids = JSON.parse(editor.dataset.ids);
  const linesOfBody = () => body.value.split(/[\r\n\v\f\u0085\u2028\u2029]+/).filter(Boolean);
  const sections = () => [...list.children];
  const sync = () => {
    if (!body.disabled) return;
    const lines = [];
    ids = [];
    sections().forEach((row, index) => {
      row.querySelector('legend').textContent = 'Mục ' + (index + 1);
      for (const el of row.querySelectorAll('input,textarea')) {
        el.setCustomValidity(el.value.trim() ? '' : 'Hãy điền nội dung.');
        lines.push(el.value.trim().replace(/[\r\n\v\f\u0085\u2028\u2029]+/g, ' '));
      }
      ids.push(row.querySelector('select').value);
    });
    body.value = lines.join('\n');
    if ([...body.value].length > 20000) list.querySelector('input').setCustomValidity('Bài viết vượt quá 20.000 ký tự.');
  };
  const add = (heading = '', text = '', id = '') => {
    const row = template.content.firstElementChild.cloneNode(true);
    row.querySelector('input').value = heading;
    const area = row.querySelector('textarea');
    area.value = text;
    row.querySelector('select').value = id || '';
    const toolbar = document.createElement('div');
    area.parentElement.before(toolbar);
    for (const [label, left, right] of [['Đậm','**','**'],['Nghiêng','*','*'],['Liên kết','[','](https://)']]) {
      button(toolbar, label, () => {
        const selection = area.value.slice(area.selectionStart, area.selectionEnd) || 'nội dung';
        area.setRangeText(left + selection + right, area.selectionStart, area.selectionEnd, 'end');
        area.focus();
        sync();
      });
    }
    moves(row, '.ed-section', sync);
    button(row, 'Xóa mục', () => {
      if (list.children.length > 1 && confirm('Xóa mục này?')) {
        row.remove();
        sync();
      }
    });
    list.append(row);
  };
  const toggle = button(editor, 'Soạn từng mục', () => {
    if (body.disabled) {
      sync();
      list.replaceChildren();
    } else {
      const lines = linesOfBody();
      for (let i = 0; i < Math.max(lines.length, 1); i += 2) add(lines[i], lines[i+1], ids[i/2]);
    }
    body.disabled = !body.disabled;
    body.closest('label').hidden = body.disabled;
    toggle.textContent = body.disabled ? 'Sửa theo dòng' : 'Soạn từng mục';
    more.hidden = !body.disabled;
    sync();
  });
  editor.append(list);
  list.addEventListener('input', sync);
  const more = button(editor, 'Thêm mục', () => {
    add();
    sync();
    list.lastElementChild.querySelector('input').focus();
  });
  renderArticle = () => {
    const lines = linesOfBody();
    for (let i = 0; i < lines.length; i += 2) {
      append('h3', lines[i]);
      const p = document.createElement('p');
      const text = lines[i+1] || '';
      let start = 0;
      for (const match of text.matchAll(/\*\*([^*\n]+)\*\*|\*([^*\n]+)\*|\[([^\]\n]+)\]\((https:\/\/[^\s()]+|\/(?!\/)[^\s()]*)\)/gu)) {
        p.append(text.slice(start, match.index));
        const el = document.createElement(match[1] ? 'strong' : match[2] ? 'em' : 'u');
        el.textContent = match[1] || match[2] || match[3];
        if (match[4]) el.title = match[4];
        p.append(el);
        start = match.index + match[0].length;
      }
      p.append(text.slice(start));
      preview.append(p);
      asset(ids[i/2], lines[i]);
    }
  };
  more.hidden = true;
  if (ids.length) toggle.click();
  form.addEventListener('formdata', event => {
    if (body.disabled) event.formData.set('body', body.value);
    else if (ids.length) {
      const lines = linesOfBody();
      for (let i = 0; i < lines.length; i += 2) event.formData.append('ed_media[]', ids[i/2] || '');
    }
  });
})();
