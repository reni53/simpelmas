<?php
/** components/navbar.php — Navbar publik sticky + glass */
$cu = function_exists('current_user') ? current_user() : null;
?>
<nav class="navbar navbar-expand-lg navbar-simpel sticky-top py-2">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('index.php') ?>">
      <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img" alt="SIMPEL MAS">
      <span>
        <b style="font-size:1.05rem;letter-spacing:-.5px;color:var(--text)">SIMPEL MAS</b><br>
        <small style="font-size:.65rem;color:var(--text-mute);letter-spacing:.5px">PELAYANAN MASYARAKAT</small>
      </span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <i class="bi bi-list fs-2" style="color:var(--text)"></i>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>#home">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>#alur">Alur</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('laporan_publik.php') ?>">Laporan Publik</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('tentang.php') ?>">Tentang</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('faq.php') ?>">FAQ</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>#kontak">Kontak</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <button class="icon-btn" onclick="toggleTheme()" title="Mode gelap/terang">
          <i class="theme-ico bi bi-moon-stars"></i>
        </button>
        <?php if ($cu): ?>
          <a class="btn btn-grad" href="<?= url(($cu['role']==='admin'?'admin':'user').'/dashboard.php') ?>">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        <?php else: ?>
          <a class="btn btn-ghost" href="<?= url('login.php') ?>">Masuk</a>
          <a class="btn btn-grad" href="<?= url('register.php') ?>">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
