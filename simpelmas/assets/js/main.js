/* =====================================================================
   SIMPEL MAS — main.js
   ===================================================================== */

/* ---------- Page loader ---------- */
window.addEventListener('load', () => {
  const loader = document.getElementById('page-loader');
  if (loader) {
    loader.style.opacity = '0';
    setTimeout(() => loader.style.display = 'none', 500);
  }
});

/* ---------- Dark mode ---------- */
(function () {
  const saved = localStorage.getItem('simpel-theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-theme');
  const next = cur === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('simpel-theme', next);
  document.querySelectorAll('.theme-ico').forEach(i => {
    i.className = 'theme-ico bi ' + (next === 'dark' ? 'bi-sun' : 'bi-moon-stars');
  });
}
document.addEventListener('DOMContentLoaded', () => {
  const t = document.documentElement.getAttribute('data-theme');
  document.querySelectorAll('.theme-ico').forEach(i => {
    i.className = 'theme-ico bi ' + (t === 'dark' ? 'bi-sun' : 'bi-moon-stars');
  });
});

/* ---------- Navbar scroll effect ---------- */
window.addEventListener('scroll', () => {
  const nav = document.querySelector('.navbar-simpel');
  if (nav) nav.classList.toggle('scrolled', window.scrollY > 30);
});

/* ---------- Animated counter ---------- */
function animateCounter(el) {
  const target = +el.dataset.target;
  const dur = 1400;
  const start = performance.now();
  function step(now) {
    const p = Math.min((now - start) / dur, 1);
    const eased = 1 - Math.pow(1 - p, 3);
    el.textContent = Math.floor(eased * target).toLocaleString('id-ID');
    if (p < 1) requestAnimationFrame(step);
    else el.textContent = target.toLocaleString('id-ID');
  }
  requestAnimationFrame(step);
}

/* ---------- Scroll reveal + counters ---------- */
const io = new IntersectionObserver((entries) => {
  entries.forEach(en => {
    if (en.isIntersecting) {
      en.target.classList.add('show');
      if (en.target.classList.contains('counter')) animateCounter(en.target);
      io.unobserve(en.target);
    }
  });
}, { threshold: 0.25 });
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.reveal, .counter').forEach(el => io.observe(el));
});

/* ---------- Sidebar toggle (mobile) ---------- */
function toggleSidebar() {
  document.querySelector('.sidebar')?.classList.toggle('open');
  document.querySelector('.sidebar-backdrop')?.classList.toggle('show');
}

/* ---------- Toast notification ---------- */
function showToast(message, type = 'success') {
  let wrap = document.querySelector('.toast-wrap');
  if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
  const icons = { success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
  const t = document.createElement('div');
  t.className = 'toast-simpel ' + type;
  t.innerHTML = `<i class="bi ${icons[type] || icons.info}"></i><span>${message}</span>`;
  wrap.appendChild(t);
  setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateX(120%)'; setTimeout(() => t.remove(), 400); }, 3500);
}

/* ---------- Dropzone upload (preview + progress simulasi) ---------- */
function initDropzone(zoneId, inputId, previewId, progressId) {
  const zone = document.getElementById(zoneId);
  const input = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  const progress = progressId ? document.getElementById(progressId) : null;
  if (!zone || !input) return;

  zone.addEventListener('click', () => input.click());
  ['dragover', 'dragenter'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag'); }));
  ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag'); }));
  zone.addEventListener('drop', e => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; handleFile(); } });
  input.addEventListener('change', handleFile);

  function handleFile() {
    const file = input.files[0];
    if (!file) return;
    const okTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!okTypes.includes(file.type)) { showToast('Format harus JPG, JPEG, atau PNG.', 'danger'); input.value = ''; return; }
    if (file.size > 2 * 1024 * 1024) { showToast('Ukuran maksimal 2 MB.', 'danger'); input.value = ''; return; }

    const reader = new FileReader();
    reader.onload = e => {
      preview.src = e.target.result;
      preview.style.display = 'block';
      zone.querySelector('.dz-text')?.classList.add('d-none');
    };
    reader.readAsDataURL(file);

    if (progress) {
      progress.style.display = 'block';
      const bar = progress.querySelector('.bar');
      let w = 0;
      const itv = setInterval(() => {
        w += Math.random() * 25;
        if (w >= 100) { w = 100; clearInterval(itv); showToast('Foto siap diunggah.', 'success'); }
        bar.style.width = w + '%';
      }, 120);
    }
  }
}

/* ---------- SweetAlert confirm delete (fallback ke confirm bawaan) ---------- */
/* ---------- Kirim aksi sebagai POST + token CSRF (anti-CSRF) ---------- */
function _hiddenInput(form, name, value) {
  var i = document.createElement('input');
  i.type = 'hidden'; i.name = name; i.value = value;
  form.appendChild(i);
}
function submitPost(url) {
  var a = document.createElement('a'); a.href = url;          // resolusi URL relatif
  var form = document.createElement('form');
  form.method = 'POST';
  form.action = a.pathname;                                   // path tanpa query
  var meta = document.querySelector('meta[name="csrf-token"]');
  _hiddenInput(form, '_token', meta ? meta.getAttribute('content') : '');
  try {
    new URLSearchParams(a.search).forEach(function (v, k) { _hiddenInput(form, k, v); });
  } catch (e) {}
  document.body.appendChild(form);
  form.submit();
  return false;
}

function confirmDelete(url, text = 'Data akan dihapus permanen.') {
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Yakin hapus?',
      text: text,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#ef4444',
      cancelButtonColor: '#64748b',
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true
    }).then(r => { if (r.isConfirmed) submitPost(url); });
  } else {
    if (confirm('Yakin hapus? ' + text)) submitPost(url);
  }
  return false;
}

/* ---------- Konfirmasi umum (pengganti confirm bawaan browser) ---------- */
function konfirmasi(e, url, opts) {
  if (e) e.preventDefault();
  opts = opts || {};
  if (typeof Swal === 'undefined') { if (confirm(opts.text || 'Lanjutkan?')) submitPost(url); return false; }
  Swal.fire({
    title: opts.title || 'Konfirmasi',
    text: opts.text || 'Lanjutkan tindakan ini?',
    icon: opts.icon || 'question',
    showCancelButton: true,
    confirmButtonText: opts.confirm || 'Ya',
    cancelButtonText: 'Batal',
    confirmButtonColor: opts.color || '#2563eb',
    cancelButtonColor: '#94a3b8',
    reverseButtons: true
  }).then(r => { if (r.isConfirmed) submitPost(url); });
  return false;
}

/* ---------- Live search tabel ---------- */
function tableSearch(inputId, tableId) {
  const q = document.getElementById(inputId).value.toLowerCase();
  document.querySelectorAll('#' + tableId + ' tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
