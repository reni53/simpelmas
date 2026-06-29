<?php
/** index.php — Landing page SIMPEL MAS */
require_once __DIR__ . '/includes/functions.php';
$stat = get_statistik();
$kategori = $pdo->query("SELECT * FROM kategori ORDER BY id")->fetchAll();
$page_title = 'Beranda';
include __DIR__ . '/components/head.php';
?>

<!-- Loader -->
<div id="page-loader"><div class="loader-ring"></div></div>

<?php include __DIR__ . '/components/navbar.php'; ?>

<!-- ===================== HERO ===================== -->
<header class="hero" id="home">
  <div class="container position-relative" style="z-index:2">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="hero-badge"><i class="bi bi-stars"></i> Pelayanan Publik Digital Modern</span>
        <h1>SIMPEL <span style="color:var(--cyan-300)">MAS</span></h1>
        <p class="lead mb-4">Sistem Informasi Pelayanan dan Laporan Masyarakat Kelurahan. Sampaikan laporan & aspirasi Anda secara online — mudah, cepat, dan transparan.</p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= url('user/buat_laporan.php') ?>" class="btn btn-grad btn-lg px-4"><i class="bi bi-pencil-square me-2"></i>Buat Laporan</a>
          <a href="<?= url('login.php') ?>" class="btn btn-white-ghost btn-lg px-4"><i class="bi bi-search me-2"></i>Lihat Status Laporan</a>
        </div>
        <div class="d-flex gap-4 mt-4 flex-wrap">
          <div><i class="bi bi-check-circle-fill text-info me-1"></i> Gratis & Resmi</div>
          <div><i class="bi bi-check-circle-fill text-info me-1"></i> Tanpa Antre</div>
          <div><i class="bi bi-check-circle-fill text-info me-1"></i> Pantau Realtime</div>
        </div>
      </div>
      <div class="col-lg-6 text-center">
        <img src="<?= url('assets/images/hero-illustration.svg') ?>" alt="Masyarakat Digital" class="hero-illustration float" style="max-width:480px;margin:auto">
      </div>
    </div>
  </div>
  <div class="wave-divider">
    <svg viewBox="0 0 1440 90" preserveAspectRatio="none"><path d="M0,40 C320,90 720,0 1080,40 C1260,60 1380,50 1440,40 L1440,90 L0,90 Z"></path></svg>
  </div>
</header>

<!-- ===================== STATISTIK ===================== -->
<section class="section pt-0" style="margin-top:-2rem;position:relative;z-index:3">
  <div class="container">
    <div class="row g-4">
      <?php
      $tiles = [
        ['bi-file-earmark-text', $stat['total'],    'Total Laporan',    'bg-blue'],
        ['bi-gear-wide-connected', $stat['diproses'],'Sedang Diproses',  'bg-amber'],
        ['bi-check2-circle', $stat['selesai'],       'Laporan Selesai',  'bg-green'],
        ['bi-people', $stat['pengguna'],             'Total Pengguna',   'bg-cyan'],
      ];
      foreach ($tiles as $t): ?>
      <div class="col-6 col-lg-3 reveal">
        <div class="stat-card">
          <div class="stat-ico <?= $t[3] ?>"><i class="bi <?= $t[0] ?>"></i></div>
          <div class="stat-num text-grad counter" data-target="<?= $t[1] ?>">0</div>
          <div class="text-muted fw-semibold mt-1"><?= $t[2] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4 reveal">
      <a href="<?= url('laporan_publik.php') ?>" class="btn btn-ghost"><i class="bi bi-bar-chart-line me-1"></i>Lihat Laporan Publik &amp; Transparansi</a>
    </div>
  </div>
</section>
<section class="section" id="alur">
  <div class="container">
    <div class="text-center mb-5 reveal">
      <span class="section-tag">Bagaimana Caranya</span>
      <h2 class="section-title">Alur Pelaporan <span class="text-grad">Mudah &amp; Transparan</span></h2>
      <p class="text-muted">Hanya 5 langkah, laporan Anda langsung ditangani petugas kelurahan.</p>
    </div>
    <div class="flow-wrap reveal">
      <div class="flow-line"></div>
      <div class="flow-track">
        <?php
        $flow = [
          ['bi-pencil-square','Tulis Laporan','Isi form & unggah foto'],
          ['bi-shield-check','Verifikasi','Admin memeriksa laporan'],
          ['bi-tools','Tindak Lanjut','Petugas menindaklanjuti'],
          ['bi-chat-left-text','Tanggapan','Anda menerima respon'],
          ['bi-check-circle','Selesai','Masalah teratasi'],
        ];
        foreach ($flow as $i => $f): ?>
        <div class="flow-step">
          <div class="flow-dot"><i class="bi <?= $f[0] ?>"></i></div>
          <h6><?= $f[1] ?></h6>
          <small><?= $f[2] ?></small>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ===================== TENTANG SISTEM ===================== -->
