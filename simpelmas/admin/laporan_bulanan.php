<?php
/**
 * admin/laporan_bulanan.php — Cetak laporan bulanan (bukti untuk atasan)
 * Pilih bulan & tahun, lalu cetak rekap laporan pengaduan masyarakat.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

$bulanId = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');
$ym = sprintf('%04d-%02d', $tahun, $bulan);

// Ambil laporan pada bulan terpilih
$stmt = $pdo->prepare(
    "SELECT l.*, u.nama AS pelapor, k.nama_kategori,
            (SELECT p.rating FROM penilaian p WHERE p.laporan_id=l.id) AS rating
     FROM laporan l
     JOIN users u ON u.id=l.user_id
     JOIN kategori k ON k.id=l.kategori_id
     WHERE DATE_FORMAT(l.created_at,'%Y-%m') = ?
     ORDER BY l.created_at ASC"
);
$stmt->execute([$ym]);
$rows = $stmt->fetchAll();

// Rekap status
$rekap = ['Menunggu Verifikasi'=>0,'Diproses'=>0,'Ditindaklanjuti'=>0,'Selesai'=>0,'Ditolak'=>0];
foreach ($rows as $r) { $rekap[$r['status']] = ($rekap[$r['status']] ?? 0) + 1; }
$jmlTotal = count($rows);

// Rata-rata penilaian bulan tsb
$pn = $pdo->prepare("SELECT COALESCE(AVG(rating),0), COUNT(*) FROM penilaian WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
$pn->execute([$ym]);
[$avgR, $jmlR] = $pn->fetch(PDO::FETCH_NUM);

$page_title  = 'Laporan Bulanan';
$topbar_title = 'Laporan Bulanan';
$active = 'bulanan';
include __DIR__ . '/../components/head.php';
?>
<style>
@media print {
  .sidebar, .topbar, .no-print, #page-loader { display: none !important; }
  .dash-main { margin-left: 0 !important; }
  .dash-content { padding: 0 !important; }
  .panel { box-shadow: none !important; border: none !important; }
  body { background: #fff !important; }
  .print-doc { border: none !important; }
  @page { margin: 1.4cm; }
}
.print-doc { background:#fff; color:#111; padding: 2rem; border-radius: var(--radius); }
.kop { border-bottom: 3px double #111; padding-bottom: 1rem; margin-bottom: 1.5rem; text-align:center; }
.kop h4 { margin:0; font-weight:800; letter-spacing:.02em; }
.doc-title { text-align:center; font-weight:800; text-decoration:underline; margin: 1.2rem 0; }
.tbl-doc { width:100%; border-collapse: collapse; font-size:.85rem; }
.tbl-doc th, .tbl-doc td { border:1px solid #555; padding:6px 8px; }
.tbl-doc th { background:#eef2ff; text-align:left; }
.ttd { width: 260px; float:right; text-align:center; margin-top: 2rem; }
[data-theme="dark"] .print-doc { color:#111; }
</style>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <!-- Filter & tombol cetak (tidak ikut tercetak) -->
      <div class="panel mb-4 no-print reveal">
        <div class="panel-body">
          <form class="row g-2 align-items-end" method="GET">
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Bulan</label>
              <select name="bulan" class="form-select">
                <?php foreach ($bulanId as $n => $nm): ?>
                  <option value="<?= $n ?>" <?= $n===$bulan?'selected':'' ?>><?= $nm ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Tahun</label>
              <select name="tahun" class="form-select">
                <?php for ($y = (int)date('Y'); $y >= (int)date('Y')-3; $y--): ?>
                  <option value="<?= $y ?>" <?= $y===$tahun?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
              <button class="btn btn-grad flex-grow-1"><i class="bi bi-search me-1"></i>Tampilkan</button>
              <button type="button" class="btn btn-ghost" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Dokumen laporan (tercetak) -->
      <div class="panel">
        <div class="print-doc" id="docArea">
          <div class="kop">
            <h4>PEMERINTAH KELURAHAN UNUSA</h4>
            <div>Kecamatan Tenggilis Mejoyo, Kota Surabaya</div>
            <div>Sistem Informasi Pelayanan dan Laporan Masyarakat (SIMPEL MAS)</div>
            <small>Jl. Tenggilis Utara No.14, Kec. Tenggilis Mejoyo, Surabaya &nbsp;&middot;&nbsp; Telp. (031) 841-2345 &nbsp;&middot;&nbsp; kelurahan@unusa.go.id</small>
          </div>

          <div class="doc-title">LAPORAN BULANAN PENGADUAN MASYARAKAT</div>
          <p style="text-align:center;margin-top:-.5rem">Periode: <b><?= $bulanId[$bulan] ?> <?= $tahun ?></b></p>

          <!-- Rekapitulasi -->
          <p class="fw-bold mb-1">A. Rekapitulasi</p>
          <table class="tbl-doc mb-4">
            <tr><th style="width:60%">Keterangan</th><th>Jumlah</th></tr>
            <tr><td>Total laporan masuk</td><td><?= $jmlTotal ?></td></tr>
            <tr><td>Menunggu verifikasi</td><td><?= $rekap['Menunggu Verifikasi'] ?></td></tr>
            <tr><td>Sedang diproses / ditindaklanjuti</td><td><?= $rekap['Diproses'] + $rekap['Ditindaklanjuti'] ?></td></tr>
            <tr><td>Selesai ditangani</td><td><?= $rekap['Selesai'] ?></td></tr>
            <tr><td>Ditolak</td><td><?= $rekap['Ditolak'] ?></td></tr>
            <tr><td>Tingkat penyelesaian</td><td><?= $jmlTotal ? round($rekap['Selesai']/$jmlTotal*100) : 0 ?>%</td></tr>
            <tr><td>Rata-rata kepuasan warga</td><td><?= $jmlR ? number_format($avgR,1).' / 5 ('.$jmlR.' penilaian)' : 'Belum ada' ?></td></tr>
          </table>

          <!-- Rincian -->
          <p class="fw-bold mb-1">B. Rincian Laporan</p>
          <table class="tbl-doc">
            <tr><th style="width:30px">No</th><th>Judul Laporan</th><th>Pelapor</th><th>Kategori</th><th>Status</th><th>Nilai</th><th>Tanggal</th></tr>
            <?php if (!$rows): ?>
              <tr><td colspan="7" style="text-align:center;padding:14px">Tidak ada laporan pada periode ini.</td></tr>
            <?php else: $no=1; foreach ($rows as $r): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= e($r['judul']) ?></td>
                <td><?= e($r['pelapor']) ?></td>
                <td><?= e($r['nama_kategori']) ?></td>
                <td><?= e($r['status']) ?></td>
                <td><?= $r['rating'] ? $r['rating'].'★' : '-' ?></td>
                <td><?= tgl_id_short($r['created_at']) ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </table>

          <!-- Tanda tangan -->
          <div class="ttd">
            <div>Surabaya, <?= date('d') . ' ' . $bulanId[(int)date('n')] . ' ' . date('Y') ?></div>
            <div>Mengetahui,</div>
            <div>Lurah UNUSA</div>
            <div style="height:70px"></div>
            <div style="border-top:1px solid #111;display:inline-block;padding-top:4px">( ............................... )</div>
          </div>
          <div style="clear:both"></div>
        </div>
      </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
