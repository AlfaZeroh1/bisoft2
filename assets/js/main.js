/* Bisoft Systems — public site interactions */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';
  window.__bisoftReady = true;

  /* ---------- nav ---------- */
  const nav = $('#nav');
  const onScroll = () => nav && nav.classList.toggle('scrolled', window.scrollY > 20);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  const toggle = $('#navToggle');
  if (toggle) {
    toggle.addEventListener('click', () => {
      const open = document.body.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', String(open));
      document.body.style.overflow = open ? 'hidden' : '';
    });
    $$('#navLinks a').forEach(a => a.addEventListener('click', () => {
      document.body.classList.remove('nav-open');
      document.body.style.overflow = '';
    }));
  }

  /* ---------- cursor glow + card spotlight ---------- */
  const glow = $('.cursor-glow');
  if (glow && !reduced && window.matchMedia('(pointer: fine)').matches) {
    window.addEventListener('pointermove', e => {
      glow.style.transform = `translate(${e.clientX - 260}px, ${e.clientY - 260}px)`;
    }, { passive: true });
  }
  document.addEventListener('pointermove', e => {
    const card = e.target.closest && e.target.closest('.spot');
    if (!card) return;
    const r = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${e.clientX - r.left}px`);
    card.style.setProperty('--my', `${e.clientY - r.top}px`);
  }, { passive: true });

  /* ---------- magnetic buttons ---------- */
  if (!reduced) {
    $$('.magnetic').forEach(btn => {
      btn.addEventListener('pointermove', e => {
        const r = btn.getBoundingClientRect();
        const x = (e.clientX - r.left - r.width / 2) * 0.25;
        const y = (e.clientY - r.top - r.height / 2) * 0.35;
        btn.style.transform = `translate(${x}px, ${y}px)`;
      });
      btn.addEventListener('pointerleave', () => { btn.style.transform = ''; });
    });
  }

  /* ---------- hero network canvas ---------- */
  const canvas = $('#netCanvas');
  if (canvas && !reduced) {
    const ctx = canvas.getContext('2d');
    let w, h, dpr, pts = [];
    const mouse = { x: -9999, y: -9999 };

    const resize = () => {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      w = canvas.clientWidth; h = canvas.clientHeight;
      canvas.width = w * dpr; canvas.height = h * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      const n = Math.round(Math.min(110, (w * h) / 14000));
      pts = Array.from({ length: n }, () => ({
        x: Math.random() * w, y: Math.random() * h,
        vx: (Math.random() - .5) * .35, vy: (Math.random() - .5) * .35,
        r: Math.random() * 1.6 + .4,
      }));
    };
    resize();
    window.addEventListener('resize', resize);
    canvas.parentElement.addEventListener('pointermove', e => {
      const r = canvas.getBoundingClientRect();
      mouse.x = e.clientX - r.left; mouse.y = e.clientY - r.top;
    });
    canvas.parentElement.addEventListener('pointerleave', () => { mouse.x = mouse.y = -9999; });

    let visible = true;
    new IntersectionObserver(([en]) => { visible = en.isIntersecting; }).observe(canvas);

    const LINK = 130;
    const tick = () => {
      requestAnimationFrame(tick);
      if (!visible) return;
      ctx.clearRect(0, 0, w, h);
      for (const p of pts) {
        p.x += p.vx; p.y += p.vy;
        if (p.x < 0 || p.x > w) p.vx *= -1;
        if (p.y < 0 || p.y > h) p.vy *= -1;
        const dx = p.x - mouse.x, dy = p.y - mouse.y, d = Math.hypot(dx, dy);
        if (d < 140) { p.x += dx / d * .8; p.y += dy / d * .8; }
      }
      for (let i = 0; i < pts.length; i++) {
        const a = pts[i];
        for (let j = i + 1; j < pts.length; j++) {
          const b = pts[j];
          const d = Math.hypot(a.x - b.x, a.y - b.y);
          if (d < LINK) {
            ctx.strokeStyle = `rgba(99,102,241,${(1 - d / LINK) * .35})`;
            ctx.lineWidth = 1;
            ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
          }
        }
        const md = Math.hypot(a.x - mouse.x, a.y - mouse.y);
        if (md < 180) {
          ctx.strokeStyle = `rgba(34,211,238,${(1 - md / 180) * .6})`;
          ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(mouse.x, mouse.y); ctx.stroke();
        }
        ctx.fillStyle = md < 180 ? '#22d3ee' : 'rgba(200,210,255,.6)';
        ctx.beginPath(); ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2); ctx.fill();
      }
    };
    tick();
  }

  /* ---------- rotating words ---------- */
  const typeEl = $('.hero-type .type');
  if (typeEl) {
    let words = [];
    try { words = JSON.parse(typeEl.dataset.words || '[]'); } catch (_) {}
    if (words.length > 1 && !reduced) {
      let wi = 0, ci = words[0].length, deleting = true;
      const step = () => {
        let delay = deleting ? 40 : 75;
        if (deleting) {
          typeEl.textContent = words[wi].slice(0, --ci);
          if (ci <= 0) { deleting = false; wi = (wi + 1) % words.length; delay = 300; }
        } else {
          typeEl.textContent = words[wi].slice(0, ++ci);
          if (ci >= words[wi].length) { deleting = true; delay = 2000; }
        }
        setTimeout(step, delay);
      };
      setTimeout(step, 2200);
    }
  }

  /* ---------- terminal ---------- */
  const term = $('#termBody');
  if (term) {
    const script = [
      ['c', '# bisoft pipeline — nightly run'],
      ['', '<span class="k">from</span> bisoft <span class="k">import</span> <span class="f">Pipeline</span>, <span class="f">Forecast</span>'],
      ['', ''],
      ['', 'pipe = <span class="f">Pipeline</span>(<span class="s">"erp+pos+mpesa"</span>)'],
      ['', 'df = pipe.<span class="f">ingest</span>().<span class="f">clean</span>().<span class="f">model</span>()'],
      ['', 'model = <span class="f">Forecast</span>(horizon=<span class="s">90</span>).<span class="f">fit</span>(df)'],
      ['', ''],
      ['c', '$ bisoft deploy --env=production'],
      ['ok', '✓ 2,481,903 rows ingested       0.84s'],
      ['ok', '✓ 37 anomalies flagged          0.12s'],
      ['ok', '✓ forecast accuracy  96.2%'],
      ['ok', '✓ dashboard live → bi.client.co.ke'],
    ];
    const render = (n, partial) => script.slice(0, n).map(([cls, html], i) => {
      const content = (i === n - 1 && partial !== undefined) ? partial : html;
      return cls ? `<span class="${cls}">${content}</span>` : content;
    }).join('\n');

    if (reduced) { term.innerHTML = render(script.length); }
    else {
      let line = 0;
      const typeLine = () => {
        if (line >= script.length) {
          setTimeout(() => { line = 0; term.innerHTML = ''; typeLine(); }, 6000);
          return;
        }
        const [, html] = script[line];
        const plain = html.replace(/<[^>]+>/g, '');
        line++;
        if (!plain || script[line - 1][0] === 'ok') {
          term.innerHTML = render(line) + '<span class="caret"></span>';
          return setTimeout(typeLine, plain ? 260 : 120);
        }
        let i = 0;
        const typeChar = () => {
          i += 2;
          term.innerHTML = render(line, plain.slice(0, i).replace(/</g, '&lt;')) + '<span class="caret"></span>';
          if (i < plain.length) setTimeout(typeChar, 18);
          else { term.innerHTML = render(line) + '<span class="caret"></span>'; setTimeout(typeLine, 220); }
        };
        typeChar();
      };
      setTimeout(typeLine, 900);
    }
  }

  /* ---------- counters ---------- */
  const countUp = el => {
    const target = parseInt(el.dataset.count, 10) || 0;
    if (reduced) { el.textContent = target.toLocaleString(); return; }
    const t0 = performance.now(), dur = 1800;
    const f = now => {
      const p = Math.min(1, (now - t0) / dur);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 4))).toLocaleString();
      if (p < 1) requestAnimationFrame(f);
    };
    requestAnimationFrame(f);
  };
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      if (en.target.dataset.count !== undefined) countUp(en.target);
      else en.target.classList.add('in');
      io.unobserve(en.target);
    });
  }, { threshold: .3 });
  $$('[data-count]').forEach(el => io.observe(el));
  $$('.dash').forEach(el => io.observe(el));

  /* ---------- reveal animations ---------- */
  if (hasGsap && !reduced) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.to('.hero-in', { opacity: 1, y: 0, duration: 1, ease: 'power3.out', stagger: .1, delay: .15 });
    ScrollTrigger.batch('.reveal', {
      start: 'top 88%',
      onEnter: batch => gsap.to(batch, { opacity: 1, y: 0, duration: .9, ease: 'power3.out', stagger: .08, overwrite: true }),
    });
    const vis = $('.hero-visual');
    if (vis) {
      gsap.to(vis, { yPercent: -8, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    }
  } else {
    document.documentElement.classList.remove('js');
  }

  /* ---------- portfolio filter ---------- */
  const group = $('[data-filter-group]');
  if (group) {
    group.addEventListener('click', e => {
      const btn = e.target.closest('button[data-filter]');
      if (!btn) return;
      $$('button', group).forEach(b => b.classList.toggle('active', b === btn));
      const f = btn.dataset.filter;
      $$('.filter-item').forEach(it => it.classList.toggle('hide', f !== '*' && it.dataset.cat !== f));
      if (hasGsap) {
        ScrollTrigger.refresh();
        gsap.to('.filter-item:not(.hide) .reveal', { opacity: 1, y: 0, duration: .5 });
      }
    });
  }

  /* ---------- AJAX forms (contact + newsletter) ---------- */
  $$('form[data-ajax]').forEach(form => {
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const note = $('.form-note', form);
      const btn = $('button[type="submit"]', form);
      if (!form.checkValidity()) { form.reportValidity(); return; }
      const label = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="mono">transmitting…</span>';
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } });
        const data = await res.json();
        if (note) { note.textContent = (data.ok ? '✓ ' : '✗ ') + data.message; note.className = 'form-note mono ' + (data.ok ? 'ok' : 'err'); }
        if (data.ok) form.reset();
      } catch (_) {
        if (note) { note.textContent = '✗ Network error — please try again.'; note.className = 'form-note mono err'; }
      } finally {
        btn.disabled = false;
        btn.innerHTML = label;
      }
    });
  });
})();
