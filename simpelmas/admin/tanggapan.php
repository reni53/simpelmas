<?php
/**
 * admin/tanggapan.php — Tindak lanjut & tanggapan laporan
 * WAJIB: jika status diubah menjadi "Selesai", admin HARUS upload foto penyelesaian.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)$_POST['laporan_id'];
    $isi    = trim($_POST['isi_tanggapan'] ?? '');
    $status = $_POST['status_set'] ?? '';
    $valid  = ['Diproses','Ditindaklanjuti','Selesai'];

    $st = $pdo->prepare("SELECT * FROM laporan WHERE id=?");
    $st->execute([$id]);
    $lap = $st->fetch();

    if (!$lap) { set_flash('danger', 'Laporan tidak ditemukan.'); redirect('admin/tanggapan.php'); }
    if ($isi === '' || !in_array($status, $valid)) {
        set_flash('danger', 'Isi tanggapan & status wajib diisi dengan benar.');
        redirect('admin/tanggapan.php');
    }

    $fotoPenyelesaian = null;
    $adaFoto = !empty($_FILES['foto_penyelesaian']['name']);
    $wajibFoto = in_array($status, ['Ditindaklanjuti', 'Selesai']);

    // "Ditindaklanjuti" & "Selesai" WAJIB disertai foto bukti. "Diproses" tidak perlu.
    if ($wajibFoto && !$adaFoto) {
        $pesan = $status === 'Selesai'
            ? 'Untuk menyelesaikan laporan, foto bukti penyelesaian WAJIB diunggah.'
            : 'Untuk menindaklanjuti laporan, foto progres perbaikan WAJIB diunggah.';
        set_flash('danger', $pesan);
        redirect('admin/tanggapan.php');
    }
    if ($adaFoto) {
        $up = upload_gambar($_FILES['foto_penyelesaian'], 'penyelesaian');
        if (!$up['success']) {
            set_flash('danger', $up['error']);
            redirect('admin/tanggapan.php');
        }
        $fotoPenyelesaian = $up['filename'];
    }

    // simpan tanggapan + update status laporan
    $pdo->prepare("INSERT INTO tanggapan (laporan_id, admin_id, isi_tanggapan, foto_penyelesaian, status_set) VALUES (?,?,?,?,?)")
        ->execute([$id, $cu['id'], $isi, $fotoPenyelesaian, $status]);
    $pdo->prepare("UPDATE laporan SET status=? WHERE id=?")->execute([$status, $id]);
    log_aktivitas($cu['id'], "Memberi tanggapan pada laporan #$id (status: $status)");
    $judulNotif = $status === 'Selesai' ? 'Laporan selesai ditangani' : 'Tanggapan baru pada laporan Anda';
    buat_notifikasi($pdo, $lap['user_id'], $judulNotif,
        kode_laporan($id, $lap['created_at']) . ' — "' . $lap['judul'] . '" kini berstatus ' . $status . '.',
        'user/detail.php?id=' . $id);
    set_flash('success', 'Tanggapan berhasil dikirim & status diperbarui.');
    redirect('admin/tanggapan.php');
}

// Laporan yang perlu/boleh ditanggapi (sudah diverifikasi, belum/masih berjalan)
$pgWhere = "WHERE l.status IN ('Diproses','Ditindaklanjuti','Selesai')";
$ct = (int)$pdo->query("SELECT COUNT(*) FROM laporan l $pgWhere")->fetchColumn();
$pg = paginate($ct, 10, $_GET['page'] ?? 1);
$rows = $pdo->query(
    "SELECT l.*, u.nama AS pelapor, k.nama_kategori, k.icon,
            (SELECT COUNT(*) FROM tanggapan t WHERE t.laporan_id=l.id) AS jml_tanggapan
     FROM laporan l
     JOIN users u ON u.id=l.user_id
     JOIN kategori k ON k.id=l.kategori_id
     $pgWhere
     ORDER BY FIELD(l.status,'Diproses','Ditindaklanjuti','Selesai'), l.created_at DESC
     LIMIT {$pg['perPage']} OFFSET {$pg['offset']}"
)->fetchAll();

$page_title  = 'Tanggapan Laporan';
$topbar_title = 'Tanggapan & Tindak Lanjut';
$active = 'tanggapan';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="alert-soft info mb-4 reveal">
        <i class="bi bi-lightbulb me-2"></i>
        Berikan tanggapan dan perbarui status. <b>Saat menandai laporan "Selesai", foto bukti penyelesaian wajib diunggah.</b>
      </div>

      <div class="panel reveal">
        <div class="panel-head"><h6 class="mb-0"><i class="bi bi-chat-left-text me-2"></i>Laporan Diverifikasi</h6></div>
        <div class="panel-body p-0">
          <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
              <thead><tr><th>Foto</th><th>Judul</th><th>Pelapor</th><th>Status</th><th>Tanggapan</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-inbox"></i><p class="mt-2 mb-0">Belum ada laporan untuk ditanggapi.</p></div></td></tr>
                <?php else: foreach ($rows as $l):
                  $json = e(json_encode($l, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>
                <tr>
                  <td><img src="<?= foto_url($l['foto_laporan']) ?>" class="thumb" alt=""></td>
                  <td class="fw-semibold text-truncate" style="max-width:200px"><?= e($l['judul']) ?></td>
                  <td><?= e($l['pelapor']) ?></td>
                  <td><?= status_badge($l['status']) ?></td>
                  <td><span class="badge-soft"><i class="bi bi-chat-dots me-1"></i><?= (int)$l['jml_tanggapan'] ?></span></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= url('admin/detail.php?id='.$l['id']) ?>" class="btn btn-ghost btn-sm" title="Lihat bukti"><i class="bi bi-eye"></i></a>
                    <?php if ($l['status'] === 'Selesai'): ?>
                      <span class="text-success small ms-1"><i class="bi bi-check-circle me-1"></i>Selesai</span>
                    <?php else: ?>
                      <button class="btn btn-grad btn-sm" onclick='beriTanggapan(<?= $json ?>)'><i class="bi bi-reply me-1"></i>Tanggapi</button>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?= render_pagination($pg['page'], $pg['pages']) ?>

    </div>
  </main>
</div>

<!-- Modal tanggapan -->
<div class="modal fade" id="modalTanggap" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="laporan_id" id="tId">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-reply me-2"></i>Beri Tanggapan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3 p-3 rounded-3" style="background:var(--surface-2)">
            <small class="text-muted d-block">Laporan</small>
            <b id="tJudul"></b>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Status Baru</label>
            <select name="status_set" id="tStatus" class="form-select" onchange="toggleFoto()">
              <option value="Diproses">Diproses</option>
              <option value="Ditindaklanjuti">Ditindaklanjuti</option>
              <option value="Selesai">Selesai</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Isi Tanggapan</label>
            <textarea name="isi_tanggapan" class="form-control" rows="3" placeholder="Tuliskan tindak lanjut..." required></textarea>
          </div>
          <div class="mb-1" id="fotoWrap">
            <label class="form-label fw-semibold small" id="fotoLabel"></label>
            <input type="file" name="foto_penyelesaian" id="tFoto" class="form-control" accept="image/png,image/jpeg">
            <small class="text-muted" id="fotoHint">Contoh: foto pengerjaan/perbaikan fasilitas. Maks 2MB.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-grad"><i class="bi bi-send me-1"></i>Kirim Tanggapan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  function toggleFoto(){
    const v = tStatus.value;
    if (v === 'Selesai') {
      fotoLabel.innerHTML = '<i class="bi bi-exclamation-circle me-1 text-danger"></i><span class="text-danger">Foto Bukti Penyelesaian (WAJIB)</span>';
      fotoHint.textContent = 'Contoh: jalan sudah ditambal, sampah terangkut. Maks 2MB.';
      tFoto.required = true;
    } else if (v === 'Ditindaklanjuti') {
      fotoLabel.innerHTML = '<i class="bi bi-exclamation-circle me-1 text-danger"></i><span class="text-danger">Foto Progres Perbaikan (WAJIB)</span>';
      fotoHint.textContent = 'Lampirkan foto fasilitas yang sedang dalam perbaikan. Maks 2MB.';
      tFoto.required = true;
    } else {
      fotoLabel.innerHTML = '<i class="bi bi-camera me-1"></i>Foto Pendukung <span class="text-muted">(tidak diperlukan)</span>';
      fotoHint.textContent = 'Status "Diproses" tidak memerlukan foto.';
      tFoto.required = false;
    }
  }
  function beriTanggapan(l){
    tId.value = l.id;
    tJudul.textContent = l.judul;
    tStatus.value = (l.status === 'Diproses') ? 'Ditindaklanjuti' : l.status;
    toggleFoto();
    new bootstrap.Modal('#modalTanggap').show();
  }
</script>
