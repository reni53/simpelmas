<?php
require_once __DIR__ . '/includes/functions.php';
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
            if ($user['role'] === 'admin') {
                $errors[] = 'Akun ini adalah akun Admin. Silakan masuk melalui Halaman Login Admin.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['nama']    = $user['nama'];
                set_flash('success', 'Selamat datang, ' . $user['nama'] . '!');
                redirect('user/dashboard.php');
            }
        } else { $errors[] = 'Email atau password salah.'; }
    }
}
$page_title = 'Masuk';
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
      <h2 class="fw-bold mb-3">Selamat Datang Kembali</h2>
      <p style="color:rgba(255,255,255,.85);max-width:380px">Masuk untuk membuat laporan baru, memantau status, dan berinteraksi dengan petugas Kelurahan UNUSA.</p>
      <div class="glass-mini mt-4" style="max-width:340px">
        <i class="bi bi-quote fs-3"></i>
        <p class="mb-1 small">"Laporan jalan rusak saya ditindaklanjuti hanya dalam 3 hari. Sangat membantu!"</p>
        <small style="color:rgba(255,255,255,.7)">— Warga Jl. Tenggilis Utara</small>
      </div>
    </div>
  </div>

  <!-- Form -->
  <div class="auth-form-side">
    <div class="auth-card">
      <div class="d-lg-none text-center mb-4">
        <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img mx-auto" alt="SIMPEL MAS">
      </div>
      <span class="chip mb-3"><i class="bi bi-people-fill me-1"></i>Portal Masyarakat</span>
      <h3 class="fw-bold mb-1">Masuk Akun</h3>
      <p class="text-muted mb-4">Silakan masuk untuk membuat & memantau laporan Anda.</p>

      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label fw-semibold">Email</label>
          <div class="input-icon">
            <i class="bi bi-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= e($email) ?>" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Password</label>
          <div class="input-icon">
            <i class="bi bi-lock"></i>
            <input type="password" name="password" id="pw" class="form-control" placeholder="••••••••" required>
            <i class="bi bi-eye-slash" style="left:auto;right:14px;cursor:pointer;z-index:5" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.className=p.type==='password'?'bi bi-eye-slash':'bi bi-eye'"></i>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember">
            <label class="form-check-label small" for="remember">Ingat saya</label>
          </div>
          <a href="<?= url('lupa_password.php') ?>" class="small">Lupa password?</a>
        </div>
        <button type="submit" class="btn btn-grad w-100 py-2 mb-3">Masuk <i class="bi bi-box-arrow-in-right ms-1"></i></button>
      </form>

      <p class="text-center text-muted mb-3">Belum punya akun? <a href="<?= url('register.php') ?>" class="fw-semibold">Daftar</a></p>

      <div class="card-soft p-3" style="background:var(--surface-2)">
        <small class="text-muted d-block mb-1"><i class="bi bi-info-circle me-1"></i><b>Akun Demo Masyarakat</b></small>
        <small class="text-muted">Email: <code>budi@gmail.com</code> &nbsp;·&nbsp; Password: <code>password123</code></small>
      </div>
      <p class="text-center mt-3 mb-1">
        <a href="<?= url('admin/login.php') ?>" class="small text-muted"><i class="bi bi-shield-lock me-1"></i>Masuk sebagai Admin Kelurahan</a>
      </p>
      <p class="text-center mb-0"><a href="<?= url('index.php') ?>" class="small text-muted"><i class="bi bi-arrow-left me-1"></i>Kembali ke beranda</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/components/scripts.php'; ?>
<?php if ($errors): ?>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    Swal.fire({ icon:'error', title:'Gagal Masuk', text: <?= json_encode($errors[0]) ?>, confirmButtonColor:'#2563eb' });
  });
</script>
<?php endif; ?>
