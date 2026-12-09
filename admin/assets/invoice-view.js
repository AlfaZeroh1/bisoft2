/* Bisoft CMS — invoice preview: fit the A4 page to the screen and export it as a PDF */
(function () {
  'use strict';
  const paper = document.getElementById('invPaper');
  if (!paper) return;
  const wrap = paper.parentElement;
  const A4 = 794;

  const fit = () => {
    const pad = parseFloat(getComputedStyle(wrap).paddingLeft) * 2;
    paper.style.zoom = Math.min(1, (wrap.clientWidth - pad) / A4);
  };
  fit();
  window.addEventListener('resize', fit);

  /* The SVG logo uses masks the PDF renderer can't draw, so hand it a sharp PNG copy while exporting */
  const logo = paper.querySelector('.inv-brand img');
  let logoPng = null;
  async function pngLogo() {
    if (logoPng || !logo) return logoPng;
    const img = new Image();
    img.src = logo.src;
    await img.decode();
    const w = img.naturalWidth || 247, h = img.naturalHeight || 66, s = 1200 / w;
    const c = document.createElement('canvas');
    c.width = Math.round(w * s); c.height = Math.round(h * s);
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    logoPng = c.toDataURL('image/png');
    return logoPng;
  }

  const btn = document.querySelector('[data-pdf]');
  btn?.addEventListener('click', async () => {
    if (typeof window.html2pdf !== 'function') { window.print(); return; }
    const label = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Preparing PDF…';
    const svgSrc = logo ? logo.src : '';
    try {
      const png = await pngLogo().catch(() => null);
      if (png) logo.src = png;
      document.body.classList.add('pdf-export');
      await html2pdf().set({
        margin: [10, 0, 10, 0],
        filename: btn.dataset.pdf || 'invoice.pdf',
        image: { type: 'jpeg', quality: 0.96 },
        html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['css', 'legacy'], avoid: ['tr', '.inv-bottom', '.inv-notes'] },
      }).from(paper.querySelector('.inv-doc')).save();
    } catch (e) {
      alert('Could not build the PDF here — use Print and choose “Save as PDF” instead.');
    } finally {
      document.body.classList.remove('pdf-export');
      if (logo && svgSrc) logo.src = svgSrc;
      btn.disabled = false;
      btn.innerHTML = label;
      fit();
    }
  });
})();
