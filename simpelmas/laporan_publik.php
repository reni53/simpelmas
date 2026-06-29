<?php
/**
 * laporan_publik.php — Transparansi: daftar laporan yang sedang/sudah ditangani
 * beserta statistik publik. Identitas pelapor disamarkan (inisial).
 */
require_once __DIR__ . '/includes/functions.php';

$stat = get_statistik();

// Filter kategori (opsional)
$fKat = (int)($_GET['kategori'] ?? 0);
$kategoriAll = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

// Hanya laporan yang sudah ditangani publik (bukan menunggu verifikasi / ditolak)
$where = ["l.status IN ('Diproses','Ditindaklanjuti','Selesai')"];
$params = [];
if ($fKat > 0) { $where[] = "l.kategori_id = ?"; $params[] = $fKat; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$cs = $pdo->prepare("SELECT COUNT(*) FROM laporan l $whereSql");
$cs->execute($params);
$pg = paginate((int)$cs->fetchColumn(), 9, $_GET['page'] ?? 1);

$rows = $pdo->prepare(
    "SELECT l.id, l.judul, l.lokasi, l.status, l.created_at, k.nama_kategori, k.icon, u.nama AS pelapor
     FROM laporan l
     JOIN kategori k ON k.id = l.kategori_id
     JOIN users u ON u.id = l.user_id
     $whereSql
     ORDER BY l.created_at DESC
     LIMIT {$pg['perPage']} OFFSET {$pg['offset']}"
);
$rows->execute($params);
$laporan = $rows->fetchAll();

/** Samarkan nama: ambil inisial tiap kata, mis. "Budi Santoso" -> "B. S." */
function samar_nama($nama) {
    $p = preg_split('/\s+/', trim($nama));
    $ini = array_map(function ($w) { return mb_strtoupper(mb_substr($w, 0, 1)) . '.'; }, $p);
    return implode(' ', array_slice($ini, 0, 3));
}

$page_title = 'Laporan Publik';
include __DIR__ . '/components/head.php';
include __DIR__ . '/components/navbar.php';
?>
<header class="hero" style="padding:5rem 0 7rem">
  <div class="container position-relative" style="z-index:2">
    <div class="text-center">
      <span class="hero-badge"><i class="bi bi-bar-chart-line"></i> Transparansi</span>
      <h1 class="fw-bold mt-3">Laporan Publik</h1>
      <p class="lead text-white-50 mx-auto" style="max-width:620px">Lihat laporan warga yang sedang ditangani dan telah diselesaikan oleh Kelurahan UNUSA. Identitas pelapor kami samarkan demi privasi.</p>
    </div>
  </div>
</header>

<section class="py-5" style="margin-top:-4rem;position:relative;z-index:3">
  <div class="container">
    <!-- Statistik publik -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card-soft p-4 text-center h-100">
          <div class="stat-ic mx-auto mb-2" style="background:rgba(37,99,235,.12);color:#2563eb"><i class="bi bi-file-earmark-text"></i></div>
          <h3 class="fw-bold mb-0"><?= $stat['total'] ?></h3>
          <small class="text-muted">Total Laporan</small>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card-soft p-4 text-center h-100">
          <div class="stat-ic mx-auto mb-2" style="background:rgba(245,158,11,.12);color:#f59e0b"><i class="bi bi-arrow-repeat"></i></div>
          <h3 class="fw-bold mb-0"><?= $stat['diproses'] ?></h3>
          <small class="text-muted">Sedang Ditangani</small>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card-soft p-4 text-center h-100">
          <div class="stat-ic mx-auto mb-2" style="background:rgba(16,185,129,.12);color:#10b981"><i class="bi bi-check2-circle"></i></div>
          <h3 class="fw-bold mb-0"><?= $stat['selesai'] ?></h3>
          <small class="text-muted">Selesai</small>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card-soft p-4 text-center h-100">
          <div class="stat-ic mx-auto mb-2" style="background:rgba(139,92,246,.12);color:#8b5cf6"><i class="bi bi-people"></i></div>
          <h3 class="fw-bold mb-0"><?= $stat['pengguna'] ?></h3>
          <small class="text-muted">Warga Terdaftar</small>
        </div>
      </div>
    </div>

    <!-- Filter kategori -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h5 class="fw-bold mb-0"><i class="bi bi-list-task me-2 text-primary"></i>Daftar Laporan Ditangani</h5>
      <form method="GET" class="d-flex gap-2">
        <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="0">Semua Kategori</option>
          <?php foreach ($kategoriAll as $k): ?>
            <option value="<?= $k['id'] ?>" <?= $fKat===(int)$k['id']?'selected':'' ?>><?= e($k['nama_kategori']) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if (!$laporan): ?>
      <div class="card-soft p-5 text-center text-muted">
        <i class="bi bi-inbox" style="font-size:2.4rem"></i>
        <p class="mt-2 mb-0">Belum ada laporan yang ditangani pada kategori ini.</p>
      </div>
    <?php else: ?>
    <div class="row g-3">
      <?php foreach ($laporan as $l): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card-soft p-4 h-100">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="badge bg-secondary-subtle text-secondary"><i class="bi <?= e($l['icon']) ?> me-1"></i><?= e($l['nama_kategori']) ?></span>
            <?= status_badge($l['status']) ?>
          </div>
          <div class="small text-primary fw-semibold mb-1"><i class="bi bi-hash"></i><?= e(kode_laporan($l['id'], $l['created_at'])) ?></div>
          <h6 class="fw-bold mb-1"><?= e($l['judul']) ?></h6>
          <p class="text-muted small mb-3"><i class="bi bi-geo-alt me-1"></i><?= e($l['lokasi']) ?></p>
          <div class="d-flex justify-content-between align-items-center small text-muted border-top pt-2">
            <span><i class="bi bi-person-circle me-1"></i>Pelapor: <?= e(samar_nama($l['pelapor'])) ?></span>
            <span><?= tgl_id_short($l['created_at']) ?></span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?= render_pagination($pg['page'], $pg['pages']) ?>
    <?php endif; ?>

    <div class="text-center mt-5">
      <p class="text-muted mb-2">Punya keluhan atau aspirasi untuk lingkungan Anda?</p>
      <a href="<?= url('register.php') ?>" class="btn btn-grad px-4"><i class="bi bi-plus-circle me-1"></i>Buat Laporan Sekarang</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/components/footer.php'; ?>
<?php include __DIR__ . '/components/scripts.php'; ?>
