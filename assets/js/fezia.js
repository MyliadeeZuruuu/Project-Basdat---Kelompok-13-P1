(function () {
  const toastEl = document.getElementById('fzToast');
  const toast = (msg) => { if (!toastEl) return; toastEl.querySelector('.toast-body').textContent = msg; bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3200 }).show(); };
  const DEMO = 'Pratinjau tampilan: belum terhubung ke database, tidak ada data yang tersimpan.';

  document.addEventListener('click', (ev) => {
    const demo = ev.target.closest('[data-demo]');
    if (demo) { ev.preventDefault(); toast(demo.dataset.demo || DEMO); const m = demo.closest('.modal'); if (m) bootstrap.Modal.getInstance(m)?.hide(); }
  });

  document.querySelectorAll('.modal').forEach((m) => m.addEventListener('show.bs.modal', (ev) => {
    const b = ev.relatedTarget; if (!b) return;
    m.querySelector('[data-mode-label]').textContent = b.dataset.mode || 'Tambah';
    const row = b.dataset.row ? JSON.parse(b.dataset.row) : {};
    m.querySelectorAll('[name]').forEach((f) => {
      if (f.name === 'aksi') return;
      if (f.name === 'id') { f.value = Object.values(row)[0] ?? ''; return; }
      f.value = row[f.name] ?? '';
    });
  }));

  document.querySelectorAll('[data-filter]').forEach((inp) => inp.addEventListener('input', () => {
    const q = inp.value.toLowerCase();
    inp.closest('.fz-card').querySelectorAll('tbody tr').forEach((tr) => { tr.hidden = !tr.textContent.toLowerCase().includes(q); });
  }));
})();