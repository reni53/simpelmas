<?php
/**
 * admin/detail.php — Detail laporan (sisi admin)
 * Menampilkan bukti laporan, progress tracker, dan SELURUH tanggapan + foto bukti.
 * Admin dapat melihat semua bukti yang juga dilihat warga.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);

// Admin boleh melihat laporan siapa pun
$stmt = $pdo->prepare(
    "SELECT l.*, k.nama_kategori, k.icon, u.nama AS pelapor, u.email AS pelapor_email
     FROM laporan l
     JOIN kategori k ON k.id = l.kategori_id
     JOIN users u ON u.id = l.user_id
     WHERE l.id = ?"
);
$stmt->execute([$id]);
$lap = $stmt->fetch();

if (!$lap) {
    set_flash('danger', 'Laporan tidak ditemukan.');
    redirect('admin/laporan.php');
}
$cu = current_user();

// --- Kirim komentar/diskusi pada laporan (admin) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['komentar_laporan'])) {
    $isi = trim($_POST['komentar_laporan']);
    if ($isi !== '') {
        $pdo->prepare("INSERT INTO laporan_komentar (laporan_id, user_id, isi) VALUES (?,?,?)")
            ->execute([$id, $cu['id'], $isi]);
        buat_notifikasi($pdo, $lap['user_id'], 'Balasan petugas pada laporan',
            kode_laporan($id, $lap['created_at']) . ' — petugas membalas diskusi laporan Anda.',
            'user/detail.php?id=' . $id);
        log_aktivitas($cu['id'], "Membalas diskusi laporan #$id");
        set_flash('success', 'Komentar terkirim ke pelapor.');
    }
    redirect('admin/detail.php?id=' . $id);
}

// Diskusi/balasan dua arah
$kq = $pdo->prepare("SELECT lk.*, u.nama, u.role, u.foto_profil
                     FROM laporan_komentar lk JOIN users u ON u.id=lk.user_id
                     WHERE lk.laporan_id=? ORDER BY lk.created_at ASC");
$kq->execute([$id]);
$komentarList = $kq->fetchAll();

$st = $pdo->prepare(
    "SELECT t.*, u.nama AS admin_nama
     FROM tanggapan t
     JOIN users u ON u.id = t.admin_id
     WHERE t.laporan_id = ?
     ORDER BY t.created_at ASC"
);
$st->execute([$id]);
$tanggapan = $st->fetchAll();

// Penilaian warga (jika ada)
$pn = $pdo->prepare("SELECT p.*, u.nama AS warga FROM penilaian p JOIN users u ON u.id=p.user_id WHERE p.laporan_id=?");
$pn->execute([$id]);
$penilaian = $pn->fetch();

// Lampiran bukti (foto/video)
$lm = $pdo->prepare("SELECT * FROM lampiran WHERE laporan_id=? ORDER BY FIELD(tipe,'foto','video'), id ASC");
$lm->execute([$id]);
$lampiran = $lm->fetchAll();

$steps   = ['Menunggu Verifikasi', 'Diproses', 'Ditindaklanjuti', 'Selesai'];
$curIdx  = status_progress($lap['status']);
$ditolak = $lap['status'] === 'Ditolak';

$page_title  = 'Detail Laporan';
$topbar_title = 'Detail Laporan';
$active = 'laporan';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <a href="<?= url('admin/laporan.php') ?>" class="btn btn-ghost btn-sm">
          <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Laporan
        </a>
        <?php if (!in_array($lap['status'], ['Selesai','Ditolak'])): ?>
          <a href="<?= url('admin/tanggapan.php') ?>" class="btn btn-grad btn-sm">
            <i class="bi bi-reply me-1"></i>Beri Tanggapan
          </a>
        <?php endif; ?>
      </div>

      <!-- Progress tracker -->
      <div class="panel mb-4 reveal">
        <div class="panel-head">
          <h6 class="mb-0"><i class="bi bi-signpost-split me-2"></i>Status Penanganan</h6>
          <?= status_badge($lap['status']) ?>
        </div>
        <div class="panel-body">
          <?php if ($ditolak): ?>
            <div class="alert-soft danger">
              <i class="bi bi-x-circle-fill me-2"></i>
              Laporan ini <b>Ditolak</b>. Alasan tercatat pada tanggapan di bawah.
            </div>
          <?php else:
            $pct = $curIdx <= 0 ? 0 : ($curIdx / (count($steps) - 1)) * 88; ?>
            <div class="tracker">
              <div class="bar" style="width:<?= $pct ?>%"></div>
              <?php foreach ($steps as $i => $s):
                $state = $i <= $curIdx ? 'done' : ''; ?>
                <div class="tk-step <?= $state ?>">
                  <div class="tk-dot"><i class="bi <?= $i < $curIdx ? 'bi-check-lg' : status_icon($s) ?>"></i></div>
                  <small><?= $s ?></small>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-4">
        <!-- Detail laporan -->
        <div class="col-lg-7">
          <div class="panel h-100 reveal">
            <div class="panel-head">
              <h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Detail Laporan</h6>
            </div>
            <div class="panel-body">
              <?php if ($lampiran): ?>
                <div class="gallery mb-2">
                  <?php foreach ($lampiran as $lp): ?>
                    <?php if ($lp['tipe'] === 'video'): ?>
                      <video class="gallery-video" controls preload="metadata" src="<?= foto_url($lp['file'], 'laporan') ?>"></video>
                    <?php else: ?>
                      <img class="gallery-img" src="<?= foto_url($lp['file'], 'laporan') ?>" alt="Foto bukti"
                           onclick="window.open(this.src)">
                    <?php endif; ?>
                  <?php endforeach; ?>
                </div>
                <div class="text-muted small fw-semibold mb-3"><i class="bi bi-paperclip me-1"></i>Bukti dari pelapor (<?= count($lampiran) ?> lampiran)</div>
              <?php else: ?>
                <img src="<?= foto_url($lap['foto_laporan']) ?>" class="img-detail mb-2" alt="Foto bukti">
                <div class="text-muted small fw-semibold mb-3"><i class="bi bi-camera me-1"></i>Foto bukti dari pelapor</div>
              <?php endif; ?>
              <span class="chip mb-2"><i class="bi <?= e($lap['icon']) ?> me-1"></i><?= e($lap['nama_kategori']) ?></span>
              <h4 class="fw-bold mb-1"><?= e($lap['judul']) ?></h4>
              <div class="mb-2"><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-hash me-1"></i><?= e(kode_laporan($lap['id'], $lap['created_at'])) ?></span></div>
              <div class="meta-grid mb-3">
                <div><i class="bi bi-person"></i> <span><?= e($lap['pelapor']) ?> (<?= e($lap['pelapor_email']) ?>)</span></div>
                <div><i class="bi bi-geo-alt"></i> <span><?= e($lap['lokasi']) ?></span></div>
                <div><i class="bi bi-calendar-event"></i> <span>Kejadian: <?= tgl_id_short($lap['tanggal_kejadian']) ?></span></div>
                <div><i class="bi bi-clock-history"></i> <span>Dilaporkan: <?= tgl_id($lap['created_at']) ?></span></div>
              </div>
              <p class="text-body" style="white-space:pre-line"><?= e($lap['deskripsi']) ?></p>
              <?php if (!empty($lap['latitude']) && !empty($lap['longitude'])):
                $glat=(float)$lap['latitude']; $glng=(float)$lap['longitude']; ?>
              <div class="mt-3">
                <label class="fw-semibold small d-block mb-1"><i class="bi bi-pin-map-fill text-primary me-1"></i>Titik Lokasi Kejadian</label>
                <iframe class="map-embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        src="https://maps.google.com/maps?q=<?= $glat ?>,<?= $glng ?>&z=17&hl=id&output=embed"></iframe>
                <a class="btn btn-ghost btn-sm mt-2" target="_blank" rel="noopener"
                   href="https://www.google.com/maps/search/?api=1&query=<?= $glat ?>,<?= $glng ?>">
                   <i class="bi bi-box-arrow-up-right me-1"></i>Buka di Google Maps</a>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Timeline tanggapan + semua bukti -->
        <div class="col-lg-5">
          <div class="panel h-100 reveal">
            <div class="panel-head">
              <h6 class="mb-0"><i class="bi bi-chat-left-dots me-2"></i>Riwayat Tanggapan & Bukti</h6>
            </div>
            <div class="panel-body">
              <?php if (!$tanggapan): ?>
                <div class="empty-state py-4">
                  <i class="bi bi-hourglass-split"></i>
                  <p class="mt-2 mb-0 small">Belum ada tanggapan. Laporan ini belum diverifikasi.</p>
                </div>
              <?php else: ?>
                <div class="vtimeline">
                  <?php foreach ($tanggapan as $t): ?>
                    <div class="vt-item">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <b class="small"><?= e($t['admin_nama']) ?></b>
                        <?php if (!empty($t['status_set'])): ?>
                          <?= status_badge($t['status_set']) ?>
                        <?php endif; ?>
                      </div>
                      <p class="mb-2 small" style="color:var(--text)"><?= e($t['isi_tanggapan']) ?></p>
                      <?php if (!empty($t['foto_penyelesaian'])): ?>
                        <img src="<?= foto_url($t['foto_penyelesaian'], 'penyelesaian') ?>"
                             class="img-fluid rounded-3 mb-2" alt="Foto bukti"
                             style="cursor:zoom-in;max-height:180px" onclick="window.open(this.src)">
                        <div class="text-success small fw-semibold">
                          <i class="bi bi-camera me-1"></i><?= label_foto($t['status_set'] ?? '') ?>
                        </div>
                      <?php endif; ?>
                      <small class="text-muted d-block mt-1"><?= tgl_id($t['created_at']) ?></small>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <?php if ($penilaian): ?>
      <!-- Penilaian warga -->
      <div class="panel mt-4 reveal">
        <div class="panel-head">
          <h6 class="mb-0"><i class="bi bi-star-fill me-2"></i>Penilaian Warga atas Perbaikan</h6>
          <?php [$lbl, $cls] = rating_label($penilaian['rating']); ?>
          <span class="<?= $cls ?>"><?= $lbl ?></span>
        </div>
        <div class="panel-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <?= bintang($penilaian['rating'], '1.3rem') ?>
            <b class="fs-5"><?= (int)$penilaian['rating'] ?>/5</b>
          </div>
          <?php if (!empty($penilaian['komentar'])): ?>
            <p class="mb-1" style="color:var(--text)">“<?= e($penilaian['komentar']) ?>”</p>
          <?php endif; ?>
          <small class="text-muted">oleh <?= e($penilaian['warga']) ?> · <?= tgl_id($penilaian['created_at']) ?></small>
        </div>
      </div>
      <?php endif; ?>

      <!-- Diskusi / balasan dua arah -->
      <div class="panel reveal mt-1">
        <div class="panel-head"><h6 class="mb-0"><i class="bi bi-chat-dots me-2 text-primary"></i>Diskusi dengan Pelapor</h6></div>
        <div class="panel-body">
          <?php if (!$komentarList): ?>
            <p class="text-muted small mb-3">Belum ada diskusi. Anda dapat menulis pesan kepada pelapor di sini (mis. meminta detail tambahan).</p>
          <?php else: ?>
          <div class="lk-thread mb-3">
            <?php foreach ($komentarList as $c): $isAdmin = ($c['role']==='admin'); ?>
              <div class="lk-item <?= $isAdmin ? 'lk-admin' : 'lk-user' ?>">
                <div class="lk-bubble">
                  <div class="lk-meta">
                    <span class="fw-semibold"><?= $isAdmin ? '<i class="bi bi-shield-check me-1"></i>' : '' ?><?= e($c['nama']) ?></span>
                    <?php if ($isAdmin): ?><span class="badge bg-primary-subtle text-primary ms-1">Petugas</span><?php endif; ?>
                    <span class="text-muted ms-2"><?= tgl_id($c['created_at']) ?></span>
                  </div>
                  <div class="lk-text" style="white-space:pre-line"><?= e($c['isi']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <form method="POST" class="d-flex gap-2 align-items-end">
            <?= csrf_field() ?>
            <div class="flex-grow-1">
              <textarea name="komentar_laporan" class="form-control" rows="2" placeholder="Tulis balasan untuk pelapor..." required></textarea>
            </div>
            <button class="btn btn-grad"><i class="bi bi-send"></i></button>
          </form>
        </div>
      </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
