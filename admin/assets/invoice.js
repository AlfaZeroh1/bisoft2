/* Bisoft CMS — invoice editor: bill of quantities, live totals, client autofill, paste from Excel */
(function () {
  'use strict';
  const form = document.getElementById('invForm');
  if (!form) return;
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const body = $('#boqBody');
  const meta = JSON.parse($('#invMeta').textContent);
  const clients = JSON.parse($('#invClients').textContent);
  const fmt = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const num = v => { const n = parseFloat(String(v || '').replace(/,/g, '')); return isFinite(n) ? n : 0; };
  const round2 = n => Math.round((n + Number.EPSILON) * 100) / 100;
  const touch = () => form.dispatchEvent(new Event('input', { bubbles: true }));

  /* ---------- rows ---------- */
  const tpl = kind => $(kind === 'section' ? '#tplSection' : '#tplItem').content.firstElementChild.cloneNode(true);

  function renumber() {
    $$('.boq-row', body).forEach((tr, i) => {
      $$('[data-f]', tr).forEach(el => { el.name = `items[${i}][${el.dataset.f}]`; });
    });
  }

  function grow(ta) { ta.style.height = 'auto'; ta.style.height = ta.scrollHeight + 'px'; }

  function addRow(kind, after, values) {
    const tr = tpl(kind);
    if (values) Object.entries(values).forEach(([k, v]) => { const el = $(`[data-f="${k}"]`, tr); if (el) el.value = v; });
    if (after) after.after(tr); else body.appendChild(tr);
    renumber();
    calc();
    return tr;
  }

  $$('[data-add]').forEach(b => b.addEventListener('click', () => {
    const tr = addRow(b.dataset.add);
    $('[data-f="description"]', tr).focus();
    touch();
  }));

  body.addEventListener('click', e => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const tr = btn.closest('tr');
    if (btn.dataset.act === 'del') {
      if ($$('.boq-row:not(.boq-section)', body).length <= 1 && !tr.classList.contains('boq-section')) {
        $$('input:not([type=hidden]), textarea', tr).forEach(el => { el.value = el.dataset.f === 'qty' ? '1' : el.dataset.f === 'rate' ? '0' : ''; });
      } else {
        tr.remove();
      }
    } else if (btn.dataset.act === 'dup') {
      const copy = tr.cloneNode(true);
      $$('[data-f]', tr).forEach(el => { $(`[data-f="${el.dataset.f}"]`, copy).value = el.value; });
      tr.after(copy);
    }
    renumber();
    calc();
    touch();
  });

  body.addEventListener('input', e => {
    if (e.target.tagName === 'TEXTAREA') grow(e.target);
    calc();
  });

  if (window.Sortable) {
    Sortable.create(body, { handle: '.boq-handle', animation: 150, ghostClass: 'boq-ghost', onEnd: () => { renumber(); calc(); touch(); } });
  }

  /* ---------- paste rows copied from Excel / Google Sheets ---------- */
  const isNum = s => /^-?[\d,]+(\.\d+)?$/.test(String(s).trim());
  body.addEventListener('paste', e => {
    const input = e.target;
    if (!input.matches('[data-f="description"]')) return;
    const text = (e.clipboardData || window.clipboardData).getData('text');
    if (!/\t|\n./.test(text.trim())) return;
    e.preventDefault();
    let tr = input.closest('tr');
    const lines = text.replace(/\r/g, '').split('\n').filter(l => l.trim() !== '');
    lines.forEach((line, i) => {
      const cells = line.split('\t').map(c => c.trim());
      const nums = [];
      while (cells.length > 1 && isNum(cells[cells.length - 1]) && nums.length < 3) nums.unshift(cells.pop());
      // A trailing "amount" column is recomputed, so keep only qty and rate.
      if (nums.length === 3) nums.pop();
      const v = { description: cells.shift() || '' };
      if (nums.length === 2) { v.qty = num(nums[0]); v.rate = num(nums[1]); }
      else if (nums.length === 1) { v.qty = 1; v.rate = num(nums[0]); }
      if (cells.length && cells[cells.length - 1].length <= 12) v.unit = cells.pop();
      if (cells.length) v.details = cells.join(' — ');
      const isSection = nums.length === 0 && cells.length === 0 && !v.unit;
      if (i === 0 && !tr.classList.contains('boq-section') && !isSection) {
        Object.entries(v).forEach(([k, val]) => { const el = $(`[data-f="${k}"]`, tr); if (el) el.value = val; });
      } else {
        const prev = tr;
        tr = addRow(isSection ? 'section' : 'item', tr, v);
        // Pasting a heading into an empty line replaces that line
        const blank = !$('[data-f="description"]', prev).value.trim() && !prev.classList.contains('boq-section');
        if (i === 0 && blank && $$('.boq-row:not(.boq-section)', body).length > 1) prev.remove();
      }
    });
    $$('textarea', body).forEach(grow);
    renumber();
    calc();
    touch();
  });

  /* ---------- totals ---------- */
  const out = k => $(`[data-out="${k}"]`);
  const field = n => form.elements[n];

  function words(n) {
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const chunk = n => {
      const w = [];
      if (n >= 100) { w.push(ones[Math.floor(n / 100)] + ' Hundred'); n %= 100; if (n) w.push('and'); }
      if (n >= 20) w.push(tens[Math.floor(n / 10)] + (n % 10 ? '-' + ones[n % 10] : ''));
      else if (n) w.push(ones[n]);
      return w.join(' ');
    };
    if (n === 0) return 'Zero';
    const parts = [];
    [[1e9, 'Billion'], [1e6, 'Million'], [1e3, 'Thousand'], [1, '']].forEach(([size, name]) => {
      if (n >= size) { parts.push((chunk(Math.floor(n / size)) + ' ' + name).trim()); n %= size; }
    });
    return parts.join(' ');
  }

  function calc() {
    let sub = 0;
    $$('.boq-row:not(.boq-section)', body).forEach(tr => {
      const amt = round2(num($('[data-f="qty"]', tr).value) * num($('[data-f="rate"]', tr).value));
      $('.boq-amt', tr).textContent = fmt.format(amt);
      sub += amt;
    });
    sub = round2(sub);
    const dv = Math.max(0, num(field('discount_value').value));
    const disc = field('discount_type').value === 'amount' ? Math.min(dv, sub) : round2(sub * Math.min(dv, 100) / 100);
    const tax = round2((sub - disc) * Math.max(0, num(field('tax_rate').value)) / 100);
    const total = round2(sub - disc + tax);
    const paid = Math.max(0, num(field('amount_paid').value));
    out('subtotal').textContent = fmt.format(sub);
    out('discount').textContent = disc ? '− ' + fmt.format(disc) : '0.00';
    out('tax').textContent = fmt.format(tax);
    out('total').textContent = fmt.format(total);
    out('balance').textContent = fmt.format(Math.max(0, round2(total - paid)));
    const cur = field('currency').value;
    const whole = Math.floor(total), cents = Math.round((total - whole) * 100);
    out('words').textContent = `${meta.names[cur] || cur} ${words(whole)}${cents ? ` and ${String(cents).padStart(2, '0')}/100` : ''} only`;
  }

  form.addEventListener('input', e => { if (e.target.matches('[data-calc]')) calc(); });
  form.addEventListener('change', e => { if (e.target.matches('[data-calc]')) calc(); });

  field('currency').addEventListener('change', () => {
    const c = field('currency').value;
    $$('[data-cur]').forEach(el => { el.textContent = c; });
    const opt = $('option[value="amount"]', field('discount_type'));
    if (opt) opt.textContent = c;
    calc();
  });

  /* Mark as paid / partially paid when a payment is entered */
  field('amount_paid').addEventListener('change', () => {
    const paid = num(field('amount_paid').value), total = num(out('total').textContent);
    const st = field('status');
    if (paid > 0 && total > 0 && ['draft', 'sent', 'partial'].includes(st.value)) st.value = paid >= total ? 'paid' : 'partial';
  });

  /* Type changes the number hint and due-date wording */
  const typeSel = field('doc_type');
  const syncType = () => {
    const t = typeSel.value;
    field('invoice_no').placeholder = `Automatic, e.g. ${meta.prefix[t]}-${meta.year}-0001`;
    const lab = $('[data-due-label]');
    if (lab) lab.textContent = t === 'quotation' ? 'Valid until' : 'Due date';
  };
  typeSel.addEventListener('change', syncType);
  syncType();

  /* ---------- client autofill ---------- */
  const nameInput = field('client_name');
  nameInput.addEventListener('change', () => {
    const c = clients.find(c => c.client_name.toLowerCase() === nameInput.value.trim().toLowerCase());
    if (!c) return;
    ['client_company', 'client_email', 'client_phone', 'client_address', 'client_tax_id'].forEach(k => {
      if (!field(k).value.trim() && c[k]) field(k).value = c[k];
    });
  });

  /* ---------- submit ---------- */
  form.addEventListener('submit', () => renumber());

  $$('textarea', body).forEach(grow);
  renumber();
  calc();
})();