<section class="section" style="background:var(--surface-2)">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 reveal">
        <img src="<?= url('assets/images/hero-illustration.svg') ?>" alt="Tentang" style="max-width:420px;margin:auto" class="d-block">
      </div>
      <div class="col-lg-6 reveal">
        <span class="section-tag">Tentang Sistem</span>
        <h2 class="section-title mb-3">Apa itu <span class="text-grad">SIMPEL MAS?</span></h2>
        <p class="text-muted">SIMPEL MAS adalah platform pengaduan dan aspirasi masyarakat berbasis web tingkat kelurahan. Sistem ini menjembatani komunikasi antara warga dan pemerintah kelurahan agar setiap laporan dapat ditangani secara cepat, terdokumentasi, dan transparan.</p>
        <div class="row g-3 mt-2">
          <?php
          $abouts = [['bi-lightning-charge','Respon Cepat'],['bi-eye','Transparansi Penuh'],['bi-phone','Akses Mudah'],['bi-graph-up-arrow','Terpantau Realtime']];
          foreach ($abouts as $a): ?>
          <div class="col-sm-6 d-flex align-items-center gap-2">
            <span class="feature-icon" style="width:42px;height:42px;font-size:1.1rem;margin:0"><i class="bi <?= $a[0] ?>"></i></span>
            <b><?= $a[1] ?></b>
          </div>
          <?php endforeach; ?>
        </div>
        <a href="<?= url('tentang.php') ?>" class="btn btn-grad mt-4"><i class="bi bi-arrow-right me-1"></i> Selengkapnya</a>
      </div>
    </div>
  </div>
</section>

<!-- ===================== KEUNGGULAN ===================== -->
<section class="section">
  <div class="container">
    <div class="text-center mb-5 reveal">
      <span class="section-tag">Mengapa SIMPEL MAS</span>
      <h2 class="section-title">Keunggulan <span class="text-grad">Sistem</span></h2>
    </div>
    <div class="row g-4">
      <?php
      $features = [
        ['bi-lightning-charge-fill','Cepat','Laporan langsung masuk ke petugas tanpa perlu datang ke kantor.'],
        ['bi-eye-fill','Transparan','Setiap tahap proses dapat Anda pantau secara terbuka.'],
        ['bi-hand-thumbs-up-fill','Mudah Digunakan','Antarmuka sederhana, siapa pun bisa membuat laporan.'],
        ['bi-shield-lock-fill','Aman','Data Anda terlindungi dengan enkripsi password & validasi ketat.'],
        ['bi-phone-fill','Responsif','Berfungsi sempurna di HP, tablet, maupun komputer.'],
        ['bi-chat-square-dots-fill','Forum Diskusi Warga','Berdiskusi, bertanya, dan berbagi info antarwarga — lengkap dengan foto.'],
        ['bi-broadcast','Real-time Monitoring','Status & notifikasi diperbarui secara langsung.'],
      ];
      foreach ($features as $f): ?>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="card-soft feature-card">
          <div class="feature-icon"><i class="bi <?= $f[0] ?>"></i></div>
          <h5 class="fw-bold"><?= $f[1] ?></h5>
          <p class="text-muted mb-0"><?= $f[2] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===================== KATEGORI ===================== -->
<section class="section pt-0">
  <div class="container">
    <div class="text-center mb-4 reveal">
      <span class="section-tag">Jenis Laporan</span>
      <h2 class="section-title">Kategori <span class="text-grad">Pengaduan</span></h2>
    </div>
    <div class="row g-3 justify-content-center reveal">
      <?php foreach ($kategori as $k): ?>
      <div class="col-6 col-md-3">
        <div class="card-soft p-3 text-center h-100">
          <i class="bi <?= e($k['icon']) ?> fs-2 text-grad"></i>
          <div class="fw-semibold mt-2 small"><?= e($k['nama_kategori']) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===================== FORUM DISKUSI ===================== -->
