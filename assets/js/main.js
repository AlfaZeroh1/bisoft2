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

  /* ---------- soft spotlight on cards ---------- */
  document.addEventListener('pointermove', e => {
    const card = e.target.closest && e.target.closest('.spot');
    if (!card) return;
    const r = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${e.clientX - r.left}px`);
    card.style.setProperty('--my', `${e.clientY - r.top}px`);
  }, { passive: true });

  /* ---------- rotating specialities ---------- */
  const rot = $('.hero-rotate .rot');
  if (rot && !reduced) {
    let words = [];
    try { words = JSON.parse(rot.dataset.words || '[]'); } catch (_) {}
    if (words.length > 1) {
      let i = 0;
      setInterval(() => {
        rot.classList.add('out');
        setTimeout(() => {
          i = (i + 1) % words.length;
          rot.textContent = words[i];
          rot.classList.remove('out');
        }, 450);
      }, 2800);
    }
  }

  /* ---------- counters ---------- */
  const countUp = el => {
    const target = parseInt(el.dataset.count, 10) || 0;
    if (reduced) { el.textContent = target.toLocaleString(); return; }
    const t0 = performance.now(), dur = 2000;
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
    gsap.to('.hero-in', { opacity: 1, y: 0, duration: 1.2, ease: 'power3.out', stagger: .12, delay: .1 });
    ScrollTrigger.batch('.reveal', {
      start: 'top 90%',
      onEnter: batch => gsap.to(batch, { opacity: 1, y: 0, duration: 1.1, ease: 'power3.out', stagger: .09, overwrite: true }),
    });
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
      btn.innerHTML = 'Sending…';
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } });
        const data = await res.json();
        if (note) { note.textContent = data.message; note.className = 'form-note mono ' + (data.ok ? 'ok' : 'err'); }
        if (data.ok) form.reset();
      } catch (_) {
        if (note) { note.textContent = 'Network error — please try again.'; note.className = 'form-note mono err'; }
      } finally {
        btn.disabled = false;
        btn.innerHTML = label;
      }
    });
  });
})();
