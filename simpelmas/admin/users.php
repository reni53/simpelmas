<?php
/**
 * admin/users.php — Data User.
 * Admin dapat: menambah akun, MELIHAT profil terbaru masyarakat, dan mengganti password.
 * Admin TIDAK dapat mengubah data diri masyarakat (demi privasi & keamanan).
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cu = current_user();

/* HAPUS */
if (isset($_POST['delete'])) {
    $del = (int)$_POST['delete'];
    if ($del === (int)$cu['id']) {
        set_flash('danger', 'Anda tidak dapat menghapus akun sendiri.');
    } else {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$del]);
        log_aktivitas($cu['id'], "Menghapus user #$del");
        set_flash('success', 'User berhasil dihapus.');
    }
    redirect('admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    /* TAMBAH akun baru (data lengkap seperti registrasi + foto) */
    if ($aksi === 'tambah') {
        $nama   = trim($_POST['nama'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $no_hp  = trim($_POST['no_hp'] ?? '');
        $tgl    = trim($_POST['tanggal_lahir'] ?? '');
        $jk     = $_POST['jenis_kelamin'] ?? '';
        $alamat = trim($_POST['alamat'] ?? '');
        $role   = in_array(($_POST['role'] ?? 'user'), ['user','admin']) ? $_POST['role'] : 'user';
        $pass   = $_POST['password'] ?? '';

        $err = '';
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Nama & email valid wajib diisi.';
        } elseif ($no_hp === '' || $tgl === '' || $alamat === '' || !in_array($jk, ['Laki-laki','Perempuan'])) {
            $err = 'Lengkapi semua data: No. HP, tanggal lahir, jenis kelamin, dan alamat.';
        } elseif (strlen($pass) < 6) {
            $err = 'Password minimal 6 karakter.';
        }
        // validasi tanggal
        if (!$err) {
            $dob = DateTime::createFromFormat('Y-m-d', $tgl);
            if (!$dob || $dob->format('Y-m-d') !== $tgl || $dob > new DateTime('today')) {
                $err = 'Tanggal lahir tidak valid.';
            } elseif ($role === 'user' && (new DateTime('today'))->diff($dob)->y < 15) {
                $err = 'Akun masyarakat minimal berusia 15 tahun.';
            }
        }
        // email unik
        if (!$err) {
            $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email=?");
            $c->execute([$email]);
            if ($c->fetchColumn() > 0) $err = 'Email sudah terdaftar.';
        }
        if ($err) { set_flash('danger', $err); redirect('admin/users.php'); }

        // foto profil opsional
        $foto = null;
        if (!empty($_FILES['foto_profil']['name'])) {
            $up = upload_lampiran($_FILES['foto_profil'], 'profil');
            if (!$up['success'] || $up['tipe'] !== 'foto') {
                set_flash('danger', $up['error'] ?? 'Format foto tidak didukung (gunakan JPG/PNG).');
                redirect('admin/users.php');
            }
            $foto = $up['filename'];
        }

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (nama,email,password,no_hp,tanggal_lahir,jenis_kelamin,alamat,role,foto_profil)
                       VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$nama, $email, $hash, $no_hp, $tgl, $jk, $alamat, $role, $foto]);
        log_aktivitas($cu['id'], "Menambah user $email");
        set_flash('success', 'User baru berhasil ditambahkan.');
        redirect('admin/users.php');
    }

    /* GANTI PASSWORD (admin hanya boleh ubah password, bukan data diri) */
    if ($aksi === 'password') {
        $id   = (int)($_POST['id'] ?? 0);
        $pass = $_POST['password'] ?? '';
        if (strlen($pass) < 6) {
            set_flash('danger', 'Password minimal 6 karakter.');
            redirect('admin/users.php');
        }
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $id]);
        log_aktivitas($cu['id'], "Mengganti password user #$id");
        set_flash('success', 'Password user berhasil diperbarui.');
        redirect('admin/users.php');
    }
}

$q = trim($_GET['q'] ?? '');
$where = ''; $params = [];
if ($q !== '') { $where = " WHERE u.nama LIKE ? OR u.email LIKE ?"; $params[] = "%$q%"; $params[] = "%$q%"; }

$cs = $pdo->prepare("SELECT COUNT(*) FROM users u" . $where);
$cs->execute($params);
$pg = paginate((int)$cs->fetchColumn(), 10, $_GET['page'] ?? 1);