<section class="section pt-0" id="forum">
  <div class="container">
    <div class="forum-cta reveal">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <span class="section-tag">Baru</span>
          <h2 class="section-title mb-3">Forum Diskusi <span class="text-grad">Warga</span></h2>
          <p class="text-muted mb-4" style="max-width:560px">Selain melapor, kini warga dapat berdiskusi langsung melalui Forum Diskusi. Ajukan pertanyaan, sampaikan usulan, berbagi informasi kegiatan RT/RW, hingga melampirkan foto agar diskusi lebih jelas. Admin kelurahan turut memantau forum dan menjaga agar diskusi tetap sehat dan sopan.</p>
          <div class="d-flex flex-wrap gap-3">
            <div class="forum-point"><i class="bi bi-chat-square-text"></i> Buat topik & komentar</div>
            <div class="forum-point"><i class="bi bi-image"></i> Lampirkan foto</div>
            <div class="forum-point"><i class="bi bi-funnel"></i> Filter per tanggal</div>
            <div class="forum-point"><i class="bi bi-shield-check"></i> Dipantau admin</div>
          </div>
          <a href="<?= url('login.php') ?>" class="btn btn-grad mt-4"><i class="bi bi-chat-square-dots me-1"></i> Mulai Berdiskusi</a>
        </div>
        <div class="col-lg-5">
          <div class="forum-mockup">
            <div class="fm-row"><div class="fm-ava">BU</div><div><b>Budi</b><span>Jadwal pengambilan sampah berubah?</span></div></div>
            <div class="fm-row"><div class="fm-ava" style="background:linear-gradient(135deg,#10b981,#22d3ee)">SI</div><div><b>Siti</b><span>Info posyandu bulan ini di Balai RW 02.</span></div></div>
            <div class="fm-row"><div class="fm-ava" style="background:linear-gradient(135deg,#f59e0b,#ef4444)">AD</div><div><b>Andi</b><span>Usul lampu jalan di Gang Mawar.</span></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== FAQ ===================== -->
<section class="section" style="background:var(--surface-2)" id="faq">
  <div class="container">
    <div class="text-center mb-5 reveal">
      <span class="section-tag">FAQ</span>
      <h2 class="section-title">Pertanyaan <span class="text-grad">Umum</span></h2>
    </div>
    <div class="row justify-content-center">
      <div class="col-lg-8 reveal">
        <div class="accordion" id="faqAcc">
          <?php
          $faqs = [
            ['Apakah membuat laporan dipungut biaya?','Tidak. Seluruh layanan SIMPEL MAS gratis untuk warga kelurahan.'],
            ['Apakah saya harus mengunggah foto?','Ya, foto bukti wajib diunggah agar petugas dapat memverifikasi kondisi di lapangan dengan akurat.'],
            ['Bagaimana cara memantau status laporan?','Login ke akun Anda, lalu buka menu "Riwayat Laporan". Setiap perubahan status akan tampil pada progress tracker.'],
            ['Berapa lama laporan saya diproses?','Laporan biasanya diverifikasi dalam 1×24 jam kerja, lalu ditindaklanjuti sesuai jenis dan tingkat urgensinya.'],
            ['Apakah identitas saya aman?','Ya. Data pribadi Anda dilindungi dan hanya digunakan untuk keperluan tindak lanjut laporan.'],
          ];
          foreach ($faqs as $i => $q): ?>
          <div class="accordion-item mb-2">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>">
                <?= $q[0] ?>
              </button>
            </h2>
            <div id="faq<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body"><?= $q[1] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== CTA ===================== -->
<section class="section">
  <div class="container">
    <div class="card-soft reveal text-center p-5" style="background:var(--grad-hero);color:#fff;border:none">
      <h2 class="fw-bold mb-2">Punya keluhan atau aspirasi?</h2>
      <p class="mb-4" style="color:rgba(255,255,255,.85)">Sampaikan sekarang dan bantu wujudkan kelurahan yang lebih baik.</p>
      <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="<?= url('register.php') ?>" class="btn btn-white-ghost btn-lg px-4"><i class="bi bi-person-plus me-2"></i>Daftar Sekarang</a>
        <a href="<?= url('user/buat_laporan.php') ?>" class="btn btn-grad btn-lg px-4" style="background:#fff;color:var(--blue-700) !important"><i class="bi bi-pencil-square me-2"></i>Buat Laporan</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/components/footer.php'; ?>
<?php include __DIR__ . '/components/scripts.php'; ?>
