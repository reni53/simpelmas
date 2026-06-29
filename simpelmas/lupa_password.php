<?php
/**
 * lupa_password.php — Reset password mandiri untuk masyarakat.
 * Verifikasi identitas via email + tanggal lahir (data yang sudah terdaftar),
 * lalu atur password baru. Tanpa infrastruktur email.
 */
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');

$errors = []; $sukses = false;
$email = ''; $tgl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $tgl   = $_POST['tanggal_lahir'] ?? '';
    $pw    = $_POST['password'] ?? '';
    $pw2   = $_POST['konfirmasi'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if ($tgl === '') $errors[] = 'Tanggal lahir wajib diisi.';
    if (strlen($pw) < 6) $errors[] = 'Password baru minimal 6 karakter.';
    if ($pw !== $pw2) $errors[] = 'Konfirmasi password tidak cocok.';

    if (!$errors) {
        // Cocokkan email + tanggal lahir pada akun masyarakat
        $st = $pdo->prepare("SELECT * FROM users WHERE email=? AND role='user' LIMIT 1");
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || empty($u['tanggal_lahir']) || $u['tanggal_lahir'] !== $tgl) {
            $errors[] = 'Data tidak cocok. Pastikan email dan tanggal lahir sesuai dengan yang terdaftar.';
        } else {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $u['id']]);
            log_aktivitas($u['id'], 'Mereset password mandiri');
            $sukses = true;
        }
    }
}

$page_title = 'Lupa Password';
include __DIR__ . '/components/head.php';
?>
<div class="auth-wrap">
  <div class="auth-visual">
    <a href="<?= url('index.php') ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-5">
      <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img" alt="SIMPEL MAS">
      <b class="fs-5">SIMPEL MAS</b>
    </a>
    <div>
      <h2 class="fw-bold mb-3">Atur Ulang Password</h2>
      <p style="color:rgba(255,255,255,.85);max-width:380px">Verifikasi identitas Anda menggunakan email dan tanggal lahir yang terdaftar, lalu buat password baru.</p>
      <div class="glass-mini mt-4" style="max-width:340px">
        <i class="bi bi-shield-lock fs-3"></i>
        <p class="mb-0 small">Demi keamanan, password lama tidak pernah ditampilkan. Anda hanya bisa menggantinya dengan yang baru.</p>
      </div>
    </div>
  </div>

  <div class="auth-form-side">
    <div class="auth-card">
      <div class="d-lg-none text-center mb-4">
        <img src="<?= url('assets/images/logo.png') ?>" class="brand-logo-img mx-auto" alt="SIMPEL MAS">
      </div>
      <span class="chip mb-3"><i class="bi bi-key-fill me-1"></i>Reset Password</span>
      <h3 class="fw-bold mb-1">Lupa Password</h3>
      <p class="text-muted mb-4">Isi data berikut untuk membuat password baru.</p>

      <?php if ($sukses): ?>
        <div class="card-soft p-4 text-center" style="background:var(--surface-2)">
          <i class="bi bi-check-circle-fill text-success" style="font-size:2.4rem"></i>
          <h5 class="fw-bold mt-2">Password Berhasil Diubah</h5>
          <p class="text-muted small mb-3">Silakan masuk menggunakan password baru Anda.</p>
          <a href="<?= url('login.php') ?>" class="btn btn-grad w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk Sekarang</a>
        </div>
      <?php else: ?>
      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label fw-semibold">Email Terdaftar</label>
          <div class="input-icon"><i class="bi bi-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= e($email) ?>" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Tanggal Lahir</label>
          <div class="input-icon"><i class="bi bi-calendar"></i>
            <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($tgl) ?>" max="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <hr class="my-3">
        <div class="mb-3">
          <label class="form-label fw-semibold">Password Baru</label>
          <div class="input-icon"><i class="bi bi-lock"></i>
            <input type="password" name="password" id="pw" class="form-control" placeholder="Minimal 6 karakter" required>
            <i class="bi bi-eye-slash" style="left:auto;right:14px;cursor:pointer;z-index:5" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.className=p.type==='password'?'bi bi-eye-slash':'bi bi-eye'"></i>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
          <div class="input-icon"><i class="bi bi-lock-fill"></i>
            <input type="password" name="konfirmasi" class="form-control" placeholder="Ulangi password baru" required>
          </div>
        </div>
        <button type="submit" class="btn btn-grad w-100 py-2 mb-3">Atur Ulang Password <i class="bi bi-arrow-right ms-1"></i></button>
      </form>
      <?php endif; ?>

      <p class="text-center text-muted mb-0"><a href="<?= url('login.php') ?>" class="fw-semibold"><i class="bi bi-arrow-left me-1"></i>Kembali ke Masuk</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/components/scripts.php'; ?>
<?php if ($errors): ?>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    Swal.fire({ icon:'error', title:'Periksa Kembali', html: <?= json_encode(implode('<br>', $errors)) ?>, confirmButtonColor:'#2563eb' });
  });
</script>
<?php endif; ?>
