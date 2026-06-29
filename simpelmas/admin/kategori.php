<?php
/**
 * admin/kategori.php — Manajemen Kategori (fasilitas/laporan)
 * Admin dapat menambah, mengubah, dan menghapus kategori.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

// Daftar ikon yang bisa dipilih (Bootstrap Icons) — relevan untuk fasilitas umum
$ikonPilihan = [
    'bi-cone-striped'   => 'Jalan / rambu',
    'bi-lightbulb'      => 'Lampu / listrik',
    'bi-trash'          => 'Sampah',
    'bi-droplet'        => 'Saluran air',
    'bi-building'       => 'Bangunan / fasilitas',
    'bi-tree'           => 'Taman / pohon',
    'bi-bricks'         => 'Trotoar / material',
    'bi-signpost-2'     => 'Papan / signage',
    'bi-water'          => 'Banjir / drainase',
    'bi-house-gear'     => 'Fasilitas umum',
    'bi-tools'          => 'Perbaikan',
    'bi-shield-exclamation' => 'Keamanan',
    'bi-folder'         => 'Lainnya',
];

/* ---------------- HAPUS ---------------- */
if (isset($_POST['delete'])) {
    $del = (int)$_POST['delete'];
    $c = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE kategori_id=?");
    $c->execute([$del]);
    if ($c->fetchColumn() > 0) {
        set_flash('danger', 'Kategori tidak dapat dihapus karena masih dipakai oleh laporan.');
    } else {
        $pdo->prepare("DELETE FROM kategori WHERE id=?")->execute([$del]);
        log_aktivitas($cu['id'], "Menghapus kategori #$del");
        set_flash('success', 'Kategori berhasil dihapus.');
    }
    redirect('admin/kategori.php');
}

/* ---------------- TAMBAH / EDIT ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama_kategori'] ?? '');
    $icon = $_POST['icon'] ?? 'bi-folder';
    if (!array_key_exists($icon, $ikonPilihan)) $icon = 'bi-folder';

    if ($nama === '') {
        set_flash('danger', 'Nama kategori wajib diisi.');
        redirect('admin/kategori.php');
    }

    if ($aksi === 'tambah') {
        // cegah duplikat nama
        $c = $pdo->prepare("SELECT COUNT(*) FROM kategori WHERE nama_kategori=?");
        $c->execute([$nama]);
        if ($c->fetchColumn() > 0) {
            set_flash('danger', 'Kategori dengan nama tersebut sudah ada.');
            redirect('admin/kategori.php');
        }
        $pdo->prepare("INSERT INTO kategori (nama_kategori, icon) VALUES (?,?)")->execute([$nama, $icon]);
        log_aktivitas($cu['id'], "Menambah kategori \"$nama\"");
        set_flash('success', 'Kategori baru berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id = (int)$_POST['id'];
        $c = $pdo->prepare("SELECT COUNT(*) FROM kategori WHERE nama_kategori=? AND id<>?");
        $c->execute([$nama, $id]);
        if ($c->fetchColumn() > 0) {
            set_flash('danger', 'Nama kategori sudah dipakai kategori lain.');
            redirect('admin/kategori.php');
        }
        $pdo->prepare("UPDATE kategori SET nama_kategori=?, icon=? WHERE id=?")->execute([$nama, $icon, $id]);
        log_aktivitas($cu['id'], "Mengubah kategori #$id");
        set_flash('success', 'Kategori berhasil diperbarui.');
    }
    redirect('admin/kategori.php');
}

// Ambil kategori + jumlah laporan
$kategori = $pdo->query(
    "SELECT k.*, (SELECT COUNT(*) FROM laporan l WHERE l.kategori_id=k.id) AS jml
     FROM kategori k ORDER BY k.nama_kategori"
)->fetchAll();

$page_title  = 'Kategori';
$topbar_title = 'Manajemen Kategori';
$active = 'kategori';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="alert-soft info mb-4 reveal">
        <i class="bi bi-info-circle me-2"></i>
        Kelola jenis fasilitas/laporan di sini. Kategori baru akan otomatis muncul pada form "Buat Laporan" masyarakat.
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3 reveal">
        <h6 class="mb-0"><i class="bi bi-tags me-2"></i>Daftar Kategori <span class="text-muted fw-normal">(<?= count($kategori) ?>)</span></h6>
        <button class="btn btn-grad" onclick="tambahKat()"><i class="bi bi-plus-circle me-1"></i>Tambah Kategori</button>
      </div>

      <div class="row g-3">
        <?php foreach ($kategori as $k):
          $json = e(json_encode($k, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>
        <div class="col-md-6 col-xl-4 reveal">
          <div class="card-soft h-100 p-3 d-flex align-items-center gap-3">
            <div class="kat-ico"><i class="bi <?= e($k['icon']) ?>"></i></div>
            <div class="flex-grow-1 min-w-0">
              <div class="fw-bold text-truncate"><?= e($k['nama_kategori']) ?></div>
              <small class="text-muted"><?= (int)$k['jml'] ?> laporan</small>
            </div>
            <div class="d-flex flex-column gap-1">
              <button class="btn btn-ghost btn-sm" title="Edit" onclick='editKat(<?= $json ?>)'><i class="bi bi-pencil"></i></button>
              <button class="btn btn-ghost btn-sm text-danger" title="Hapus"
                onclick="confirmDelete('<?= url('admin/kategori.php?delete='.$k['id']) ?>','Kategori akan dihapus permanen.')">
                <i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    </div>
  </main>
</div>

<!-- Modal kategori -->
<div class="modal fade" id="modalKat" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" id="kAksi" value="tambah">
        <input type="hidden" name="id" id="kId">
        <div class="modal-header"><h5 class="modal-title" id="kTitle"><i class="bi bi-plus-circle me-2"></i>Tambah Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Nama Kategori</label>
            <input type="text" name="nama_kategori" id="kNama" class="form-control" placeholder="mis. Fasilitas Olahraga Rusak" required>
          </div>
          <div class="mb-2">
            <label class="form-label fw-semibold small">Ikon</label>
            <div class="d-flex align-items-center gap-3">
              <div class="kat-ico" id="kPreview"><i class="bi bi-folder"></i></div>
              <select name="icon" id="kIcon" class="form-select" onchange="prevIcon()">
                <?php foreach ($ikonPilihan as $cls => $lbl): ?>
                  <option value="<?= $cls ?>"><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-grad"><i class="bi bi-save me-1"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  function prevIcon(){ kPreview.innerHTML = '<i class="bi ' + kIcon.value + '"></i>'; }
  function tambahKat(){
    kAksi.value='tambah'; kTitle.innerHTML='<i class="bi bi-plus-circle me-2"></i>Tambah Kategori';
    kId.value=''; kNama.value=''; kIcon.value='bi-folder'; prevIcon();
    new bootstrap.Modal('#modalKat').show();
  }
  function editKat(k){
    kAksi.value='edit'; kTitle.innerHTML='<i class="bi bi-pencil-square me-2"></i>Edit Kategori';
    kId.value=k.id; kNama.value=k.nama_kategori; kIcon.value=k.icon; prevIcon();
    new bootstrap.Modal('#modalKat').show();
  }
</script>
