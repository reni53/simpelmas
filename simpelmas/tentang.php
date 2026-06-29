<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Tentang';
include __DIR__ . '/components/head.php';
include __DIR__ . '/components/navbar.php';
?>
<header class="hero" style="padding:5rem 0 7rem">
  <div class="container position-relative" style="z-index:2">
    <div class="text-center">
      <span class="hero-badge"><i class="bi bi-info-circle"></i> Tentang Kami</span>
      <h1 style="font-size:clamp(2.2rem,5vw,3.6rem)">Tentang SIMPEL MAS</h1>
      <p class="lead mx-auto">Membangun pelayanan publik yang transparan, cepat, dan berbasis teknologi.</p>
    </div>
  </div>
  <div class="wave-divider"><svg viewBox="0 0 1440 90" preserveAspectRatio="none"><path d="M0,40 C320,90 720,0 1080,40 C1260,60 1380,50 1440,40 L1440,90 L0,90 Z"></path></svg></div>
</header>

<section class="section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8 reveal">
        <h3 class="fw-bold mb-3">Latar Belakang</h3>
        <p class="text-muted">SIMPEL MAS (Sistem Informasi Pelayanan dan Laporan Masyarakat) hadir untuk menjawab kebutuhan warga kelurahan akan kanal pengaduan yang modern dan efisien. Sebelumnya, warga harus datang langsung ke kantor kelurahan untuk menyampaikan keluhan. Kini, cukup dari genggaman, laporan dapat dikirim kapan saja.</p>
        <p class="text-muted">Sistem ini terinspirasi dari aplikasi pengaduan nasional, namun dirancang lebih sederhana dan elegan agar mudah digunakan seluruh lapisan masyarakat di tingkat kelurahan.</p>

        <h3 class="fw-bold mt-4 mb-3">Visi &amp; Misi</h3>
        <div class="card-soft p-4 mb-3">
          <b class="text-grad">Visi</b>
          <p class="mb-0 text-muted">Mewujudkan pelayanan publik kelurahan yang transparan, responsif, dan partisipatif melalui teknologi digital.</p>
        </div>
        <div class="card-soft p-4">
          <b class="text-grad">Misi</b>
          <ul class="text-muted mb-0 mt-2">
            <li>Mempermudah masyarakat menyampaikan laporan dan aspirasi.</li>
            <li>Mempercepat proses verifikasi dan tindak lanjut laporan.</li>
            <li>Menjamin keterbukaan informasi status setiap laporan.</li>
            <li>Meningkatkan kepercayaan warga terhadap pelayanan kelurahan.</li>
          </ul>
        </div>
      </div>
      <div class="col-lg-4 reveal">
        <div class="card-soft p-4">
          <h5 class="fw-bold mb-3">Konsep Sistem (IPO)</h5>
          <div class="d-grid gap-3">
            <div class="d-flex gap-3 align-items-start">
              <span class="feature-icon" style="width:42px;height:42px;font-size:1.1rem;margin:0"><i class="bi bi-box-arrow-in-down"></i></span>
              <div><b>Input</b><br><small class="text-muted">Data laporan, foto bukti, kategori, & lokasi dari warga.</small></div>
            </div>
            <div class="d-flex gap-3 align-items-start">
              <span class="feature-icon" style="width:42px;height:42px;font-size:1.1rem;margin:0"><i class="bi bi-cpu"></i></span>
              <div><b>Process</b><br><small class="text-muted">Verifikasi, perubahan status, tanggapan & tindak lanjut admin.</small></div>
            </div>
            <div class="d-flex gap-3 align-items-start">
              <span class="feature-icon" style="width:42px;height:42px;font-size:1.1rem;margin:0"><i class="bi bi-box-arrow-up"></i></span>
              <div><b>Output</b><br><small class="text-muted">Status laporan, notifikasi, statistik, & foto penyelesaian.</small></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/components/footer.php'; ?>
<?php include __DIR__ . '/components/scripts.php'; ?>
