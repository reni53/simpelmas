<?php
/** components/topbar.php — topbar dashboard
 *  Set $topbar_title sebelum include.
 */
$cu = current_user();
$topbar_title = $topbar_title ?? 'Dashboard';
// Notifikasi in-app
$notifItems  = notif_terbaru($pdo, $cu['id'], 8);
$notifUnread = notif_belum_dibaca($pdo, $cu['id']);
?>
<div class="topbar">
  <div class="d-flex align-items-center gap-3">
    <button class="icon-btn menu-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <div>
      <h5 class="mb-0 fw-bold"><?= e($topbar_title) ?></h5>
      <small class="text-muted">Halo, <?= e(explode(' ', $cu['nama'])[0]) ?></small>
    </div>
  </div>
  <div class="d-flex align-items-center gap-2">
    <button class="icon-btn" onclick="toggleTheme()"><i class="theme-ico bi bi-moon-stars"></i></button>
    <div class="dropdown">
      <button class="icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Notifikasi">
        <i class="bi bi-bell"></i>
        <?php if ($notifUnread > 0): ?><span class="bell-badge"><?= $notifUnread > 9 ? '9+' : $notifUnread ?></span><?php endif; ?>
      </button>
      <div class="dropdown-menu dropdown-menu-end shadow border-0 notif-dropdown">
        <div class="notif-head">
          <span class="fw-bold small"><i class="bi bi-bell me-1"></i>Notifikasi</span>
          <?php if ($notifUnread > 0): ?>
          <a href="<?= url('notifikasi.php?baca_semua=1') ?>" class="small text-decoration-none">Tandai semua</a>
          <?php endif; ?>
        </div>
        <?php if (!$notifItems): ?>
          <div class="notif-empty"><i class="bi bi-bell-slash fs-4 d-block mb-1"></i>Belum ada notifikasi.</div>
        <?php else: ?>
        <div class="notif-list">
          <?php foreach ($notifItems as $n): ?>
          <a href="<?= url('notifikasi.php?baca='.$n['id']) ?>" class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
            <span class="notif-ic"><i class="bi bi-<?= $n['is_read'] ? 'bell' : 'bell-fill' ?>"></i></span>
            <span class="flex-grow-1 min-w-0">
              <span class="fw-semibold small d-block"><?= e($n['judul']) ?></span>
              <span class="text-muted small d-block text-truncate"><?= e($n['pesan']) ?></span>
              <small class="text-muted"><?= tgl_id_short($n['created_at']) ?></small>
            </span>
            <?php if (!$n['is_read']): ?><span class="notif-new-dot"></span><?php endif; ?>
          </a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="notif-foot"><a href="<?= url('notifikasi.php') ?>" class="small text-decoration-none">Lihat semua notifikasi</a></div>
      </div>
    </div>
    <div class="dropdown">
      <button class="icon-btn" data-bs-toggle="dropdown" style="width:auto;padding:0 .5rem;gap:.5rem">
        <?php if (!empty($cu['foto_profil'])): ?>
          <img src="<?= foto_url($cu['foto_profil'], 'profil') ?>" class="avatar-circle" style="width:30px;height:30px;object-fit:cover" alt="">
        <?php else: ?>
          <span class="avatar-circle" style="width:30px;height:30px;font-size:.75rem"><?= inisial($cu['nama']) ?></span>
        <?php endif; ?>
        <i class="bi bi-chevron-down small"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:14px">
        <li><h6 class="dropdown-header"><?= e($cu['nama']) ?></h6></li>
        <?php if (!is_admin()): ?>
        <li><a class="dropdown-item" href="<?= url('user/profil.php') ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
        <li><a class="dropdown-item" href="<?= url('index.php') ?>"><i class="bi bi-house me-2"></i>Beranda</a></li>
        <?php endif; ?>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>" onclick="return konfirmasi(event, this.href, {title:'Keluar dari sistem?', text:'Anda harus login kembali untuk masuk.', icon:'warning', confirm:'Ya, keluar', color:'#ef4444'})"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
      </ul>
    </div>
  </div>
</div>
