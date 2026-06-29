<?php
/**
 * admin/forum.php — Pantau Forum Diskusi Warga
 * Admin bisa melihat semua topik & komentar, menyembunyikan konten kasar.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

/* helper upload foto forum */
function upload_foto_forum($field) {
    if (empty($_FILES[$field]['name'])) return null;
    $up = upload_lampiran($_FILES[$field], 'forum');
    return ($up['success'] && $up['tipe'] === 'foto') ? $up['filename'] : null;
}

/* ── Admin membuat topik baru ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'topik') {
    $judul = trim($_POST['judul'] ?? '');
    $isi   = trim($_POST['isi'] ?? '');
    if ($judul !== '' && strlen($isi) >= 10) {
        $foto = upload_foto_forum('foto');
        $pdo->prepare("INSERT INTO forum_topik (user_id,judul,isi,foto) VALUES (?,?,?,?)")
            ->execute([$cu['id'], $judul, $isi, $foto]);
        log_aktivitas($cu['id'], 'Membuat topik forum (admin): ' . mb_substr($judul, 0, 60));
        set_flash('success', 'Topik berhasil diposting.');
    } else {
        set_flash('danger', 'Judul dan isi topik wajib diisi (min 10 karakter).');
    }
    redirect('admin/forum.php');
}

/* ── Admin menambah komentar pada topik ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'komentar') {
    $tid = (int)($_POST['topik_id'] ?? 0);
    $isi = trim($_POST['isi'] ?? '');
    if ($tid > 0 && strlen($isi) >= 2) {
        $foto = upload_foto_forum('foto');
        $pdo->prepare("INSERT INTO forum_komentar (topik_id,user_id,isi,foto) VALUES (?,?,?,?)")
            ->execute([$tid, $cu['id'], $isi, $foto]);
    }
    redirect('admin/forum.php?t=' . $tid);
}

/* ── Sembunyikan / tampilkan kembali topik ── */
if (isset($_POST['hide_topik'])) {
    $id = (int)$_POST['hide_topik'];
    $pdo->prepare("UPDATE forum_topik SET is_hidden=1 WHERE id=?")->execute([$id]);
    log_aktivitas($cu['id'], "Menyembunyikan topik forum #$id");
    set_flash('success', 'Topik disembunyikan dari forum.');
    redirect('admin/forum.php');
}
if (isset($_POST['show_topik'])) {
    $id = (int)$_POST['show_topik'];
    $pdo->prepare("UPDATE forum_topik SET is_hidden=0 WHERE id=?")->execute([$id]);
    set_flash('success', 'Topik ditampilkan kembali.');
    redirect('admin/forum.php');
}
/* ── Sembunyikan / tampilkan kembali komentar ── */
if (isset($_POST['hide_kom'])) {
    $id = (int)$_POST['hide_kom'];
    $pdo->prepare("UPDATE forum_komentar SET is_hidden=1 WHERE id=?")->execute([$id]);
    log_aktivitas($cu['id'], "Menyembunyikan komentar forum #$id");
    set_flash('success', 'Komentar disembunyikan.');
    redirect('admin/forum.php' . (isset($_POST['t']) ? '?t='.(int)$_POST['t'] : ''));
}
if (isset($_POST['show_kom'])) {
    $id = (int)$_POST['show_kom'];
    $pdo->prepare("UPDATE forum_komentar SET is_hidden=0 WHERE id=?")->execute([$id]);
    set_flash('success', 'Komentar ditampilkan kembali.');
    redirect('admin/forum.php' . (isset($_POST['t']) ? '?t='.(int)$_POST['t'] : ''));
}
/* ── Hapus permanen ── */
if (isset($_POST['del_topik'])) {
    $id = (int)$_POST['del_topik'];
    $pdo->prepare("DELETE FROM forum_topik WHERE id=?")->execute([$id]); // komentar ikut terhapus (FK cascade)
    log_aktivitas($cu['id'], "Menghapus topik forum #$id");
    set_flash('success', 'Topik beserta komentarnya dihapus permanen.');
    redirect('admin/forum.php');
}
if (isset($_POST['del_kom'])) {
    $id = (int)$_POST['del_kom'];
    $pdo->prepare("DELETE FROM forum_komentar WHERE id=?")->execute([$id]);
    log_aktivitas($cu['id'], "Menghapus komentar forum #$id");
    set_flash('success', 'Komentar dihapus permanen.');
    redirect('admin/forum.php' . (isset($_POST['t']) ? '?t='.(int)$_POST['t'] : ''));
}

