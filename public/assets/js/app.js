/* Pépite : comportements de l'interface (le site reste utilisable sans JavaScript). */
(() => {
  'use strict';
  document.documentElement.classList.add('js');

  const dds = () => document.querySelectorAll('details.dd, details.mnav, details.rep');

  // Un seul menu ouvert à la fois ; clic à l'extérieur ou Échap pour fermer.
  document.addEventListener('toggle', (e) => {
    const d = e.target;
    if (!(d instanceof HTMLDetailsElement) || !d.open) return;
    dds().forEach((o) => { if (o !== d) o.open = false; });
    const first = d.querySelector('.pop-s input, .menu a, .mnav-panel [data-close-details]');
    if (first && d.matches('.dd, .mnav')) setTimeout(() => first.focus({ preventScroll: true }), 0);
    if (d.matches('.dd, .mnav, .rep')) document.documentElement.classList.toggle('no-scroll', d.classList.contains('mnav'));
  }, true);

  document.addEventListener('click', (e) => {
    const closer = e.target.closest('[data-close-details]');
    if (closer) {
      const d = closer.closest('details');
      if (d) d.open = false;
      document.documentElement.classList.remove('no-scroll');
      return;
    }
    dds().forEach((d) => { if (d.open && !d.contains(e.target)) d.open = false; });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    dds().forEach((d) => {
      if (d.open) { d.open = false; const s = d.querySelector('summary'); if (s) s.focus(); }
    });
    document.documentElement.classList.remove('no-scroll');
  });

  // Afficher / masquer le mot de passe.
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-toggle-pw]');
    if (!b) return;
    const input = b.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.setAttribute('aria-pressed', String(show));
  });

  // Confirmation des actions sensibles (rôle, suspension).
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) {
      e.preventDefault();
      return;
    }
    // Empêche le double envoi.
    const btn = f.querySelector('button[type="submit"]');
    if (btn) setTimeout(() => { btn.disabled = true; }, 0);
  });

  // Copier une valeur (références, RIB, e-mail).
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    try {
      await navigator.clipboard.writeText(b.dataset.copy);
      b.classList.add('copied');
      setTimeout(() => b.classList.remove('copied'), 1500);
    } catch (_) { /* sélection manuelle */ }
  });

  // Carrousels : défilement toutes les 3 s, pause, flèches, clavier, RTL, mouvement réduit.
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  document.querySelectorAll('[data-car]').forEach((root) => {
    const tr = root.querySelector('[data-track]');
    if (!tr) return;
    const sl = Array.from(tr.children);
    const n = sl.length;
    const st = { i: 0, playing: !reduce.matches, hover: false, visible: true };
    const max = () => tr.scrollWidth - tr.clientWidth;
    const pos = () => Math.abs(tr.scrollLeft);
    const rtl = () => getComputedStyle(tr).direction === 'rtl';
    const lbl = root.dataset;
    const upd = () => {
      root.querySelectorAll('.dots button').forEach((b, k) => b.setAttribute('aria-current', String(k === st.i)));
      const pz = root.querySelector('.pz');
      if (pz) {
        pz.setAttribute('aria-label', st.playing ? lbl.pause : lbl.play);
        pz.classList.toggle('is-paused', !st.playing);
      }
      const rm = root.querySelector('.rm');
      if (rm) rm.hidden = !(reduce.matches && !st.playing);
      const pg = root.querySelector('.prog i');
      if (pg) {
        const w = Math.min(100, tr.clientWidth / tr.scrollWidth * 100);
        const m = max();
        pg.style.width = w + '%';
        pg.style.insetInlineStart = (m > 0 ? pos() / m : 0) * (100 - w) + '%';
      }
    };
    const to = (k) => {
      st.i = (k + n) % n;
      const s = sl[st.i];
      const left = rtl() ? s.offsetLeft + s.offsetWidth - tr.clientWidth : s.offsetLeft;
      tr.scrollTo({ left, behavior: reduce.matches ? 'auto' : 'smooth' });
      upd();
    };
    const next = () => (pos() >= max() - 4 ? to(0) : to(st.i + 1));
    const prev = () => (pos() < 4 ? to(n - 1) : to(st.i - 1));
    const ratio = new Map();
    const io = new IntersectionObserver((es) => {
      es.forEach((x) => ratio.set(x.target, x.intersectionRatio));
      const v = sl.findIndex((x) => (ratio.get(x) || 0) >= 0.6);
      if (v >= 0) { st.i = v; upd(); }
    }, { root: tr, threshold: [0, 0.6, 1] });
    sl.forEach((x) => io.observe(x));
    new IntersectionObserver((es) => { st.visible = es[0].isIntersecting; }, { threshold: 0.35 }).observe(tr);
    ['pointerenter', 'focusin'].forEach((ev) => tr.addEventListener(ev, () => { st.hover = true; }));
    ['pointerleave', 'focusout'].forEach((ev) => tr.addEventListener(ev, () => { st.hover = false; }));
    tr.addEventListener('scroll', upd, { passive: true });
    tr.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      e.preventDefault();
      ((e.key === 'ArrowRight') !== (document.dir === 'rtl')) ? next() : prev();
    });
    root.addEventListener('click', (e) => {
      const b = e.target.closest('[data-car-act]');
      if (!b) return;
      const a = b.dataset.carAct;
      if (a === 'prev') prev();
      if (a === 'next') next();
      if (a === 'dot') to(Number(b.dataset.i));
      if (a === 'pause') { st.playing = !st.playing; upd(); }
    });
    setInterval(() => {
      if (st.playing && st.visible && !st.hover && document.visibilityState === 'visible') next();
    }, 3000);
    upd();
  });

  // Filtres du catalogue : panneau ouvert sur ordinateur, fermé (feuille du bas) sur mobile ;
  // sur ordinateur, chaque changement applique immédiatement les filtres.
  const mobile = window.matchMedia('(max-width: 760px)');
  document.querySelectorAll('[data-fsheet]').forEach((d) => {
    const sync = () => { d.open = !mobile.matches; };
    sync();
    mobile.addEventListener('change', sync);
    d.addEventListener('toggle', () => {
      document.documentElement.classList.toggle('no-scroll', d.open && mobile.matches);
    });
    const form = d.querySelector('[data-autosubmit]');
    if (form) {
      form.addEventListener('change', (e) => {
        if (!mobile.matches && e.target.name !== 'q') form.requestSubmit();
      });
    }
  });

  // Favori sans rechargement (le formulaire fonctionne aussi sans JavaScript).
  document.addEventListener('submit', async (e) => {
    const f = e.target;
    if (!f.matches('[data-fav]')) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const btn = f.querySelector('button');
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
      if (!r.ok) throw new Error(String(r.status));
      const data = await r.json();
      document.querySelectorAll('form[data-fav][action="' + f.getAttribute('action') + '"] button').forEach((b) => {
        b.classList.toggle('on', data.fav);
        b.setAttribute('aria-pressed', String(data.fav));
        const lbl = b.querySelector('span');
        if (lbl) lbl.textContent = data.label;
      });
    } catch (_) {
      f.submit();
    }
    if (btn) btn.disabled = false;
  }, true);

  // Galerie de captures : boutons précédent / suivant (sens inversé en arabe).
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-gal]');
    if (!b) return;
    const g = document.getElementById('gal');
    if (!g || !g.firstElementChild) return;
    const step = g.firstElementChild.getBoundingClientRect().width + 18;
    g.scrollBy({ left: step * Number(b.dataset.gal) * (document.dir === 'rtl' ? -1 : 1), behavior: reduce.matches ? 'auto' : 'smooth' });
  });

  // Barre de téléchargement mobile : visible quand les grands boutons ne le sont plus.
  const outs = document.querySelector('[data-outs]');
  if (outs) {
    const app = document.querySelector('.app');
    new IntersectionObserver((es) => { app.classList.toggle('outs-vis', es[0].isIntersecting); }).observe(outs);
  }
})();
