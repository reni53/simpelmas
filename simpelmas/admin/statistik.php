<?php
/**
 * admin/statistik.php — Statistik & grafik laporan
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Ringkasan
$total    = (int)$pdo->query("SELECT COUNT(*) FROM laporan")->fetchColumn();
$selesai  = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Selesai'")->fetchColumn();
$persen   = $total ? round($selesai / $total * 100) : 0;
$pengguna = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();

// Per status
$statusRows = $pdo->query("SELECT status, COUNT(*) jml FROM laporan GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$statusList = ['Menunggu Verifikasi','Diproses','Ditindaklanjuti','Selesai','Ditolak'];
$statusData = array_map(fn($s) => (int)($statusRows[$s] ?? 0), $statusList);

// Per kategori
$katRows = $pdo->query(
    "SELECT k.nama_kategori, COUNT(l.id) jml FROM kategori k
     LEFT JOIN laporan l ON l.kategori_id=k.id GROUP BY k.id ORDER BY jml DESC"
)->fetchAll();
$katLabels = array_column($katRows, 'nama_kategori');
$katData   = array_map('intval', array_column($katRows, 'jml'));

// Tren 6 bulan terakhir
$trenLabels = []; $trenData = [];
$bulanId = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -$i month");
    $ym = date('Y-m', $ts);
    $trenLabels[] = $bulanId[(int)date('n', $ts)] . ' ' . date('y', $ts);
    $st = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $st->execute([$ym]);
    $trenData[] = (int)$st->fetchColumn();
}

// Statistik penilaian warga
$avgRating  = (float)$pdo->query("SELECT COALESCE(AVG(rating),0) FROM penilaian")->fetchColumn();
$jmlRating  = (int)$pdo->query("SELECT COUNT(*) FROM penilaian")->fetchColumn();
$distRows   = $pdo->query("SELECT rating, COUNT(*) jml FROM penilaian GROUP BY rating")->fetchAll(PDO::FETCH_KEY_PAIR);
$distData   = [];
for ($i = 1; $i <= 5; $i++) $distData[$i] = (int)($distRows[$i] ?? 0);
$ratingBaik   = $distData[4] + $distData[5];           // 4-5 bintang
$ratingCukup  = $distData[3];                           // 3 bintang
$ratingBuruk  = $distData[1] + $distData[2];            // 1-2 bintang
[$mutuLbl, $mutuCls] = rating_label($avgRating);

$page_title  = 'Statistik';
$topbar_title = 'Statistik Laporan';
$active = 'statistik';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <!-- Ringkasan -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3 reveal">
          <div class="tile"><div class="tile-ico bg-blue"><i class="bi bi-collection-fill"></i></div>
            <div><div class="num"><?= $total ?></div><div class="lbl">Total Laporan</div></div></div>
        </div>
        <div class="col-6 col-xl-3 reveal">
          <div class="tile"><div class="tile-ico bg-green"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="num"><?= $selesai ?></div><div class="lbl">Selesai</div></div></div>
        </div>
        <div class="col-6 col-xl-3 reveal">
          <div class="tile"><div class="tile-ico bg-cyan"><i class="bi bi-graph-up-arrow"></i></div>
            <div><div class="num"><?= $persen ?>%</div><div class="lbl">Tingkat Penyelesaian</div></div></div>
        </div>
        <div class="col-6 col-xl-3 reveal">
          <div class="tile"><div class="tile-ico bg-violet"><i class="bi bi-people-fill"></i></div>
            <div><div class="num"><?= $pengguna ?></div><div class="lbl">Total Pengguna</div></div></div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-8 reveal">
          <div class="panel h-100">
            <div class="panel-head"><h6 class="mb-0"><i class="bi bi-graph-up me-2"></i>Tren Laporan 6 Bulan Terakhir</h6></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="cTren"></canvas></div></div>
          </div>
        </div>
        <div class="col-lg-4 reveal">
          <div class="panel h-100">
            <div class="panel-head"><h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Status</h6></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="cStatus"></canvas></div></div>
          </div>
        </div>
        <div class="col-12 reveal">
          <div class="panel">
            <div class="panel-head"><h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Laporan per Kategori</h6></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="cKat"></canvas></div></div>
          </div>
        </div>

        <!-- Penilaian warga -->
        <div class="col-lg-5 reveal">
          <div class="panel h-100">
            <div class="panel-head">
              <h6 class="mb-0"><i class="bi bi-star-fill me-2"></i>Kepuasan Warga</h6>
              <span class="<?= $mutuCls ?>"><?= $mutuLbl ?></span>
            </div>
            <div class="panel-body text-center">
              <div class="display-4 fw-bold" style="color:var(--blue-600)"><?= number_format($avgRating, 1) ?></div>
              <div class="mb-2"><?= bintang($avgRating, '1.5rem') ?></div>
              <small class="text-muted d-block mb-3">Rata-rata dari <?= $jmlRating ?> penilaian</small>
              <div class="row g-2 text-center">
                <div class="col-4"><div class="mini-stat"><b class="text-success"><?= $ratingBaik ?></b><span>Baik (4-5★)</span></div></div>
                <div class="col-4"><div class="mini-stat"><b class="text-warning"><?= $ratingCukup ?></b><span>Cukup (3★)</span></div></div>
                <div class="col-4"><div class="mini-stat"><b class="text-danger"><?= $ratingBuruk ?></b><span>Buruk (1-2★)</span></div></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-7 reveal">
          <div class="panel h-100">
            <div class="panel-head"><h6 class="mb-0"><i class="bi bi-bar-chart-steps me-2"></i>Distribusi Bintang</h6></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="cRating"></canvas></div></div>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  const cBlue='#3b82f6', cCyan='#22d3ee', cAmber='#f59e0b', cGreen='#10b981', cRed='#ef4444', cViolet='#8b5cf6';

  new Chart(document.getElementById('cTren'), {
    type:'line',
    data:{ labels:<?= json_encode($trenLabels) ?>,
      datasets:[{ label:'Laporan', data:<?= json_encode($trenData) ?>,
        borderColor:cBlue, backgroundColor:'rgba(59,130,246,.15)', fill:true, tension:.4, pointRadius:4, borderWidth:3 }]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
      scales:{ y:{beginAtZero:true, ticks:{precision:0}} } }
  });

  new Chart(document.getElementById('cStatus'), {
    type:'doughnut',
    data:{ labels:<?= json_encode($statusList) ?>,
      datasets:[{ data:<?= json_encode($statusData) ?>,
        backgroundColor:[cAmber,cCyan,cViolet,cGreen,cRed], borderWidth:0 }]},
    options:{ responsive:true, maintainAspectRatio:false, cutout:'60%',
      plugins:{legend:{position:'bottom', labels:{boxWidth:12, padding:10, font:{size:10}}}} }
  });

  new Chart(document.getElementById('cKat'), {
    type:'bar',
    data:{ labels:<?= json_encode($katLabels) ?>,
      datasets:[{ label:'Jumlah', data:<?= json_encode($katData) ?>,
        backgroundColor:cCyan, borderRadius:8, maxBarThickness:46 }]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
      scales:{ y:{beginAtZero:true, ticks:{precision:0}} } }
  });

  new Chart(document.getElementById('cRating'), {
    type:'bar',
    data:{ labels:['1 ★','2 ★','3 ★','4 ★','5 ★'],
      datasets:[{ label:'Jumlah Penilaian',
        data:[<?= $distData[1] ?>,<?= $distData[2] ?>,<?= $distData[3] ?>,<?= $distData[4] ?>,<?= $distData[5] ?>],
        backgroundColor:[cRed,'#fb923c',cAmber,'#84cc16',cGreen], borderRadius:8, maxBarThickness:46 }]},
    options:{ indexAxis:'y', responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
      scales:{ x:{beginAtZero:true, ticks:{precision:0}} } }
  });
</script>