/* ── Filter tanggal / bulan / tahun ── */
$fTahun   = (int)($_GET['f_tahun'] ?? 0);
$fBulan   = (int)($_GET['f_bulan'] ?? 0);
$fTanggal = (int)($_GET['f_tanggal'] ?? 0);
$fCari    = trim($_GET['q'] ?? '');
$where = []; $params = [];
if ($fTahun > 0)   { $where[] = "YEAR(t.created_at)=?";  $params[] = $fTahun; }
if ($fBulan > 0)   { $where[] = "MONTH(t.created_at)=?"; $params[] = $fBulan; }
if ($fTanggal > 0) { $where[] = "DAY(t.created_at)=?";   $params[] = $fTanggal; }
if ($fCari !== '') { $where[] = "(t.judul LIKE ? OR t.isi LIKE ?)"; $params[] = "%$fCari%"; $params[] = "%$fCari%"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$tahunOpsi = $pdo->query("SELECT DISTINCT YEAR(created_at) y FROM forum_topik ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN);
$bulanId = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

// Hitung total topik (untuk paginasi)
$cq = $pdo->prepare("SELECT COUNT(*) FROM forum_topik t $whereSql");
$cq->execute($params);
$pg = paginate((int)$cq->fetchColumn(), 6, $_GET['page'] ?? 1);

// Semua topik (termasuk tersembunyi agar admin bisa memantau) + filter tanggal
$tq = $pdo->prepare(
    "SELECT t.*, u.nama AS penulis,
            (SELECT COUNT(*) FROM forum_komentar k WHERE k.topik_id=t.id) AS jml_komentar,
            (SELECT COUNT(*) FROM forum_komentar k WHERE k.topik_id=t.id AND k.is_hidden=1) AS jml_hidden
     FROM forum_topik t JOIN users u ON u.id=t.user_id
     $whereSql
     ORDER BY t.is_hidden ASC, t.created_at DESC
     LIMIT {$pg['perPage']} OFFSET {$pg['offset']}"
);
$tq->execute($params);
$topik = $tq->fetchAll();

$aktifId = (int)($_GET['t'] ?? 0);
$komentar = []; $topikAktif = null;
if ($aktifId) {
    $st = $pdo->prepare("SELECT t.*,u.nama AS penulis FROM forum_topik t JOIN users u ON u.id=t.user_id WHERE t.id=?");
    $st->execute([$aktifId]); $topikAktif = $st->fetch();
    if ($topikAktif) {
        $sk = $pdo->prepare("SELECT k.*,u.nama AS penulis FROM forum_komentar k JOIN users u ON u.id=k.user_id WHERE k.topik_id=? ORDER BY k.created_at ASC");
        $sk->execute([$aktifId]); $komentar = $sk->fetchAll();
    }
}

$totalHidden = (int)$pdo->query("SELECT COUNT(*) FROM forum_topik WHERE is_hidden=1")->fetchColumn()
             + (int)$pdo->query("SELECT COUNT(*) FROM forum_komentar WHERE is_hidden=1")->fetchColumn();

$page_title  = 'Pantau Forum';
$topbar_title = 'Pantau Forum Diskusi';
$active = 'forum';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="alert-soft info mb-4 reveal d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-eye me-2"></i>Admin dapat memantau seluruh diskusi dan menyembunyikan konten yang melanggar norma atau mengandung kata kasar.</span>
        <?php if ($totalHidden > 0): ?>
          <span class="badge-status danger"><?= $totalHidden ?> konten disembunyikan</span>
        <?php endif; ?>
      </div>

      <div class="row g-4">

        <!-- Daftar topik -->
        <div class="col-lg-<?= $topikAktif ? '4' : '8 offset-lg-2' ?>">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-chat-square-dots me-2"></i>Semua Topik (<?= count($topik) ?>)</h6>
            <button class="btn btn-grad btn-sm" data-bs-toggle="modal" data-bs-target="#modalTopik"><i class="bi bi-plus me-1"></i>Buat Topik</button>
          </div>

          <!-- Filter tanggal/bulan/tahun + pencarian -->
          <form class="forum-filter mb-3" method="GET">
            <?php if ($aktifId): ?><input type="hidden" name="t" value="<?= $aktifId ?>"><?php endif; ?>
            <input type="text" name="q" class="form-control form-control-sm" style="min-width:140px" placeholder="Cari topik..." value="<?= e($fCari) ?>">
            <select name="f_tanggal" class="form-select form-select-sm">
              <option value="0">Tgl</option>
              <?php for ($d=1;$d<=31;$d++): ?><option value="<?= $d ?>" <?= $fTanggal===$d?'selected':'' ?>><?= $d ?></option><?php endfor; ?>
            </select>
            <select name="f_bulan" class="form-select form-select-sm">
              <option value="0">Semua Bulan</option>
              <?php foreach ($bulanId as $n=>$nm): ?><option value="<?= $n ?>" <?= $fBulan===$n?'selected':'' ?>><?= $nm ?></option><?php endforeach; ?>
            </select>
            <select name="f_tahun" class="form-select form-select-sm">
              <option value="0">Semua Tahun</option>
              <?php foreach ($tahunOpsi as $y): ?><option value="<?= $y ?>" <?= $fTahun===(int)$y?'selected':'' ?>><?= $y ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-grad btn-sm"><i class="bi bi-funnel"></i></button>
            <a href="<?= url('admin/forum.php'.($aktifId?'?t='.$aktifId:'')) ?>" class="btn btn-ghost btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
          </form>

          <?php if (!$topik): ?>
            <div class="panel"><div class="empty-state py-4"><i class="bi bi-search"></i><p class="mt-2 mb-0 small">Tidak ada topik pada periode ini.</p></div></div>
          <?php endif; ?>
          <?php foreach ($topik as $t): ?>
          <div class="forum-card <?= $t['is_hidden']?'forum-hidden':'' ?> <?= $aktifId===$t['id']?'active':'' ?> mb-2">
            <a href="<?= url('admin/forum.php?t='.$t['id']) ?>" class="stretched-link text-decoration-none text-reset"></a>
            <div class="d-flex justify-content-between align-items-start mb-1">
              <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="avatar-circle flex-shrink-0" style="width:32px;height:32px;font-size:.7rem"><?= inisial($t['penulis']) ?></div>
                <div class="min-w-0">
                  <div class="fw-semibold small text-truncate"><?= e($t['judul']) ?></div>
                  <small class="text-muted"><?= e($t['penulis']) ?> · <?= tgl_id_short($t['created_at']) ?></small>
                </div>
              </div>
              <?php if ($t['is_hidden']): ?>
                <span class="badge-status danger flex-shrink-0 ms-1">Tersembunyi</span>
              <?php endif; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-1">
              <small class="text-muted"><i class="bi bi-chat me-1"></i><?= (int)$t['jml_komentar'] ?> komentar
                <?= $t['jml_hidden']>0 ? '<span class="text-danger">('.$t['jml_hidden'].' disembunyikan)</span>' : '' ?></small>
              <div class="d-flex gap-1" style="position:relative;z-index:2">
                <?php if ($t['is_hidden']): ?>
                  <a href="<?= url('admin/forum.php?show_topik='.$t['id']) ?>" class="btn btn-ghost btn-sm" title="Tampilkan" onclick="return konfirmasi(event, this.href, {title:'Tampilkan kembali?', text:'Konten akan terlihat oleh warga lagi.', confirm:'Tampilkan'})"><i class="bi bi-eye"></i></a>
                <?php else: ?>
                  <a href="<?= url('admin/forum.php?hide_topik='.$t['id']) ?>" class="btn btn-ghost btn-sm text-warning" title="Sembunyikan" onclick="return konfirmasi(event, this.href, {title:'Sembunyikan topik?', text:'Topik tidak akan terlihat oleh warga.', icon:'warning', confirm:'Sembunyikan', color:'#f59e0b'})"><i class="bi bi-eye-slash"></i></a>
                <?php endif; ?>
                <a href="<?= url('admin/forum.php?del_topik='.$t['id']) ?>" class="btn btn-ghost btn-sm text-danger" title="Hapus"
                   onclick="return konfirmasi(event, this.href, {title:'Hapus topik?', text:'Topik dan seluruh komentarnya dihapus permanen.', icon:'warning', confirm:'Ya, hapus', color:'#ef4444'})"><i class="bi bi-trash"></i></a>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
          <?= render_pagination($pg['page'], $pg['pages']) ?>
        </div>

        <!-- Detail topik + kelola komentar -->
        <?php if ($topikAktif): ?>
        <div class="col-lg-8">
          <div class="panel">
            <div class="panel-head">
              <h6 class="mb-0 fw-bold text-truncate"><?= e($topikAktif['judul']) ?><?= $topikAktif['is_hidden']?' <span class="badge-status danger ms-2">Tersembunyi</span>':'' ?></h6>
              <a href="<?= url('admin/forum.php') ?>" class="btn btn-ghost btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
            <div class="panel-body">
              <div class="forum-post forum-post-main <?= $topikAktif['is_hidden']?'forum-hidden':'' ?> mb-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <div class="avatar-circle" style="width:36px;height:36px;font-size:.8rem"><?= inisial($topikAktif['penulis']) ?></div>
                  <div class="flex-grow-1">
                    <b class="small"><?= e($topikAktif['penulis']) ?></b><br>
                    <small class="text-muted"><?= tgl_id($topikAktif['created_at']) ?></small>
                  </div>
                  <?php if ($topikAktif['is_hidden']): ?>
                    <a href="<?= url('admin/forum.php?show_topik='.$topikAktif['id'].'&t='.$topikAktif['id']) ?>" class="btn btn-ghost btn-sm" onclick="return submitPost(this.href)"><i class="bi bi-eye me-1"></i>Tampilkan</a>
                  <?php else: ?>
                    <a href="<?= url('admin/forum.php?hide_topik='.$topikAktif['id']) ?>" class="btn btn-ghost btn-sm text-warning" onclick="return konfirmasi(event, this.href, {title:'Sembunyikan topik?', text:'Topik tidak akan terlihat oleh warga.', icon:'warning', confirm:'Sembunyikan', color:'#f59e0b'})"><i class="bi bi-eye-slash me-1"></i>Sembunyikan</a>
                  <?php endif; ?>
                  <a href="<?= url('admin/forum.php?del_topik='.$topikAktif['id']) ?>" class="btn btn-ghost btn-sm text-danger" onclick="return konfirmasi(event, this.href, {title:'Hapus topik?', text:'Topik dan seluruh komentarnya dihapus permanen.', icon:'warning', confirm:'Ya, hapus', color:'#ef4444'})"><i class="bi bi-trash me-1"></i>Hapus</a>
                </div>
                <p style="white-space:pre-line;color:var(--text)"><?= e($topikAktif['isi']) ?></p>
                <?php if (!empty($topikAktif['foto'])): ?>
                  <img src="<?= foto_url($topikAktif['foto'], 'forum') ?>" class="forum-img mt-2" alt="Foto topik" onclick="window.open(this.src)">
                <?php endif; ?>
              </div>

              <?php if (!$komentar): ?>
                <div class="empty-state py-3"><i class="bi bi-chat"></i><p class="mt-2 mb-0 small">Belum ada komentar.</p></div>
              <?php else: ?>
              <div class="forum-comments">
                <?php foreach ($komentar as $k): ?>
                <div class="forum-comment <?= $k['is_hidden']?'forum-hidden':'' ?>">
                  <div class="d-flex align-items-center gap-2">
                    <div class="avatar-circle" style="width:30px;height:30px;font-size:.7rem;flex-shrink:0"><?= inisial($k['penulis']) ?></div>
                    <div class="flex-grow-1">
                      <b class="small"><?= e($k['penulis']) ?></b>
                      <?= $k['is_hidden']?'<span class="badge-status danger ms-1 small">Tersembunyi</span>':'' ?>
                      <small class="text-muted ms-1"><?= tgl_id($k['created_at']) ?></small>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                    <?php if ($k['is_hidden']): ?>
                      <a href="<?= url('admin/forum.php?show_kom='.$k['id'].'&t='.$aktifId) ?>" class="btn btn-ghost btn-sm" title="Tampilkan" onclick="return submitPost(this.href)"><i class="bi bi-eye"></i></a>
                    <?php else: ?>
                      <a href="<?= url('admin/forum.php?hide_kom='.$k['id'].'&t='.$aktifId) ?>" class="btn btn-ghost btn-sm text-warning" title="Sembunyikan" onclick="return konfirmasi(event, this.href, {title:'Sembunyikan komentar?', text:'Komentar tidak akan terlihat oleh warga.', icon:'warning', confirm:'Sembunyikan', color:'#f59e0b'})"><i class="bi bi-eye-slash"></i></a>
                    <?php endif; ?>
                      <a href="<?= url('admin/forum.php?del_kom='.$k['id'].'&t='.$aktifId) ?>" class="btn btn-ghost btn-sm text-danger" title="Hapus" onclick="return konfirmasi(event, this.href, {title:'Hapus komentar?', text:'Komentar akan dihapus permanen.', icon:'warning', confirm:'Ya, hapus', color:'#ef4444'})"><i class="bi bi-trash"></i></a>
                    </div>
                  </div>
                  <p class="mb-0 small ps-5 mt-1" style="color:var(--text)"><?= e($k['isi']) ?></p>
                  <?php if (!empty($k['foto'])): ?>
                    <img src="<?= foto_url($k['foto'], 'forum') ?>" class="forum-img mt-1" style="margin-left:2.6rem" alt="Foto komentar" onclick="window.open(this.src)">
                  <?php endif; ?>
                </div>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>

              <!-- Admin ikut berkomentar -->
              <form method="POST" enctype="multipart/form-data" class="mt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="komentar">
                <input type="hidden" name="topik_id" value="<?= $aktifId ?>">
                <textarea name="isi" class="form-control mb-2" rows="2" placeholder="Tulis komentar sebagai admin..." required></textarea>
                <div class="d-flex gap-2 align-items-center">
                  <label class="btn btn-ghost btn-sm mb-0" title="Lampirkan foto">
                    <i class="bi bi-image"></i> <span class="komen-foto-label">Foto</span>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="d-none" onchange="this.parentNode.querySelector('.komen-foto-label').textContent = this.files[0] ? this.files[0].name.slice(0,18) : 'Foto'">
                  </label>
                  <button class="btn btn-grad btn-sm ms-auto"><i class="bi bi-send me-1"></i>Kirim</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </main>
</div>

<!-- Modal buat topik (admin) -->
<div class="modal fade" id="modalTopik" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="topik">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Buat Topik Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Judul Topik</label>
            <input type="text" name="judul" class="form-control" placeholder="mis. Pengumuman kerja bakti RW 02" required>
          </div>
          <div class="mb-1">
            <label class="form-label fw-semibold small">Isi</label>
            <textarea name="isi" class="form-control" rows="4" placeholder="Tulis pengumuman / topik diskusi..." required></textarea>
          </div>
          <div class="mb-1">
            <label class="form-label fw-semibold small">Foto <span class="text-muted">(opsional)</span></label>
            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-grad"><i class="bi bi-send me-1"></i>Posting</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
