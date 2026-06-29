<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'FAQ';
include __DIR__ . '/components/head.php';
include __DIR__ . '/components/navbar.php';
$faqs = [
  ['Apa itu SIMPEL MAS?','SIMPEL MAS adalah sistem informasi pelayanan dan laporan masyarakat berbasis web untuk tingkat kelurahan.'],
  ['Apakah membuat laporan dipungut biaya?','Tidak, seluruh layanan gratis untuk warga.'],
  ['Bagaimana cara membuat laporan?','Daftar/login, masuk ke menu "Buat Laporan", isi form, unggah foto bukti, lalu kirim.'],
  ['Apakah wajib mengunggah foto?','Ya, foto bukti wajib agar laporan dapat diverifikasi.'],
  ['Format foto apa yang didukung?','JPG, JPEG, dan PNG dengan ukuran maksimal 2 MB.'],
  ['Bagaimana memantau status laporan?','Buka menu "Riwayat Laporan" untuk melihat progress tracker dan tanggapan admin.'],
  ['Apa saja status laporan?','Menunggu Verifikasi, Diproses, Ditindaklanjuti, Selesai, dan Ditolak.'],
  ['Apakah data saya aman?','Ya, password dienkripsi dan input divalidasi untuk mencegah penyalahgunaan.'],
];
?>
<header class="hero" style="padding:5rem 0 7rem">
  <div class="container position-relative" style="z-index:2">
    <div class="text-center">
      <span class="hero-badge"><i class="bi bi-question-circle"></i> Bantuan</span>
      <h1 style="font-size:clamp(2.2rem,5vw,3.6rem)">Pertanyaan yang Sering Diajukan</h1>
    </div>
  </div>
  <div class="wave-divider"><svg viewBox="0 0 1440 90" preserveAspectRatio="none"><path d="M0,40 C320,90 720,0 1080,40 C1260,60 1380,50 1440,40 L1440,90 L0,90 Z"></path></svg></div>
</header>
<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 reveal">
        <div class="accordion" id="faqAcc">
          <?php foreach ($faqs as $i => $q): ?>
          <div class="accordion-item mb-2">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f<?= $i ?>"><?= $q[0] ?></button>
            </h2>
            <div id="f<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body"><?= $q[1] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/components/footer.php'; ?>
<?php include __DIR__ . '/components/scripts.php'; ?>