$sql = "SELECT u.*, (SELECT COUNT(*) FROM laporan l WHERE l.user_id=u.id) AS jml_laporan FROM users u"
     . $where
     . " ORDER BY u.role='admin' DESC, u.created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title  = 'Data User';
$topbar_title = 'Data User';
$active = 'users';
include __DIR__ . '/../components/head.php';
?>
<div class="dash-body">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <main class="dash-main">
    <?php include __DIR__ . '/../components/topbar.php'; ?>
    <div class="dash-content">

      <div class="alert-soft info mb-4 reveal">
        <i class="bi bi-shield-lock me-2"></i>Demi privasi warga, admin hanya dapat <b>melihat</b> profil dan <b>mengganti password</b>. Data diri hanya dapat diubah oleh pemilik akun.
      </div>

      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-4 reveal">
        <form class="input-icon" method="GET" style="max-width:320px;width:100%">
          <i class="bi bi-search"></i>
          <input type="text" name="q" class="form-control" placeholder="Cari nama / email..." value="<?= e($q) ?>">
        </form>
        <button class="btn btn-grad" onclick="tambahUser()"><i class="bi bi-person-plus me-1"></i>Tambah User</button>
      </div>

      <div class="panel reveal">
        <div class="panel-body p-0">
          <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
              <thead><tr><th>User</th><th>Email</th><th>No. HP</th><th>Role</th><th>Laporan</th><th>Bergabung</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($users as $u):
                  $json = e(json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <?php if (!empty($u['foto_profil'])): ?>
                        <img src="<?= foto_url($u['foto_profil'], 'profil') ?>" class="avatar-circle" alt="">
                      <?php else: ?>
                        <div class="avatar-circle"><?= inisial($u['nama']) ?></div>
                      <?php endif; ?>
                      <span class="fw-semibold"><?= e($u['nama']) ?></span>
                    </div>
                  </td>
                  <td class="text-muted small"><?= e($u['email']) ?></td>
                  <td class="text-muted small"><?= e($u['no_hp'] ?: '-') ?></td>
                  <td>
                    <?php if ($u['role'] === 'admin'): ?>
                      <span class="badge-status primary">Admin</span>
                    <?php else: ?>
                      <span class="badge-status info">Masyarakat</span>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge-soft"><?= (int)$u['jml_laporan'] ?></span></td>
                  <td class="text-muted small"><?= tgl_id_short($u['created_at']) ?></td>
                  <td class="text-end text-nowrap">
                    <button class="btn btn-ghost btn-sm" title="Lihat profil" onclick='lihatUser(<?= $json ?>)'><i class="bi bi-eye"></i></button>
                    <button class="btn btn-ghost btn-sm" title="Ganti password" onclick='passUser(<?= $json ?>)'><i class="bi bi-key"></i></button>
                    <?php if ((int)$u['id'] !== (int)$cu['id']): ?>
                    <button class="btn btn-ghost btn-sm text-danger" title="Hapus"
                      onclick="confirmDelete('<?= url('admin/users.php?delete='.$u['id']) ?>','User & seluruh laporannya akan dihapus.')">
                      <i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?= render_pagination($pg['page'], $pg['pages']) ?>

    </div>
  </main>
</div>

<!-- Modal LIHAT profil (read-only) -->
<div class="modal fade" id="modalLihat" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-vcard me-2"></i>Profil Pengguna</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="text-center mb-3">
          <div id="lvAvatarWrap"></div>
          <h5 class="fw-bold mb-0" id="lvNama"></h5>
          <span class="badge-status info" id="lvRole"></span>
        </div>
        <div class="data-grid">
          <div class="datarow"><div class="datarow-ic"><i class="bi bi-envelope"></i></div><div><small>Email</small><div class="datarow-val" id="lvEmail"></div></div></div>
          <div class="datarow"><div class="datarow-ic"><i class="bi bi-telephone"></i></div><div><small>No. HP</small><div class="datarow-val" id="lvHp"></div></div></div>
          <div class="datarow"><div class="datarow-ic"><i class="bi bi-calendar-event"></i></div><div><small>Tanggal Lahir</small><div class="datarow-val" id="lvTgl"></div></div></div>
          <div class="datarow"><div class="datarow-ic"><i class="bi bi-gender-ambiguous"></i></div><div><small>Jenis Kelamin</small><div class="datarow-val" id="lvJk"></div></div></div>
        </div>
        <div class="datarow mt-3"><div class="datarow-ic"><i class="bi bi-geo-alt"></i></div><div><small>Alamat</small><div class="datarow-val" id="lvAlamat"></div></div></div>
        <div class="datarow mt-3"><div class="datarow-ic"><i class="bi bi-clock-history"></i></div><div><small>Bergabung</small><div class="datarow-val" id="lvJoin"></div></div></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-grad btn-sm" onclick="bootstrap.Modal.getInstance(document.getElementById('modalLihat')).hide(); passUserById(window._lvId, window._lvNama)"><i class="bi bi-key me-1"></i>Ganti Password</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal TAMBAH user -->
<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Tambah User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3">
          <div class="col-12">
            <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control" required>
          </div>
          <div class="col-md-7">
            <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-md-5">
            <label class="form-label fw-semibold small">Role</label>
            <select name="role" class="form-select">
              <option value="user">Masyarakat</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small">No. HP <span class="text-danger">*</span></label>
            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small">Tanggal Lahir <span class="text-danger">*</span></label>
            <input type="date" name="tanggal_lahir" class="form-control" max="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small">Jenis Kelamin <span class="text-danger">*</span></label>
            <select name="jenis_kelamin" class="form-select" required>
              <option value="">— Pilih —</option>
              <option value="Laki-laki">Laki-laki</option>
              <option value="Perempuan">Perempuan</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small">Password <span class="text-danger">*</span> <span class="text-muted">(min 6)</span></label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold small">Alamat <span class="text-danger">*</span></label>
            <textarea name="alamat" class="form-control" rows="2" placeholder="Jl, RT/RW, Kelurahan" required></textarea>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold small">Foto Profil <span class="text-muted">(opsional, JPG/PNG)</span></label>
            <input type="file" name="foto_profil" class="form-control" accept="image/jpeg,image/png,image/webp">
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

<!-- Modal GANTI PASSWORD -->
<div class="modal fade" id="modalPass" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="password">
        <input type="hidden" name="id" id="pId">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-key me-2"></i>Ganti Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="text-muted small">Mengganti password untuk: <b id="pNama"></b></p>
          <label class="form-label fw-semibold small">Password Baru</label>
          <input type="password" name="password" class="form-control" placeholder="Min 6 karakter" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-grad"><i class="bi bi-save me-1"></i>Simpan Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/scripts.php'; ?>
<script>
  function fotoUrl(f){ const b='<?= url('') ?>'; if(!f) return ''; if(f.indexOf('dummy_')===0) return b+'/assets/images/'+f; return b+'/uploads/profil/'+f; }
  function inisialJs(n){ const p=(n||'').trim().split(/\s+/); return ((p[0]?p[0][0]:'')+(p.length>1?p[p.length-1][0]:'')).toUpperCase(); }
  function tglId(d){ if(!d) return '-'; const b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; const t=new Date(d); if(isNaN(t)) return '-'; return t.getDate()+' '+b[t.getMonth()]+' '+t.getFullYear(); }

  function tambahUser(){ new bootstrap.Modal('#modalUser').show(); }

  function lihatUser(u){
    window._lvId = u.id; window._lvNama = u.nama;
    const w = document.getElementById('lvAvatarWrap');
    if (u.foto_profil) w.innerHTML = '<img src="'+fotoUrl(u.foto_profil)+'" class="avatar-lg mx-auto d-block mb-2" alt="">';
    else w.innerHTML = '<div class="avatar-lg avatar-init mx-auto mb-2">'+inisialJs(u.nama)+'</div>';
    lvNama.textContent = u.nama;
    lvRole.textContent = (u.role==='admin'?'Admin Kelurahan':'Masyarakat');
    lvEmail.textContent = u.email || '-';
    lvHp.textContent = u.no_hp || '-';
    lvTgl.textContent = tglId(u.tanggal_lahir);
    lvJk.textContent = u.jenis_kelamin || '-';
    lvAlamat.textContent = u.alamat || '-';
    lvJoin.textContent = tglId(u.created_at);
    new bootstrap.Modal('#modalLihat').show();
  }
  function passUser(u){ passUserById(u.id, u.nama); }
  function passUserById(id, nama){
    document.getElementById('pId').value = id;
    document.getElementById('pNama').textContent = nama;
    new bootstrap.Modal('#modalPass').show();
  }
</script>
