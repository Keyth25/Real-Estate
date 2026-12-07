/* threestack — admin/portal JS */
(function () {
  'use strict';

  /* ---------- Sidebar (mobile) ---------- */
  const side = document.getElementById('sidebar');
  const hamb = document.getElementById('hamb');
  const scrim = document.getElementById('scrim');
  if (hamb) hamb.addEventListener('click', () => { side.classList.add('open'); scrim.classList.add('on'); });
  if (scrim) scrim.addEventListener('click', () => { side.classList.remove('open'); scrim.classList.remove('on'); });

  /* ---------- Bell menu ---------- */
  const bellBtn = document.getElementById('bellBtn');
  const bellMenu = document.getElementById('bellMenu');
  if (bellBtn && bellMenu) {
    bellBtn.addEventListener('click', e => { e.stopPropagation(); bellMenu.classList.toggle('open'); });
    document.addEventListener('click', e => { if (!bellMenu.contains(e.target)) bellMenu.classList.remove('open'); });
    const markAll = document.getElementById('markAllRead');
    if (markAll) markAll.addEventListener('click', async () => {
      await fetch(window.BASE_URL + '/api/notifications.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ all: true })
      });
      document.querySelectorAll('#bellMenu .bell-item').forEach(i => i.remove());
      const d = bellBtn.querySelector('.dot'); if (d) d.remove();
      bellMenu.innerHTML = '<div class="bh">Notifications</div><div class="bell-empty">You\'re all caught up.</div>';
    });
    document.querySelectorAll('#bellMenu .bell-item').forEach(i => {
      i.addEventListener('click', () => {
        fetch(window.BASE_URL + '/api/notifications.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: i.dataset.nid })
        });
      });
    });
  }

  /* ---------- Confirm dialogs ---------- */
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });
  document.querySelectorAll('form[data-confirm]').forEach(f => {
    f.addEventListener('submit', e => {
      if (!confirm(f.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  /* ---------- Modals ---------- */
  document.querySelectorAll('.modal-back').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
  });
  document.querySelectorAll('[data-modal]').forEach(b => {
    b.addEventListener('click', () => {
      const m = document.getElementById(b.dataset.modal);
      if (m) m.classList.add('open');
      if (b.dataset.fill) { // fill fields: "field:value,field2:value2"
        b.dataset.fill.split('|').forEach(pair => {
          const [k, v] = pair.split('=');
          const inp = m && m.querySelector('[name="' + k + '"]');
          if (inp) inp.value = decodeURIComponent(v);
        });
      }
    });
  });
  document.querySelectorAll('[data-close]').forEach(b => {
    b.addEventListener('click', () => {
      const m = document.getElementById(b.dataset.close); if (m) m.classList.remove('open');
    });
  });

  /* ---------- Upload zone preview ---------- */
  const zone = document.getElementById('uploadZone');
  if (zone) {
    const input = zone.querySelector('input[type=file]');
    const preview = document.getElementById('uploadPreview');
    zone.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
      if (!preview) return;
      preview.innerHTML = '';
      [...input.files].forEach(f => {
        const d = document.createElement('div'); d.className = 'img-cell';
        const im = document.createElement('img'); im.src = URL.createObjectURL(f);
        d.appendChild(im); preview.appendChild(d);
      });
      if (input.files.length) zone.querySelector('.uz-label').textContent = input.files.length + ' image(s) selected';
    });
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.style.borderColor = 'var(--adm-gold)'; });
    zone.addEventListener('dragleave', () => zone.style.borderColor = '');
    zone.addEventListener('drop', e => { e.preventDefault(); zone.style.borderColor = ''; input.files = e.dataTransfer.files; input.dispatchEvent(new Event('change')); });
  }
})();
