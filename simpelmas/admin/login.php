<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');

$errors = []; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '')    $errors[] = 'Email wajib diisi.';
    if ($password === '') $errors[] = 'Password wajib diisi.';
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if ($user['role'] !== 'admin') {
                $errors[] = 'Akun ini bukan akun Admin. Gunakan halaman Login Masyarakat.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['nama']    = $user['nama'];
                set_flash('success', 'Selamat datang, ' . $user['nama'] . '!');
                redirect('admin/dashboard.php');
            }
        } else { $errors[] = 'Email atau password salah.'; }
    }
}
$page_title = 'Login Admin';
include __DIR__ . '/../components/head.php';
?>
<div class="auth-wrap admin-auth">
  <!-- Panel visual admin -->
  <div class="auth-visual">
    <div class="d-flex align-items-center gap-2 text-white mb-5">
      <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img" alt="SIMPEL MAS">
      <b class="fs-5">SIMPEL MAS</b>
    </div>
    <div>
      <span class="badge-admin mb-3">AREA TERBATAS</span>
      <h2 class="fw-bold mb-3" style="font-size:2.2rem">Portal Admin Kelurahan</h2>
      <p style="color:rgba(255,255,255,.85);max-width:380px">Kelola verifikasi, tindak lanjut, tanggapan, data laporan, forum, dan pengguna dari satu dasbor terpusat.</p>
      <ul class="admin-feat mt-4">
        <li><i class="bi bi-check-circle-fill me-2"></i>Verifikasi & tindak lanjut laporan</li>
        <li><i class="bi bi-check-circle-fill me-2"></i>Statistik & grafik realtime</li>
        <li><i class="bi bi-check-circle-fill me-2"></i>Pantau forum & manajemen pengguna</li>
      </ul>
    </div>
  </div>

  <!-- Form -->
  <div class="auth-form-side">
    <div class="auth-card">
      <div class="d-lg-none text-center mb-4">
        <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img mx-auto" alt="SIMPEL MAS">
      </div>
      <span class="chip chip-admin mb-3"><i class="bi bi-shield-lock me-1"></i>Khusus Admin</span>
      <h3 class="fw-bold mb-1">Login Admin</h3>
      <p class="text-muted mb-4">Masuk menggunakan kredensial admin Kelurahan UNUSA.</p>

      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label fw-semibold">Email Admin</label>
          <div class="input-icon">
            <i class="bi bi-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="admin@unusa.go.id" value="<?= e($email) ?>" required>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold">Password</label>
          <div class="input-icon">
            <i class="bi bi-lock"></i>
            <input type="password" name="password" id="pw" class="form-control" placeholder="••••••••" required>
            <i class="bi bi-eye-slash" style="left:auto;right:14px;cursor:pointer;z-index:5" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.className=p.type==='password'?'bi bi-eye-slash':'bi bi-eye'"></i>
          </div>
        </div>
        <button type="submit" class="btn btn-grad w-100 py-2 mb-3">Masuk Dasbor <i class="bi bi-box-arrow-in-right ms-1"></i></button>
      </form>

      <div class="card-soft p-3" style="background:var(--surface-2)">
        <small class="text-muted d-block mb-1"><i class="bi bi-info-circle me-1"></i><b>Akun Demo Admin</b></small>
        <small class="text-muted">Email: <code>admin@simpelmas.id</code> &nbsp;·&nbsp; Password: <code>password123</code></small>
      </div>
      <p class="text-center mt-3 mb-0">
        <a href="<?= url('login.php') ?>" class="small text-muted"><i class="bi bi-people me-1"></i>Masuk sebagai Masyarakat</a>
      </p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../components/scripts.php'; ?>
<?php if ($errors): ?>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    Swal.fire({ icon:'error', title:'Gagal Masuk', text: <?= json_encode($errors[0]) ?>, confirmButtonColor:'#2563eb' });
  });
</script>
<?php endif; ?>
