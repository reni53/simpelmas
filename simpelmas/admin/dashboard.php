<?php
/**
 * admin/dashboard.php — Dashboard Admin Kelurahan
 * Statistik realtime, grafik Chart.js, laporan terbaru.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

// Statistik utama
$total    = (int)$pdo->query("SELECT COUNT(*) FROM laporan")->fetchColumn();
$baru     = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Menunggu Verifikasi'")->fetchColumn();
$proses   = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status IN ('Diproses','Ditindaklanjuti')")->fetchColumn();
$selesai  = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Selesai'")->fetchColumn();
$pengguna = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();

// Data grafik: jumlah per status
$statusRows = $pdo->query(
    "SELECT status, COUNT(*) jml FROM laporan GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$statusList = ['Menunggu Verifikasi','Diproses','Ditindaklanjuti','Selesai','Ditolak'];
$statusData = array_map(fn($s) => (int)($statusRows[$s] ?? 0), $statusList);

// Data grafik: jumlah per kategori
$katRows = $pdo->query(
    "SELECT k.nama_kategori, COUNT(l.id) jml
     FROM kategori k LEFT JOIN laporan l ON l.kategori_id=k.id
     GROUP BY k.id ORDER BY jml DESC"
)->fetchAll();
$katLabels = array_column($katRows, 'nama_kategori');
$katData   = array_map('intval', array_column($katRows, 'jml'));

// Laporan terbaru
$terbaru = $pdo->query(
    "SELECT l.*, u.nama AS pelapor, k.nama_kategori
     FROM laporan l
     JOIN users u ON u.id=l.user_id
     JOIN kategori k ON k.id=l.kategori_id
     ORDER BY l.created_at DESC LIMIT 6"
)->fetchAll();

$page_title  = 'Dashboard Admin';
$topbar_title = 'Dashboard';
$active = 'dashboard';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <!-- Banner -->
      <div class="panel mb-4 reveal" style="background:var(--grad-hero);color:#fff;border:none">
        <div class="panel-body d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div>
            <h4 class="fw-bold mb-1">Selamat datang, <?= e(explode(' ', $cu['nama'])[0]) ?>!</h4>
            <p class="mb-0" style="color:rgba(255,255,255,.85)">Pantau dan kelola laporan masyarakat Kelurahan secara realtime.</p>
          </div>
          <a href="<?= url('admin/verifikasi.php') ?>" class="btn btn-grad" style="background:#fff;color:var(--blue-700) !important">
            <i class="bi bi-shield-check me-1"></i> Verifikasi Laporan
          </a>
        </div>
      </div>

      <!-- Stat tiles -->
      <div class="row g-3 mb-4">
        <?php
        $tiles = [
          ['bi-collection-fill','bg-blue',   $total,   'Total Laporan'],
          ['bi-hourglass-split','bg-amber',  $baru,    'Menunggu Verifikasi'],
          ['bi-gear-fill','bg-violet',       $proses,  'Sedang Diproses'],
          ['bi-check-circle-fill','bg-green',$selesai, 'Selesai'],
        ];
        foreach ($tiles as $t): ?>
        <div class="col-6 col-xl-3 reveal">
          <div class="tile">
            <div class="tile-ico <?= $t[1] ?>"><i class="bi <?= $t[0] ?>"></i></div>
            <div><div class="num"><?= $t[2] ?></div><div class="lbl"><?= $t[3] ?></div></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Grafik -->
      <div class="row g-4 mb-4">
        <div class="col-lg-7 reveal">
          <div class="panel h-100">
            <div class="panel-head"><h6 class="mb-0"><i class="bi bi-bar-chart-line me-2"></i>Laporan per Kategori</h6></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="chartKategori"></canvas></div></div>
          </div>
        </div>
        <div class="col-lg-5 reveal">
          <div class="panel h-100">
            <div class="panel-head"><h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Distribusi Status</h6></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="chartStatus"></canvas></div></div>
          </div>
        </div>
      </div>

      <!-- Laporan terbaru -->
      <div class="panel reveal">
        <div class="panel-head">
          <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Laporan Terbaru</h6>
          <a href="<?= url('admin/laporan.php') ?>" class="btn btn-ghost btn-sm">Lihat Semua</a>
        </div>
        <div class="panel-body p-0">
          <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
              <thead><tr><th>Judul</th><th>Pelapor</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($terbaru as $l): ?>
                <tr>
                  <td class="fw-semibold text-truncate" style="max-width:220px"><?= e($l['judul']) ?></td>
                  <td><?= e($l['pelapor']) ?></td>
                  <td><span class="text-muted small"><?= e($l['nama_kategori']) ?></span></td>
                  <td><?= status_badge($l['status']) ?></td>
                  <td class="text-muted small"><?= tgl_id_short($l['created_at']) ?></td>
                  <td><a href="<?= url('admin/detail.php?id='.$l['id']) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  // Warna mengikuti tema
  const css = getComputedStyle(document.documentElement);
  const cBlue = '#3b82f6', cCyan = '#22d3ee', cAmber = '#f59e0b', cGreen = '#10b981', cRed = '#ef4444', cViolet = '#8b5cf6';

  new Chart(document.getElementById('chartKategori'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($katLabels) ?>,
      datasets: [{
        label: 'Jumlah Laporan',
        data: <?= json_encode($katData) ?>,
        backgroundColor: cBlue, borderRadius: 8, maxBarThickness: 42
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($statusList) ?>,
      datasets: [{
        data: <?= json_encode($statusData) ?>,
        backgroundColor: [cAmber, cCyan, cViolet, cGreen, cRed], borderWidth: 0
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false, cutout: '62%',
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } } }
    }
  });
</script>
