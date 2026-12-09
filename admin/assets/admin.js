/* Bisoft CMS — admin interactions */
(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  let dirty = false;
  const markDirty = () => { dirty = true; };

  /* sidebar + user menu */
  const body = document.body;
  $('#menuBtn')?.addEventListener('click', () => body.classList.toggle('side-open'));
  $('#sideBackdrop')?.addEventListener('click', () => body.classList.remove('side-open'));
  const userBtn = $('#userBtn'), drop = $('#userDrop');
  userBtn?.addEventListener('click', e => { e.stopPropagation(); drop.classList.toggle('open'); });
  document.addEventListener('click', () => drop?.classList.remove('open'));

  /* flash messages fade out */
  $$('[data-autohide]').forEach(el => setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4500));

  /* rich text editors (Quill) */
  const editors = [];
  if (window.Quill) {
    $$('[data-rte]').forEach(wrap => {
      const host = $('.rte-editor', wrap);
      const ta = $('textarea', wrap);
      const q = new Quill(host, {
        theme: 'snow',
        placeholder: 'Start writing…',
        modules: {
          toolbar: [
            [{ header: [2, 3, false] }],
            ['bold', 'italic', 'underline', 'link'],
            [{ list: 'ordered' }, { list: 'bullet' }],
            ['blockquote', 'code-block', 'image'],
            ['clean'],
          ],
        },
      });
      editors.push({ q, ta });
      q.on('text-change', () => {
        const empty = q.getText().trim() === '' && !q.root.querySelector('img');
        ta.value = empty ? '' : q.root.innerHTML;
        markDirty();
      });
    });
  }

  /* slug placeholder follows title */
  $$('[data-slug-from]').forEach(slug => {
    const src = document.getElementById(slug.dataset.slugFrom);
    if (!src) return;
    const make = v => v.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    const sync = () => { slug.placeholder = make(src.value) || 'auto-generated'; };
    src.addEventListener('input', sync);
    sync();
  });

  /* image dropzones */
  $$('[data-dropzone]').forEach(dz => {
    const input = $('input[type=file]', dz);
    const img = $('.dz-preview', dz);
    const hint = $('.dz-hint', dz);
    const show = file => {
      if (!file || !file.type.startsWith('image/')) return;
      img.src = URL.createObjectURL(file);
      img.hidden = false;
      if (hint) hint.hidden = true;
    };
    input.addEventListener('change', () => show(input.files[0]));
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, () => dz.classList.remove('over')));
    dz.addEventListener('drop', e => {
      e.preventDefault();
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        show(input.files[0]);
        markDirty();
      }
    });
  });

  /* custom icon class */
  $$('[data-icon-custom]').forEach(inp => {
    const name = inp.dataset.iconCustom;
    const picker = inp.parentElement.querySelector('.icon-picker');
    inp.addEventListener('input', () => {
      const v = inp.value.trim();
      if (!/^ri-[a-z0-9-]+$/.test(v)) return;
      let radio = $$(`input[name="${name}"]`, picker).find(r => r.value === v);
      if (!radio) {
        const lab = document.createElement('label');
        lab.innerHTML = `<input type="radio" name="${name}" value="${v}"><i class="${v}"></i>`;
        picker.appendChild(lab);
        radio = $('input', lab);
      }
      radio.checked = true;
    });
  });

  /* list: select all, bulk, row toggle/delete */
  $('[data-check-all]')?.addEventListener('change', e => {
    $$('input[name="ids[]"]').forEach(c => { c.checked = e.target.checked; });
  });
  $('[data-bulk-apply]')?.addEventListener('click', e => {
    const form = $('#bulkForm');
    const op = form.op.value;
    const n = $$('input[name="ids[]"]:checked', form).length;
    if (!op || !n) { e.preventDefault(); alert('Select items and an action first.'); return; }
    if (op === 'delete' && !confirm(`Delete ${n} item(s) permanently?`)) e.preventDefault();
  });
  const rowForm = $('#rowOpForm');
  const rowOp = (op, id) => { rowForm.op.value = op; rowForm.id.value = id; rowForm.submit(); };
  $$('[data-toggle-id]').forEach(b => b.addEventListener('click', () => rowOp('toggle', b.dataset.toggleId)));
  $$('[data-delete-id]').forEach(b => b.addEventListener('click', () => {
    if (confirm('Delete this item permanently?')) rowOp('delete', b.dataset.deleteId);
  }));

  /* confirm before submitting dangerous forms */
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
  }));

  /* settings tabs */
  const tabs = $('[data-tabs]');
  if (tabs) {
    const tabInput = $('input[name="tab"]');
    const activate = id => {
      const pane = document.getElementById(id);
      if (!pane) return;
      $$('a', tabs).forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + id));
      $$('.tab-pane').forEach(p => p.classList.toggle('active', p === pane));
      if (tabInput) tabInput.value = id;
    };
    tabs.addEventListener('click', e => {
      const a = e.target.closest('a');
      if (!a) return;
      e.preventDefault();
      const id = a.getAttribute('href').slice(1);
      activate(id);
      history.replaceState(null, '', '#' + id);
    });
    if (location.hash) activate(location.hash.slice(1));
  }

  /* unsaved changes warning */
  $$('form[data-dirty-check]').forEach(f => {
    f.addEventListener('input', markDirty);
    f.addEventListener('change', markDirty);
    f.addEventListener('submit', () => {
      editors.forEach(({ q, ta }) => {
        const empty = q.getText().trim() === '' && !q.root.querySelector('img');
        ta.value = empty ? '' : q.root.innerHTML;
      });
      dirty = false;
    });
  });
  dirty = false;
  window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
