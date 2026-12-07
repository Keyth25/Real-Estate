/* threestack — public site JS */
(function () {
  'use strict';

  /* ---------- Sticky header ---------- */
  const header = document.getElementById('siteHeader');
  const solidify = () => {
    if (!header) return;
    const inner = document.body.classList.contains('inner-page');
    if (inner || window.scrollY > 40) header.classList.add('solid');
    else header.classList.remove('solid');
  };
  window.addEventListener('scroll', solidify, { passive: true });
  solidify();

  /* ---------- Mobile menu ---------- */
  const burger = document.getElementById('burger');
  const menu = document.getElementById('mobileMenu');
  if (burger && menu) {
    burger.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      burger.classList.toggle('open', open);
      document.body.style.overflow = open ? 'hidden' : '';
      if (open) header && header.classList.add('solid');
      else solidify();
    });
  }

  /* ---------- Reveal on scroll ---------- */
  const io = new IntersectionObserver((es) => {
    es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('vis'); io.unobserve(e.target); } });
  }, { threshold: 0.12 });
  document.querySelectorAll('.reveal').forEach(el => io.observe(el));

  /* ---------- Toasts ---------- */
  window.toast = function (msg, type = 'success') {
    let box = document.getElementById('toasts');
    if (!box) { box = document.createElement('div'); box.id = 'toasts'; box.className = 'toasts'; document.body.appendChild(box); }
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .4s'; setTimeout(() => t.remove(), 420); }, 4200);
  };
  // Auto-dismiss server flashes
  document.querySelectorAll('#toasts .toast').forEach(t => setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .4s'; setTimeout(() => t.remove(), 420); }, 4500));

  /* ---------- Modals ---------- */
  window.openModal = function (id) {
    const m = document.getElementById(id);
    if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
  };
  window.closeModal = function (id) {
    const m = document.getElementById(id);
    if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
  };
  document.querySelectorAll('.modal-back').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) { m.classList.remove('open'); document.body.style.overflow = ''; } });
  });
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.dataset.modal));
  });
  document.querySelectorAll('[data-close]').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.close));
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-back.open, .lightbox.open').forEach(m => m.classList.remove('open'));
      document.body.style.overflow = '';
    }
  });

  /* ---------- Lightbox gallery ---------- */
  const lb = document.getElementById('lightbox');
  if (lb) {
    const img = lb.querySelector('img');
    const cnt = lb.querySelector('.lb-count');
    let photos = [], idx = 0;
    const show = (i) => {
      idx = (i + photos.length) % photos.length;
      img.src = photos[idx].src;
      img.alt = photos[idx].alt || '';
      if (cnt) cnt.textContent = (idx + 1) + ' / ' + photos.length;
    };
    document.querySelectorAll('[data-lb]').forEach((el) => {
      el.addEventListener('click', () => {
        photos = JSON.parse(lb.dataset.photos || '[]');
        const i = parseInt(el.dataset.lb || '0', 10);
        lb.classList.add('open');
        document.body.style.overflow = 'hidden';
        show(i);
      });
    });
    lb.querySelector('.lb-close').addEventListener('click', () => { lb.classList.remove('open'); document.body.style.overflow = ''; });
    lb.querySelector('.lb-prev').addEventListener('click', () => show(idx - 1));
    lb.querySelector('.lb-next').addEventListener('click', () => show(idx + 1));
    lb.addEventListener('click', e => { if (e.target === lb) { lb.classList.remove('open'); document.body.style.overflow = ''; } });
    document.addEventListener('keydown', e => {
      if (!lb.classList.contains('open')) return;
      if (e.key === 'ArrowLeft') show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
    });
  }

  /* ---------- AJAX forms (viewing request / inquiry) ---------- */
  document.querySelectorAll('form.ajax-form').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('[type=submit]');
      const orig = btn ? btn.innerHTML : '';
      const fb = form.querySelector('.form-feedback');
      form.querySelectorAll('.fld').forEach(f => f.classList.remove('invalid'));
      if (btn) { btn.disabled = true; btn.innerHTML = 'Sending…'; }
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (data.ok) {
          if (fb) { fb.innerHTML = '<div class="inline-ok">' + data.message + '</div>'; }
          else toast(data.message, 'success');
          form.reset();
        } else {
          if (data.errors) {
            Object.keys(data.errors).forEach(k => {
              const fld = form.querySelector('[name="' + k + '"]');
              if (fld) { const w = fld.closest('.fld'); if (w) { w.classList.add('invalid'); const er = w.querySelector('.err'); if (er) er.textContent = data.errors[k]; } }
            });
          }
          if (fb) { fb.innerHTML = '<div class="inline-err">' + (data.message || 'Please correct the highlighted fields.') + '</div>'; }
          else toast(data.message || 'Please correct the highlighted fields.', 'error');
        }
      } catch (err) {
        if (fb) fb.innerHTML = '<div class="inline-err">Network error. Please try again.</div>';
        else toast('Network error. Please try again.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
      }
    });
  });

  /* ---------- Filters toggle (mobile) ---------- */
  const ft = document.getElementById('filtersToggle');
  if (ft) ft.addEventListener('click', () => document.getElementById('filtersPanel').classList.toggle('open'));

  /* ---------- Prefill viewing modal ---------- */
  document.querySelectorAll('[data-viewing]').forEach(btn => {
    btn.addEventListener('click', () => {
      const pid = btn.dataset.viewing;
      const sel = document.querySelector('#viewingModal select[name=property_id]');
      if (sel && pid) sel.value = pid;
      openModal('viewingModal');
    });
  });
})();
