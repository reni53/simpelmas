<?php
/**
 * admin/peta.php — Peta sebaran seluruh titik laporan.
 * Membantu kelurahan melihat "titik rawan" dari semua laporan berkoordinat.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Ambil semua laporan yang memiliki koordinat
$titik = [];
if (kolom_ada($pdo, 'laporan', 'latitude')) {
    $rows = $pdo->query(
        "SELECT l.id, l.judul, l.lokasi, l.status, l.latitude, l.longitude, l.created_at,
                k.nama_kategori, u.nama AS pelapor
         FROM laporan l
         JOIN kategori k ON k.id = l.kategori_id
         JOIN users u ON u.id = l.user_id
         WHERE l.latitude IS NOT NULL AND l.longitude IS NOT NULL
         ORDER BY l.created_at DESC"
    )->fetchAll();
    foreach ($rows as $r) {
        $titik[] = [
            'lat'    => (float)$r['latitude'],
            'lng'    => (float)$r['longitude'],
            'judul'  => $r['judul'],
            'kode'   => kode_laporan($r['id'], $r['created_at']),
            'kat'    => $r['nama_kategori'],
            'lokasi' => $r['lokasi'],
            'status' => $r['status'],
            'pelapor'=> $r['pelapor'],
            'url'    => url('admin/detail.php?id=' . $r['id']),
        ];
    }
}

$page_title = 'Peta Laporan'; $topbar_title = 'Peta Sebaran Laporan'; $active = 'peta';
$use_map = true;
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="panel reveal mb-3">
        <div class="panel-body d-flex flex-wrap align-items-center gap-2">
          <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-geo-alt-fill text-primary me-2"></i>Sebaran Titik Laporan</h6>
            <small class="text-muted">Menampilkan <?= count($titik) ?> laporan yang menyertakan titik lokasi.</small>
          </div>
          <div class="ms-auto d-flex flex-wrap gap-2 small">
            <span class="badge bg-secondary-subtle text-secondary">Menunggu</span>
            <span class="badge bg-info-subtle text-info">Diproses</span>
            <span class="badge bg-warning-subtle text-warning">Ditindaklanjuti</span>
            <span class="badge bg-success-subtle text-success">Selesai</span>
            <span class="badge bg-danger-subtle text-danger">Ditolak</span>
          </div>
        </div>
      </div>

      <div class="panel reveal">
        <div class="panel-body">
          <?php if (!$titik): ?>
            <div class="empty-state py-5"><i class="bi bi-map"></i>
              <p class="mt-2 mb-0">Belum ada laporan dengan titik lokasi. Titik akan muncul saat warga menandai lokasi di peta ketika membuat laporan.</p>
            </div>
          <?php else: ?>
            <div id="petaSemua" class="map-box" style="height:540px"></div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
<?php if ($titik): ?>
<script>
(function(){
  if (typeof L === 'undefined') return;
  var data = <?= json_encode($titik, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var warna = {
    'Menunggu Verifikasi':'#64748b', 'Diproses':'#0ea5e9',
    'Ditindaklanjuti':'#f59e0b', 'Selesai':'#10b981', 'Ditolak':'#ef4444'
  };
  var map = L.map('petaSemua');
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  var grp = [];
  data.forEach(function(d){
    var c = warna[d.status] || '#2563eb';
    var m = L.circleMarker([d.lat, d.lng], {
      radius: 9, color: '#fff', weight: 2, fillColor: c, fillOpacity: .9
    }).addTo(map);
    m.bindPopup(
      '<div style="min-width:180px">'
      + '<div style="font-weight:700">' + esc(d.judul) + '</div>'
      + '<div style="font-size:.8rem;color:#2563eb">' + esc(d.kode) + '</div>'
      + '<div style="font-size:.8rem;margin:.2rem 0">' + esc(d.kat) + ' · ' + esc(d.status) + '</div>'
      + '<div style="font-size:.78rem;color:#64748b"><i class="bi bi-geo-alt"></i> ' + esc(d.lokasi) + '</div>'
      + '<div style="font-size:.78rem;color:#64748b">Pelapor: ' + esc(d.pelapor) + '</div>'
      + '<a href="' + d.url + '" style="display:inline-block;margin-top:.4rem;font-size:.8rem;font-weight:600">Lihat detail →</a>'
      + '</div>'
    );
    grp.push([d.lat, d.lng]);
  });
  if (grp.length === 1) { map.setView(grp[0], 16); }
  else { map.fitBounds(grp, { padding: [40, 40] }); }
  setTimeout(function(){ map.invalidateSize(); }, 200);

  function esc(s){ var d=document.createElement('div'); d.textContent = s==null?'':s; return d.innerHTML; }
})();
</script>
<?php endif; ?>
