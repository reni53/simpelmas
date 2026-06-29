<?php /** components/footer.php — Footer modern */ ?>
<footer class="footer" id="kontak">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img" alt="SIMPEL MAS">
          <b class="text-white fs-5">SIMPEL MAS</b>
        </div>
        <p class="mb-3">Sistem Informasi Pelayanan dan Laporan Masyarakat Kelurahan. Sampaikan laporan Anda secara online dengan mudah, cepat, dan transparan.</p>
        <div class="d-flex gap-2">
          <a href="#" class="footer-soc"><i class="bi bi-facebook"></i></a>
          <a href="#" class="footer-soc"><i class="bi bi-instagram"></i></a>
          <a href="#" class="footer-soc"><i class="bi bi-twitter-x"></i></a>
          <a href="#" class="footer-soc"><i class="bi bi-youtube"></i></a>
        </div>
      </div>
      <div class="col-lg-2 col-6">
        <h6>Navigasi</h6>
        <ul class="list-unstyled d-grid gap-2">
          <li><a href="<?= url('index.php') ?>">Beranda</a></li>
          <li><a href="<?= url('tentang.php') ?>">Tentang</a></li>
          <li><a href="<?= url('faq.php') ?>">FAQ</a></li>
          <li><a href="<?= url('login.php') ?>">Masuk</a></li>
        </ul>
      </div>
      <div class="col-lg-3 col-6">
        <h6>Kontak Kelurahan</h6>
        <ul class="list-unstyled d-grid gap-2">
          <li><i class="bi bi-geo-alt me-2"></i>Jl. Tenggilis Utara No.14, Kec. Tenggilis Mejoyo, Surabaya</li>
          <li><i class="bi bi-telephone me-2"></i>(031) 841-2345</li>
          <li><i class="bi bi-envelope me-2"></i>info@simpelmas.id</li>
          <li><i class="bi bi-clock me-2"></i>Senin–Jumat, 08.00–16.00</li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6>Layanan Cepat</h6>
        <p class="mb-3">Siap melayani aspirasi dan laporan Anda 24/7 secara online.</p>
        <a href="<?= url('register.php') ?>" class="btn btn-grad w-100"><i class="bi bi-plus-circle me-1"></i> Buat Laporan</a>
      </div>
    </div>
    <hr class="my-4" style="border-color:rgba(255,255,255,.12)">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size:.85rem">
      <span>&copy; <?= date('Y') ?> SIMPEL MAS — Kelurahan UNUSA. Dibuat untuk UAS Praktikum Pemrograman Web.</span>
      <a href="<?= url('admin/login.php') ?>" class="text-decoration-none" style="color:rgba(255,255,255,.6)">
        <i class="bi bi-shield-lock me-1"></i>Login Admin
      </a>
    </div>
  </div>
</footer>
