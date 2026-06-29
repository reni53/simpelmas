<?php
/**
 * admin/verifikasi.php — Verifikasi laporan masuk
 * Admin menyetujui (Diproses) atau menolak (Ditolak + alasan) laporan.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)$_POST['id'];
    $aksi   = $_POST['aksi'] ?? '';
    $alasan = trim($_POST['alasan'] ?? '');

    // pastikan laporan ada & masih menunggu
    $st = $pdo->prepare("SELECT * FROM laporan WHERE id=?");
    $st->execute([$id]);
    $lap = $st->fetch();

    if (!$lap) {
        set_flash('danger', 'Laporan tidak ditemukan.');
        redirect('admin/verifikasi.php');
    }

    if ($aksi === 'setuju') {
        $catatan = trim($_POST['catatan'] ?? '');
        $isi = $catatan !== ''
            ? $catatan
            : 'Laporan telah diverifikasi. Kondisi kerusakan dikonfirmasi dan akan segera ditindaklanjuti oleh petugas.';

        $pdo->prepare("UPDATE laporan SET status='Diproses' WHERE id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO tanggapan (laporan_id, admin_id, isi_tanggapan, status_set) VALUES (?,?,?,?)")
            ->execute([$id, $cu['id'], $isi, 'Diproses']);
        log_aktivitas($cu['id'], "Memverifikasi laporan #$id");
        buat_notifikasi($pdo, $lap['user_id'], 'Laporan diverifikasi',
            kode_laporan($id, $lap['created_at']) . ' — "' . $lap['judul'] . '" telah diverifikasi dan sedang diproses.',
            'user/detail.php?id=' . $id);
        set_flash('success', 'Laporan diverifikasi & masuk tahap Diproses.');
    } elseif ($aksi === 'tolak') {
        if ($alasan === '') {
            set_flash('danger', 'Alasan penolakan wajib diisi.');
            redirect('admin/verifikasi.php');
        }
        $pdo->prepare("UPDATE laporan SET status='Ditolak' WHERE id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO tanggapan (laporan_id, admin_id, isi_tanggapan, status_set) VALUES (?,?,?,?)")
            ->execute([$id, $cu['id'], 'Laporan ditolak. Alasan: ' . $alasan, 'Ditolak']);
        log_aktivitas($cu['id'], "Menolak laporan #$id");
        buat_notifikasi($pdo, $lap['user_id'], 'Laporan ditolak',
            kode_laporan($id, $lap['created_at']) . ' — "' . $lap['judul'] . '" ditolak. Alasan: ' . $alasan,
            'user/detail.php?id=' . $id);
        set_flash('success', 'Laporan telah ditolak.');
    }
    redirect('admin/verifikasi.php');
}

// Daftar laporan menunggu verifikasi
$rows = $pdo->query(
    "SELECT l.*, u.nama AS pelapor, k.nama_kategori, k.icon
     FROM laporan l
     JOIN users u ON u.id=l.user_id
     JOIN kategori k ON k.id=l.kategori_id
     WHERE l.status='Menunggu Verifikasi'
     ORDER BY l.created_at ASC"
)->fetchAll();

// Ambil lampiran (foto/video) untuk semua laporan yang tampil, lalu kelompokkan
$lampMap = [];
if ($rows) {
    $ids = array_column($rows, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $lq  = $pdo->prepare("SELECT * FROM lampiran WHERE laporan_id IN ($in) ORDER BY FIELD(tipe,'foto','video'), id ASC");
    $lq->execute($ids);
    foreach ($lq->fetchAll() as $lp) {
        $lampMap[$lp['laporan_id']][] = ['tipe' => $lp['tipe'], 'url' => foto_url($lp['file'], 'laporan')];
    }
}

$page_title  = 'Verifikasi Laporan';
$topbar_title = 'Verifikasi Laporan';
$active = 'verifikasi';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="alert-soft info mb-4 reveal">
        <i class="bi bi-info-circle me-2"></i>
        Terdapat <b><?= count($rows) ?></b> laporan yang menunggu verifikasi Anda.
      </div>

      <?php if (!$rows): ?>
        <div class="panel reveal"><div class="empty-state py-5">
          <i class="bi bi-check2-all"></i><p class="mt-2 mb-0">Semua laporan sudah diverifikasi. Kerja bagus!</p>
        </div></div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($rows as $l):
          $l['lampiran'] = $lampMap[$l['id']] ?? [];
          $json = e(json_encode($l, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>
        <div class="col-md-6 col-xl-4 reveal">
          <div class="card-soft h-100 overflow-hidden">
            <div style="height:160px;overflow:hidden;position:relative">
              <img src="<?= foto_url($l['foto_laporan']) ?>" style="width:100%;height:100%;object-fit:cover" alt="">
              <div style="position:absolute;top:10px;right:10px"><?= status_badge($l['status']) ?></div>
            </div>
            <div class="p-3">
              <div class="d-flex align-items-center gap-2 mb-1 text-muted small">
                <i class="bi <?= e($l['icon']) ?>"></i> <?= e($l['nama_kategori']) ?>
              </div>
              <h6 class="fw-bold text-truncate mb-1"><?= e($l['judul']) ?></h6>
              <small class="text-muted d-block mb-1"><i class="bi bi-person me-1"></i><?= e($l['pelapor']) ?></small>
              <small class="text-muted d-block mb-3"><i class="bi bi-geo-alt me-1"></i><?= e($l['lokasi']) ?></small>
              <div class="d-flex gap-2">
                <button class="btn btn-ghost btn-sm" onclick='lihatVerif(<?= $json ?>)'><i class="bi bi-eye"></i></button>
                <button class="btn btn-grad btn-sm flex-grow-1" onclick='setuju(<?= $json ?>)'><i class="bi bi-check-lg me-1"></i>Setujui</button>
                <button class="btn btn-soft-danger btn-sm" onclick="tolak(<?= $l['id'] ?>)"><i class="bi bi-x-lg"></i></button>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<!-- Form tersembunyi untuk aksi setuju/tolak -->
<form method="POST" id="formAksi" class="d-none">
  <?= csrf_field() ?>
  <input type="hidden" name="id" id="aId">
  <input type="hidden" name="aksi" id="aAksi">
  <input type="hidden" name="alasan" id="aAlasan">
</form>

<!-- Modal lihat -->
<div class="modal fade" id="modalVerif" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-eye me-2"></i>Detail Laporan</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="gallery mb-3" id="vvGallery"></div>
        <span class="chip mb-2" id="vvKat"></span>
        <h5 class="fw-bold" id="vvJudul"></h5>
        <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i><span id="vvLokasi"></span></p>
        <p class="small" id="vvDesk" style="white-space:pre-line"></p>
        <div id="vvMapWrap" class="mb-2"></div>
        <small class="text-muted">Pelapor: <b id="vvPelapor"></b></small>
      </div>
    </div>
  </div>
</div>

<!-- Modal SETUJUI (dengan opsi foto kondisi kerusakan) -->
<div class="modal fade" id="modalSetuju" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="setuju">
        <input type="hidden" name="id" id="sId">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Verifikasi & Setujui</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3 p-3 rounded-3" style="background:var(--surface-2)">
            <small class="text-muted d-block">Laporan</small><b id="sJudul"></b>
          </div>
          <div class="mb-1">
            <label class="form-label fw-semibold small">Catatan Verifikasi <span class="text-muted">(opsional)</span></label>
            <textarea name="catatan" class="form-control" rows="2" placeholder="mis. Kerusakan dikonfirmasi, akan dijadwalkan perbaikan."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-grad"><i class="bi bi-check-lg me-1"></i>Setujui & Proses</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  function fotoUrl(f){const base='<?= url('') ?>';if(!f)return base+'/assets/images/placeholder.svg';
    if(f.indexOf('dummy_')===0)return base+'/assets/images/'+f;return base+'/uploads/laporan/'+f;}
  function lihatVerif(l){
    var g = document.getElementById('vvGallery'); g.innerHTML = '';
    var items = (l.lampiran && l.lampiran.length) ? l.lampiran : [{tipe:'foto', url: fotoUrl(l.foto_laporan)}];
    items.forEach(function(it){
      if (it.tipe === 'video') {
        var v = document.createElement('video');
        v.className = 'gallery-video'; v.controls = true; v.preload = 'metadata'; v.src = it.url;
        g.appendChild(v);
      } else {
        var im = document.createElement('img');
        im.className = 'gallery-img'; im.src = it.url; im.alt = 'Foto bukti';
        im.onclick = function(){ window.open(this.src); };
        g.appendChild(im);
      }
    });
    vvKat.innerHTML='<i class="bi bi-folder me-1"></i>'+l.nama_kategori;
    vvJudul.textContent=l.judul; vvLokasi.textContent=l.lokasi; vvDesk.textContent=l.deskripsi; vvPelapor.textContent=l.pelapor;
    var mw = document.getElementById('vvMapWrap');
    if (l.latitude && l.longitude) {
      mw.innerHTML =
        '<label class="fw-semibold small d-block mb-1"><i class="bi bi-pin-map-fill text-primary me-1"></i>Titik Lokasi Kejadian</label>'
      + '<iframe class="map-embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q='+l.latitude+','+l.longitude+'&z=17&hl=id&output=embed"></iframe>'
      + '<a class="btn btn-ghost btn-sm mt-2" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query='+l.latitude+','+l.longitude+'"><i class="bi bi-box-arrow-up-right me-1"></i>Buka di Google Maps</a>';
    } else {
      mw.innerHTML = '<p class="small text-muted mb-0"><i class="bi bi-geo-alt me-1"></i>Pelapor tidak menyertakan titik peta.</p>';
    }
    new bootstrap.Modal('#modalVerif').show();
  }
  function setuju(l){
    sId.value = l.id; sJudul.textContent = l.judul;
    new bootstrap.Modal('#modalSetuju').show();
  }
  function tolak(id){
    Swal.fire({title:'Tolak laporan?',input:'textarea',inputLabel:'Alasan penolakan',
      inputPlaceholder:'Tuliskan alasan...',showCancelButton:true,confirmButtonText:'Tolak',
      cancelButtonText:'Batal',confirmButtonColor:'#ef4444',
      inputValidator:(v)=>!v&&'Alasan wajib diisi!'}).then(r=>{
      if(r.isConfirmed){aId.value=id;aAksi.value='tolak';aAlasan.value=r.value;formAksi.submit();}
    });
  }
</script>
