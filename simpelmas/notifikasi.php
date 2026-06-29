<?php
/**
 * notifikasi.php — Pusat notifikasi (warga & admin).
 * - ?baca=ID        : tandai satu notifikasi dibaca lalu menuju tautannya
 * - ?baca_semua=1   : tandai semua dibaca
 * - tanpa parameter : tampilkan daftar semua notifikasi
 */
require_once __DIR__ . '/includes/functions.php';
require_login();
$cu = current_user();

if (isset($_GET['baca'])) {
    $id = (int)$_GET['baca'];
    $s = $pdo->prepare("SELECT url FROM notifikasi WHERE id=? AND user_id=?");
    $s->execute([$id, $cu['id']]);
    $row = $s->fetch();
    if ($row) {
        $pdo->prepare("UPDATE notifikasi SET is_read=1 WHERE id=? AND user_id=?")->execute([$id, $cu['id']]);
        redirect($row['url'] ?: (is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
    }
    redirect('notifikasi.php');
}
if (isset($_GET['baca_semua'])) {
    $pdo->prepare("UPDATE notifikasi SET is_read=1 WHERE user_id=?")->execute([$cu['id']]);
    set_flash('success', 'Semua notifikasi ditandai telah dibaca.');
    redirect('notifikasi.php');
}

$page = max(1, (int)($_GET['page'] ?? 1));
$ct = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id=?");
$ct->execute([$cu['id']]);
$pg = paginate((int)$ct->fetchColumn(), 15, $page);
$st = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$st->execute([$cu['id']]);
$items = $st->fetchAll();

$page_title  = 'Notifikasi';
$topbar_title = 'Notifikasi';
$active = '';
include __DIR__ . '/components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/components/topbar.php'; ?>
    <div class="dash-content">

      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-bell me-2"></i>Semua Notifikasi</h6>
        <?php if ($items): ?>
        <a href="<?= url('notifikasi.php?baca_semua=1') ?>" class="btn btn-ghost btn-sm"><i class="bi bi-check2-all me-1"></i>Tandai semua dibaca</a>
        <?php endif; ?>
      </div>

      <div class="panel reveal">
        <div class="panel-body p-0">
          <?php if (!$items): ?>
            <div class="empty-state py-5"><i class="bi bi-bell-slash"></i><p class="mt-2 mb-0">Belum ada notifikasi.</p></div>
          <?php else: ?>
          <div class="notif-list">
            <?php foreach ($items as $n): ?>
            <a href="<?= url('notifikasi.php?baca='.$n['id']) ?>" class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
              <div class="notif-ic"><i class="bi bi-<?= $n['is_read'] ? 'bell' : 'bell-fill' ?>"></i></div>
              <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold small"><?= e($n['judul']) ?></div>
                <div class="text-muted small text-truncate"><?= e($n['pesan']) ?></div>
                <small class="text-muted"><?= tgl_id($n['created_at']) ?></small>
              </div>
              <?php if (!$n['is_read']): ?><span class="notif-new-dot"></span><?php endif; ?>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?= render_pagination($pg['page'], $pg['pages']) ?>

    </div>
  </main>
</div>
<?php include __DIR__ . '/components/scripts.php'; ?>
