<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');

$errors = [];
$old = ['nama'=>'', 'email'=>'', 'no_hp'=>'', 'tanggal_lahir'=>'', 'jenis_kelamin'=>'', 'alamat'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $v) $old[$k] = trim($_POST[$k] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Semua data wajib lengkap
    if ($old['nama'] === '')  $errors[] = 'Nama lengkap wajib diisi.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if ($old['no_hp'] === '') $errors[] = 'No. HP wajib diisi.';
    if (!in_array($old['jenis_kelamin'], ['Laki-laki', 'Perempuan'])) $errors[] = 'Jenis kelamin wajib dipilih.';
    if ($old['alamat'] === '') $errors[] = 'Alamat wajib diisi.';

    // Validasi tanggal lahir + batas usia minimal 15 tahun
    $umur = null;
    if ($old['tanggal_lahir'] === '') {
        $errors[] = 'Tanggal lahir wajib diisi.';
    } else {
        $dob = DateTime::createFromFormat('Y-m-d', $old['tanggal_lahir']);
        $valid = $dob && $dob->format('Y-m-d') === $old['tanggal_lahir'];
        if (!$valid || $dob > new DateTime('today')) {
            $errors[] = 'Tanggal lahir tidak valid.';
        } else {
            $umur = (new DateTime('today'))->diff($dob)->y;
            if ($umur < 15) $errors[] = 'Maaf, pendaftaran hanya untuk usia minimal 15 tahun.';
        }
    }

    if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $konfirmasi) $errors[] = 'Konfirmasi password tidak cocok.';

    // Cek email unik
    if (!$errors) {
        $c = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $c->execute([$old['email']]);
        if ($c->fetch()) $errors[] = 'Email sudah terdaftar.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, no_hp, tanggal_lahir, jenis_kelamin, alamat, role)
                               VALUES (?,?,?,?,?,?,?, 'user')");
        $stmt->execute([$old['nama'], $old['email'], $hash, $old['no_hp'], $old['tanggal_lahir'], $old['jenis_kelamin'], $old['alamat']]);
        $uid = $pdo->lastInsertId();
        log_aktivitas($uid, 'Mendaftar sebagai pengguna baru');
        $_SESSION['user_id'] = $uid;
        $_SESSION['role']    = 'user';
        $_SESSION['nama']    = $old['nama'];
        set_flash('success', 'Pendaftaran berhasil! Selamat datang di SIMPEL MAS.');
        redirect('user/dashboard.php');
    }
}
$page_title = 'Daftar';
include __DIR__ . '/components/head.php';
?>
<div class="auth-wrap">
  <!-- Panel visual -->
  <div class="auth-visual">
    <a href="<?= url('index.php') ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-5">
      <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img" alt="SIMPEL MAS">
      <b class="fs-5">SIMPEL MAS</b>
    </a>
    <div>
      <h2 class="fw-bold mb-3">Bergabunglah Bersama Kami</h2>
      <p style="color:rgba(255,255,255,.85);max-width:380px">Daftar dengan data diri lengkap untuk mulai menyampaikan laporan & aspirasi Anda kepada Kelurahan UNUSA secara online, mudah, dan transparan.</p>
      <div class="glass-mini mt-4" style="max-width:340px">
        <i class="bi bi-shield-check fs-3"></i>
        <p class="mb-1 small">Data Anda aman & terenkripsi. Pendaftaran khusus warga berusia minimal 15 tahun.</p>
      </div>
    </div>
  </div>

  <!-- Form -->
  <div class="auth-form-side">
    <div class="auth-card">
      <div class="d-lg-none text-center mb-4">
        <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img mx-auto" alt="SIMPEL MAS">
      </div>
      <span class="chip mb-3"><i class="bi bi-person-plus-fill me-1"></i>Daftar Akun Baru</span>
      <h3 class="fw-bold mb-1">Buat Akun</h3>
      <p class="text-muted mb-4">Lengkapi <b>seluruh</b> data berikut untuk membuat akun masyarakat.</p>

      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
          <div class="input-icon">
            <i class="bi bi-person"></i>
            <input type="text" name="nama" class="form-control" placeholder="Sesuai KTP" value="<?= e($old['nama']) ?>" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
          <div class="input-icon">
            <i class="bi bi-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= e($old['email']) ?>" required>
          </div>
        </div>
        <div class="row g-3">
          <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">No. HP <span class="text-danger">*</span></label>
            <div class="input-icon">
              <i class="bi bi-telephone"></i>
              <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?= e($old['no_hp']) ?>" required>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
            <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($old['tanggal_lahir']) ?>" max="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
          <select name="jenis_kelamin" class="form-select" required>
            <option value="">— Pilih —</option>
            <option value="Laki-laki" <?= $old['jenis_kelamin']==='Laki-laki'?'selected':'' ?>>Laki-laki</option>
            <option value="Perempuan" <?= $old['jenis_kelamin']==='Perempuan'?'selected':'' ?>>Perempuan</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Alamat <span class="text-danger">*</span></label>
          <div class="input-icon">
            <i class="bi bi-geo-alt"></i>
            <input type="text" name="alamat" class="form-control" placeholder="Jl, RT/RW, Kelurahan" value="<?= e($old['alamat']) ?>" required>
          </div>
        </div>
        <div class="row g-3">
          <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
            <div class="input-icon">
              <i class="bi bi-lock"></i>
              <input type="password" name="password" id="pw" class="form-control" placeholder="Min 6 karakter" required>
              <i class="bi bi-eye-slash" style="left:auto;right:14px;cursor:pointer;z-index:5" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.className=p.type==='password'?'bi bi-eye-slash':'bi bi-eye'"></i>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
            <div class="input-icon">
              <i class="bi bi-shield-lock"></i>
              <input type="password" name="konfirmasi" class="form-control" placeholder="Ulangi password" required>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-grad w-100 py-2 mb-3">Daftar Sekarang <i class="bi bi-arrow-right ms-1"></i></button>
      </form>

      <p class="text-center text-muted mb-0">Sudah punya akun? <a href="<?= url('login.php') ?>" class="fw-semibold">Masuk</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/components/scripts.php'; ?>
<?php if ($errors): ?>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    Swal.fire({ icon:'error', title:'Pendaftaran Gagal', html: <?= json_encode(implode('<br>', $errors)) ?>, confirmButtonColor:'#2563eb' });
  });
</script>
<?php endif; ?>
