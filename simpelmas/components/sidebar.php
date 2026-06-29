<?php
/** components/sidebar.php — sidebar dashboard
 *  Set $active (string) sebelum include untuk menandai menu aktif.
 */
$cu = current_user();
$active = $active ?? '';
$adminMenu = [
  ['dashboard',  'admin/dashboard.php', 'bi-grid-1x2-fill', 'Dashboard'],
  ['laporan',    'admin/laporan.php',   'bi-file-earmark-text-fill', 'Data Laporan'],
  ['verifikasi', 'admin/verifikasi.php','bi-shield-check', 'Verifikasi'],
  ['tanggapan',  'admin/tanggapan.php', 'bi-chat-left-text-fill', 'Tanggapan'],
  ['peta',       'admin/peta.php',      'bi-geo-alt-fill', 'Peta Laporan'],
  ['forum',      'admin/forum.php',     'bi-chat-square-dots-fill', 'Forum Diskusi'],
  ['kategori',   'admin/kategori.php',  'bi-tags-fill', 'Kategori'],
  ['bulanan',    'admin/laporan_bulanan.php', 'bi-printer-fill', 'Laporan Bulanan'],
  ['users',      'admin/users.php',     'bi-people-fill', 'Data User'],
  ['statistik',  'admin/statistik.php', 'bi-bar-chart-fill', 'Statistik'],
];
$userMenu = [
  ['dashboard', 'user/dashboard.php',    'bi-grid-1x2-fill', 'Dashboard'],
  ['buat',      'user/buat_laporan.php', 'bi-plus-circle-fill', 'Buat Laporan'],
  ['riwayat',   'user/riwayat.php',      'bi-clock-history', 'Riwayat Laporan'],
  ['forum',     'user/forum.php',        'bi-chat-square-dots-fill', 'Forum Diskusi'],
  ['profil',    'user/profil.php',       'bi-person-circle', 'Profil Saya'],
];
$menu = is_admin() ? $adminMenu : $userMenu;
$roleLabel = is_admin() ? 'Admin Kelurahan' : 'Masyarakat';
?>
<div class="sidebar-backdrop" onclick="toggleSidebar()"></div>
<aside class="sidebar">
  <div class="brand-row">
    <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img" alt="SIMPEL MAS">
    <div>
      <b>SIMPEL MAS</b><br>
      <small><?= $roleLabel ?></small>
    </div>
  </div>

  <div class="side-label">Menu Utama</div>
  <nav class="flex-grow-1">
    <?php foreach ($menu as $m): ?>
      <a href="<?= url($m[1]) ?>" class="side-link <?= $active === $m[0] ? 'active' : '' ?>">
        <i class="bi <?= $m[2] ?>"></i> <?= $m[3] ?>
      </a>
    <?php endforeach; ?>

    <div class="side-label">Lainnya</div>
    <?php if (!is_admin()): ?>
    <a href="<?= url('index.php') ?>" class="side-link"><i class="bi bi-house-door"></i> Beranda</a>
    <?php endif; ?>
    <a href="<?= url('logout.php') ?>" class="side-link" onclick="return konfirmasi(event, this.href, {title:'Keluar dari sistem?', text:'Anda harus login kembali untuk masuk.', icon:'warning', confirm:'Ya, keluar', color:'#ef4444'})"><i class="bi bi-box-arrow-right"></i> Keluar</a>
  </nav>

  <div class="card-soft p-3 mt-3" style="background:var(--surface-2)">
    <div class="d-flex align-items-center gap-2">
      <?php if (!empty($cu['foto_profil'])): ?>
        <img src="<?= foto_url($cu['foto_profil'], 'profil') ?>" class="avatar-circle" style="object-fit:cover" alt="">
      <?php else: ?>
        <div class="avatar-circle"><?= inisial($cu['nama']) ?></div>
      <?php endif; ?>
      <div style="min-width:0">
        <div class="fw-semibold text-truncate" style="font-size:.9rem"><?= e($cu['nama']) ?></div>
        <small class="text-muted text-truncate d-block"><?= e($cu['email']) ?></small>
      </div>
    </div>
  </div>
</aside>
