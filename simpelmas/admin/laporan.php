<?php
/**
 * admin/laporan.php — Manajemen Data Laporan (CRUD lengkap)
 * Fitur: pencarian, filter kategori & status, pagination, edit & hapus.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

/* ---------------- AKSI: HAPUS ---------------- */
if (isset($_POST['delete'])) {
    $del = (int)$_POST['delete'];
    $pdo->prepare("DELETE FROM laporan WHERE id=?")->execute([$del]);
    log_aktivitas($cu['id'], "Menghapus laporan #$del");
    set_flash('success', 'Laporan berhasil dihapus.');
    redirect('admin/laporan.php');
}

/* Catatan: laporan warga TIDAK dapat diedit isinya oleh admin.
 * Perubahan status ditangani lewat alur Verifikasi & Tanggapan. */

/* ---------------- FILTER & PAGINATION ---------------- */
$q       = trim($_GET['q'] ?? '');
$fKat    = (int)($_GET['kategori'] ?? 0);
$fStatus = $_GET['status'] ?? '';
$fDari   = trim($_GET['dari'] ?? '');
$fSampai = trim($_GET['sampai'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$offset  = ($page - 1) * $perPage;

$where = []; $params = [];
// Hanya laporan yang SUDAH diverifikasi yang tampil di Data Laporan.
$where[] = "l.status <> 'Menunggu Verifikasi'";
if ($q !== '')      { $where[] = "(l.judul LIKE ? OR u.nama LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($fKat > 0)      { $where[] = "l.kategori_id = ?"; $params[] = $fKat; }
if ($fStatus !== ''){ $where[] = "l.status = ?"; $params[] = $fStatus; }
if ($fDari !== '')  { $where[] = "DATE(l.created_at) >= ?"; $params[] = $fDari; }
if ($fSampai !== ''){ $where[] = "DATE(l.created_at) <= ?"; $params[] = $fSampai; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// total untuk pagination
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM laporan l JOIN users u ON u.id=l.user_id $whereSql");
$cStmt->execute($params);
$totalRows = (int)$cStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$sql = "SELECT l.*, u.nama AS pelapor, k.nama_kategori
        FROM laporan l
        JOIN users u ON u.id=l.user_id
        JOIN kategori k ON k.id=l.kategori_id
        $whereSql
        ORDER BY l.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$kategoriAll = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$statusAll   = ['Diproses','Ditindaklanjuti','Selesai','Ditolak'];

// query string helper untuk link pagination
function pg_link($p) {
    $qs = $_GET; $qs['page'] = $p;
    return url('admin/laporan.php') . '?' . http_build_query($qs);
}

$page_title  = 'Data Laporan';
$topbar_title = 'Data Laporan';
$active = 'laporan';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <!-- Filter -->
      <div class="panel mb-4 reveal">
        <div class="panel-body">
          <form class="row g-3 align-items-end" method="GET">
            <div class="col-12 col-lg-4">
              <label class="form-label fw-semibold small">Cari (judul / pelapor)</label>
              <div class="input-icon"><i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" placeholder="Kata kunci..." value="<?= e($q) ?>">
              </div>
            </div>
            <div class="col-6 col-lg-2">
              <label class="form-label fw-semibold small">Kategori</label>
              <select name="kategori" class="form-select">
                <option value="0">Semua</option>
                <?php foreach ($kategoriAll as $k): ?>
                  <option value="<?= $k['id'] ?>" <?= $fKat===(int)$k['id']?'selected':'' ?>><?= e($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-lg-2">
              <label class="form-label fw-semibold small">Status</label>
              <select name="status" class="form-select">
                <option value="">Semua</option>
                <?php foreach ($statusAll as $s): ?>
                  <option value="<?= $s ?>" <?= $fStatus===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-lg-2">
              <label class="form-label fw-semibold small">Dari Tanggal</label>
              <input type="date" name="dari" class="form-control" value="<?= e($fDari) ?>">
            </div>
            <div class="col-6 col-lg-2">
              <label class="form-label fw-semibold small">Sampai Tanggal</label>
              <input type="date" name="sampai" class="form-control" value="<?= e($fSampai) ?>">
            </div>
            <div class="col-12">
              <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-grad"><i class="bi bi-funnel me-1"></i>Terapkan Filter</button>
                <a href="<?= url('admin/laporan.php') ?>" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabel -->
      <div class="panel reveal">
        <div class="panel-head">
          <h6 class="mb-0"><i class="bi bi-table me-2"></i>Daftar Laporan <span class="text-muted fw-normal">(<?= $totalRows ?>)</span></h6>
        </div>
        <div class="panel-body p-0">
          <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
              <thead>
                <tr><th>#</th><th>Foto</th><th>Judul</th><th>Pelapor</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th class="text-end">Aksi</th></tr>
              </thead>
              <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="8"><div class="empty-state py-4"><i class="bi bi-inbox"></i><p class="mt-2 mb-0">Tidak ada data.</p></div></td></tr>
                <?php else: $no = $offset + 1; foreach ($rows as $l):
                  $json = e(json_encode($l, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>
                <tr>
                  <td class="text-muted"><?= $no++ ?></td>
                  <td><img src="<?= foto_url($l['foto_laporan']) ?>" class="thumb" alt=""></td>
                  <td class="fw-semibold text-truncate" style="max-width:200px"><?= e($l['judul']) ?>
                    <span class="d-block small text-primary fw-normal"><i class="bi bi-hash"></i><?= e(kode_laporan($l['id'], $l['created_at'])) ?></span>
                  </td>
                  <td><?= e($l['pelapor']) ?></td>
                  <td class="small text-muted"><?= e($l['nama_kategori']) ?></td>
                  <td><?= status_badge($l['status']) ?></td>
                  <td class="small text-muted"><?= tgl_id_short($l['created_at']) ?></td>
                  <td class="text-end text-nowrap">
                    <button class="btn btn-ghost btn-sm" title="Lihat" onclick='showLaporan(<?= $json ?>)'><i class="bi bi-eye"></i></button>
                    <button class="btn btn-ghost btn-sm text-danger" title="Hapus"
                      onclick="confirmDelete('<?= url('admin/laporan.php?delete='.$l['id']) ?>','Laporan akan dihapus permanen.')">
                      <i class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="panel-body d-flex justify-content-between align-items-center flex-wrap gap-2">
          <small class="text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></small>
          <div class="pager">
            <a class="<?= $page<=1?'disabled':'' ?>" href="<?= pg_link(max(1,$page-1)) ?>"><i class="bi bi-chevron-left"></i></a>
            <?php for ($i=1;$i<=$totalPages;$i++): ?>
              <a class="<?= $i===$page?'active':'' ?>" href="<?= pg_link($i) ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a class="<?= $page>=$totalPages?'disabled':'' ?>" href="<?= pg_link(min($totalPages,$page+1)) ?>"><i class="bi bi-chevron-right"></i></a>
          </div>
        </div>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<!-- Modal LIHAT -->
<div class="modal fade" id="modalView" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-eye me-2"></i>Detail Laporan</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-5"><img id="vFoto" src="" class="img-detail" alt=""></div>
          <div class="col-md-7">
            <span class="chip mb-2" id="vKat"></span>
            <h5 class="fw-bold" id="vJudul"></h5>
            <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i><span id="vLokasi"></span></p>
            <div class="mb-2" id="vStatus"></div>
            <p class="small" id="vDesk" style="white-space:pre-line"></p>
            <small class="text-muted">Pelapor: <b id="vPelapor"></b></small>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <a id="vDetail" href="#" class="btn btn-grad btn-sm"><i class="bi bi-clock-history me-1"></i>Lihat Riwayat & Semua Bukti</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  const statusBadgeMap = {
    'Menunggu Verifikasi':'warn','Diproses':'info','Ditindaklanjuti':'primary','Selesai':'success','Ditolak':'danger'
  };
  function fotoUrl(f){
    const base='<?= url('') ?>';
    if(!f) return base+'/assets/images/placeholder.svg';
    if(f.indexOf('dummy_')===0) return base+'/assets/images/'+f;
    return base+'/uploads/laporan/'+f;
  }
  function showLaporan(l){
    vFoto.src=fotoUrl(l.foto_laporan);
    vKat.innerHTML='<i class="bi bi-folder me-1"></i>'+l.nama_kategori;
    vJudul.textContent=l.judul; vLokasi.textContent=l.lokasi;
    vDesk.textContent=l.deskripsi; vPelapor.textContent=l.pelapor;
    document.getElementById('vDetail').href='<?= url('admin/detail.php?id=') ?>'+l.id;
    vStatus.innerHTML='<span class="badge-status '+(statusBadgeMap[l.status]||'')+'">'+l.status+'</span>';
    new bootstrap.Modal('#modalView').show();
  }
</script>
