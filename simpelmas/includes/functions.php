<?php
/**
 * =====================================================================
 *  includes/functions.php  —  Kumpulan fungsi bantu (helper)
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Polyfill mbstring (jaga-jaga bila ekstensi mbstring tidak aktif di server) */
if (!function_exists('mb_substr')) {
    function mb_substr($str, $start, $length = null, $enc = null) {
        return $length === null ? substr((string)$str, $start) : substr((string)$str, $start, $length);
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $enc = null) { return strlen((string)$str); }
}

require_once __DIR__ . '/../config/database.php';

/* ---------------------------------------------------------------------
 *  KEAMANAN & UTILITAS DASAR
 * ------------------------------------------------------------------- */

/** Sanitasi output agar aman dari XSS */
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/** Redirect ke URL tertentu lalu hentikan eksekusi */
function redirect($path) {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/** Ambil base URL aplikasi */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Set flash message (notifikasi sekali tampil) */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Ambil & hapus flash message */
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ---------------------------------------------------------------------
 *  AUTENTIKASI & SESSION
 * ------------------------------------------------------------------- */

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user() {
    global $pdo;
    if (!is_logged_in()) return null;
    static $cache = null;
    if ($cache === null) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cache = $stmt->fetch();
    }
    return $cache;
}

function is_admin() {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

/** Middleware: wajib login */
function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('login.php');
    }
}

/** Middleware: wajib admin */
function require_admin() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login sebagai admin untuk mengakses halaman tersebut.');
        redirect('admin/login.php');
    }
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak. Halaman ini khusus untuk Admin Kelurahan.');
        redirect('user/dashboard.php');
    }
}

/** Middleware: wajib user biasa */
function require_user() {
    require_login();
    if (is_admin()) {
        redirect('admin/dashboard.php');
    }
}

/** Catat aktivitas pengguna */
function log_aktivitas($user_id, $aksi) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO aktivitas (user_id, aksi) VALUES (?, ?)");
    $stmt->execute([$user_id, $aksi]);
}

/* ---------------------------------------------------------------------
 *  UPLOAD FOTO
 * ------------------------------------------------------------------- */

/**
 * Memproses upload gambar dengan validasi lengkap.
 * @return array ['success'=>bool, 'filename'=>string, 'error'=>string]
 */
function upload_gambar($file, $folder = 'laporan') {
    $allowed = ['image/jpeg', 'image/jpg', 'image/png'];
    $maxSize = 2 * 1024 * 1024; // 2 MB

    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Tidak ada file yang dipilih.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Terjadi kesalahan saat mengunggah file.'];
    }
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'Ukuran file maksimal 2 MB.'];
    }

    // Validasi tipe MIME asli (bukan dari ekstensi saja)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed)) {
        return ['success' => false, 'error' => 'Format harus JPG, JPEG, atau PNG.'];
    }

    $ext      = ($mime === 'image/png') ? 'png' : 'jpg';
    $filename = $folder . '_' . uniqid() . '_' . time() . '.' . $ext;
    $target   = __DIR__ . '/../uploads/' . $folder . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $target)) {
        return ['success' => true, 'filename' => $filename];
    }
    return ['success' => false, 'error' => 'Gagal menyimpan file ke server.'];
}

/** URL foto laporan (mendukung data dummy SVG) */
function foto_url($filename, $folder = 'laporan') {
    if (empty($filename)) {
        return url('assets/images/placeholder.svg');
    }
    // file dummy svg ada di assets/images
    if (str_starts_with($filename, 'dummy_')) {
        return url('assets/images/' . $filename);
    }
    return url('uploads/' . $folder . '/' . $filename);
}

/* ---------------------------------------------------------------------
 *  STATUS LAPORAN (warna badge & urutan timeline)
 * ------------------------------------------------------------------- */

function status_badge($status) {
    $map = [
        'Menunggu Verifikasi' => 'badge-status warn',
        'Diproses'            => 'badge-status info',
        'Ditindaklanjuti'     => 'badge-status primary',
        'Selesai'             => 'badge-status success',
        'Ditolak'             => 'badge-status danger',
    ];
    $class = $map[$status] ?? 'badge-status';
    return '<span class="' . $class . '">' . e($status) . '</span>';
}

function status_icon($status) {
    $map = [
        'Menunggu Verifikasi' => 'bi-hourglass-split',
        'Diproses'            => 'bi-gear',
        'Ditindaklanjuti'     => 'bi-tools',
        'Selesai'             => 'bi-check-circle',
        'Ditolak'             => 'bi-x-circle',
    ];
    return $map[$status] ?? 'bi-circle';
}

/** Urutan tahapan untuk progress tracker */
function status_progress($status) {
    $steps = ['Menunggu Verifikasi', 'Diproses', 'Ditindaklanjuti', 'Selesai'];
    if ($status === 'Ditolak') return -1;
    return array_search($status, $steps);
}

/** Label foto bukti pada timeline tanggapan, sesuai status */
function label_foto($status) {
    switch ($status) {
        case 'Selesai':         return 'Foto bukti penyelesaian';
        case 'Ditindaklanjuti': return 'Foto progres perbaikan';
        case 'Ditolak':         return 'Foto dokumentasi';
        default:                return 'Foto kondisi (verifikasi)';
    }
}

/** Render bintang (1..5) sebagai ikon Bootstrap. $val boleh desimal untuk rata-rata. */
function bintang($val, $size = '1rem') {
    $val = (float)$val;
    $html = '<span class="stars" style="font-size:' . $size . '">';
    for ($i = 1; $i <= 5; $i++) {
        if ($val >= $i)            $ic = 'bi-star-fill';
        elseif ($val >= $i - 0.5)  $ic = 'bi-star-half';
        else                       $ic = 'bi-star';
        $html .= '<i class="bi ' . $ic . '"></i>';
    }
    return $html . '</span>';
}

/** Klasifikasi mutu dari nilai rata-rata rating */
function rating_label($avg) {
    if ($avg <= 0) return ['—', 'badge-status info'];
    if ($avg >= 4) return ['Baik', 'badge-status success'];
    if ($avg >= 3) return ['Cukup', 'badge-status warn'];
    return ['Buruk', 'badge-status danger'];
}

/** Apakah nama file merupakan video berdasarkan ekstensi */
function is_video($file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    return in_array($ext, ['mp4', 'webm', 'ogv', 'ogg', 'mov', 'mkv']);
}

/**
 * Upload satu file lampiran (foto ATAU video) milik masyarakat.
 * TANPA batas ukuran di sisi aplikasi (batas hanya dari php.ini server).
 * $file = elemen tunggal dari $_FILES.
 * return: ['success'=>bool, 'filename'=>string, 'tipe'=>'foto'|'video', 'error'=>string]
 */
function upload_lampiran($file, $folder = 'laporan') {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Tidak ada file.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['success' => false, 'error' => 'Ukuran file melebihi batas server (php.ini). Naikkan upload_max_filesize & post_max_size.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Gagal mengunggah file (kode ' . $file['error'] . ').'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $imgMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $vidMimes = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogv',
                 'video/quicktime' => 'mov', 'video/x-matroska' => 'mkv'];

    if (isset($imgMimes[$mime]))      { $tipe = 'foto';  $ext = $imgMimes[$mime]; }
    elseif (isset($vidMimes[$mime]))  { $tipe = 'video'; $ext = $vidMimes[$mime]; }
    else return ['success' => false, 'error' => 'Format tidak didukung. Gunakan foto (JPG/PNG/WebP) atau video (MP4/WebM/MOV).'];

    $dir = __DIR__ . '/../uploads/' . $folder . '/';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);

    $fname = $tipe . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $fname)) {
        return ['success' => false, 'error' => 'Gagal menyimpan file ke server.'];
    }
    return ['success' => true, 'filename' => $fname, 'tipe' => $tipe];
}

/** Format tanggal Indonesia */
function tgl_id($datetime) {
    if (!$datetime) return '-';
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($datetime);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y H:i', $t);
}

function tgl_id_short($date) {
    if (!$date) return '-';
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($date);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/** Inisial nama untuk avatar */
function inisial($nama) {
    $parts = explode(' ', trim($nama));
    $ini = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $ini .= strtoupper(substr($parts[count($parts)-1], 0, 1));
    return $ini;
}

/* ---------------------------------------------------------------------
 *  STATISTIK (dipakai landing & dashboard)
 * ------------------------------------------------------------------- */

function get_statistik() {
    global $pdo;
    return [
        'total'    => (int)$pdo->query("SELECT COUNT(*) FROM laporan")->fetchColumn(),
        'diproses' => (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status IN ('Diproses','Ditindaklanjuti')")->fetchColumn(),
        'selesai'  => (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Selesai'")->fetchColumn(),
        'pengguna' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
    ];
}

/**
 * Cek apakah sebuah kolom ada pada tabel (untuk kompatibilitas bila DB belum di-update).
 * Hasilnya di-cache per-request.
 */
function kolom_ada($pdo, $tabel, $kolom) {
    static $cache = [];
    $key = $tabel . '.' . $kolom;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns
                            WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $q->execute([$tabel, $kolom]);
        return $cache[$key] = ((int)$q->fetchColumn() > 0);
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

/**
 * Pastikan kolom latitude & longitude ada di tabel laporan.
 * Mengecek langsung (tanpa cache), menambahkan bila belum ada.
 * Mengembalikan true bila kedua kolom tersedia setelah pemeriksaan.
 */
function pastikan_kolom_geo($pdo) {
    try {
        $q = $pdo->query("SELECT
              SUM(column_name='latitude')  AS ada_lat,
              SUM(column_name='longitude') AS ada_lng
            FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'laporan'");
        $r = $q->fetch();
        $adaLat = (int)($r['ada_lat'] ?? 0) > 0;
        $adaLng = (int)($r['ada_lng'] ?? 0) > 0;
    } catch (Throwable $e) {
        return false;
    }
    try {
        if (!$adaLat) { $pdo->exec("ALTER TABLE `laporan` ADD COLUMN `latitude` DECIMAL(10,7) NULL AFTER `lokasi`"); $adaLat = true; }
        if (!$adaLng) { $pdo->exec("ALTER TABLE `laporan` ADD COLUMN `longitude` DECIMAL(10,7) NULL AFTER `latitude`"); $adaLng = true; }
    } catch (Throwable $e) {
        // gagal menambah kolom (mis. tak ada izin ALTER) — laporan tetap bisa disimpan tanpa koordinat
    }
    return $adaLat && $adaLng;
}

/**
 * Pastikan tabel tambahan (notifikasi, laporan_komentar) tersedia.
 * Aman & ringan; dijalankan sekali per sesi.
 */
function pastikan_skema($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `notifikasi` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `judul` VARCHAR(150) NOT NULL,
            `pesan` VARCHAR(255) NOT NULL,
            `url` VARCHAR(255) DEFAULT NULL,
            `is_read` TINYINT(1) DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `laporan_komentar` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `laporan_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `isi` TEXT NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`laporan_id`) REFERENCES `laporan`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        pastikan_kolom_geo($pdo);
    } catch (Throwable $e) { /* abaikan; fitur terkait akan menyesuaikan */ }
}

/** Kode tiket laporan yang ramah dibaca, mis. LAP-2026-0007 */
function kode_laporan($id, $created_at = null) {
    $th = $created_at ? date('Y', strtotime($created_at)) : date('Y');
    return 'LAP-' . $th . '-' . str_pad((string)(int)$id, 4, '0', STR_PAD_LEFT);
}

/** Buat notifikasi untuk satu pengguna. */
function buat_notifikasi($pdo, $user_id, $judul, $pesan, $url = null) {
    try {
        $pdo->prepare("INSERT INTO notifikasi (user_id,judul,pesan,url) VALUES (?,?,?,?)")
            ->execute([(int)$user_id, $judul, $pesan, $url]);
    } catch (Throwable $e) {}
}

/** Buat notifikasi untuk SEMUA admin (mis. ada laporan baru). */
function notifikasi_ke_admin($pdo, $judul, $pesan, $url = null) {
    try {
        foreach ($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN) as $aid) {
            buat_notifikasi($pdo, $aid, $judul, $pesan, $url);
        }
    } catch (Throwable $e) {}
}

/** Jumlah notifikasi belum dibaca milik pengguna. */
function notif_belum_dibaca($pdo, $user_id) {
    try {
        $s = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND is_read=0");
        $s->execute([(int)$user_id]);
        return (int)$s->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

/** Ambil notifikasi terbaru milik pengguna. */
function notif_terbaru($pdo, $user_id, $limit = 8) {
    try {
        $limit = max(1, (int)$limit);
        $s = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC LIMIT $limit");
        $s->execute([(int)$user_id]);
        return $s->fetchAll();
    } catch (Throwable $e) { return []; }
}

/* =====================================================================
 *  PROTEKSI CSRF (Cross-Site Request Forgery)
 * ===================================================================== */

/** Ambil token CSRF untuk sesi ini (dibuat sekali, lalu dipakai ulang). */
function csrf_token() {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/** Hidden input token untuk disisipkan ke dalam setiap form POST. */
function csrf_field() {
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Validasi token yang dikirim terhadap token di sesi. */
function csrf_valid($token) {
    return !empty($_SESSION['_csrf']) && is_string($token) && hash_equals($_SESSION['_csrf'], $token);
}

/**
 * Verifikasi otomatis untuk setiap permintaan POST.
 * Bila token tidak valid, kembalikan pengguna dengan pesan, tanpa menjalankan aksi.
 */
function csrf_verify() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    if (csrf_valid($_POST['_token'] ?? '')) return;

    set_flash('danger', 'Sesi keamanan tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.');
    $ref  = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && $host !== '' && strpos($ref, $host) !== false) {
        header('Location: ' . $ref);
    } else {
        header('Location: ' . url('index.php'));
    }
    exit;
}

/* =====================================================================
 *  PAGINASI
 * ===================================================================== */

/** Hitung metadata paginasi dari total baris, item per halaman, dan halaman aktif. */
function paginate($total, $perPage, $page) {
    $total   = max(0, (int)$total);
    $perPage = max(1, (int)$perPage);
    $pages   = max(1, (int)ceil($total / $perPage));
    $page    = min($pages, max(1, (int)$page));
    return [
        'total'   => $total,
        'perPage' => $perPage,
        'pages'   => $pages,
        'page'    => $page,
        'offset'  => ($page - 1) * $perPage,
    ];
}

/** Bangun URL halaman saat ini sambil mempertahankan parameter GET lain (cari/filter). */
function url_with_page($page) {
    $q = $_GET;
    $q['page'] = (int)$page;
    return '?' . http_build_query($q);
}

/** Render navigasi paginasi bergaya Bootstrap. Kosong bila hanya 1 halaman. */
function render_pagination($cur, $pages) {
    $pages = (int)$pages;
    if ($pages <= 1) return '';
    $cur = max(1, min($pages, (int)$cur));
    $h  = '<nav class="d-flex justify-content-center mt-4"><ul class="pagination pagination-soft mb-0">';
    $h .= '<li class="page-item' . ($cur <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . ($cur <= 1 ? '#' : e(url_with_page($cur - 1))) . '"><i class="bi bi-chevron-left"></i></a></li>';
    $start = max(1, $cur - 2);
    $end   = min($pages, $cur + 2);
    if ($start > 1) {
        $h .= '<li class="page-item"><a class="page-link" href="' . e(url_with_page(1)) . '">1</a></li>';
        if ($start > 2) $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $h .= '<li class="page-item' . ($i === $cur ? ' active' : '') . '"><a class="page-link" href="' . e(url_with_page($i)) . '">' . $i . '</a></li>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $h .= '<li class="page-item"><a class="page-link" href="' . e(url_with_page($pages)) . '">' . $pages . '</a></li>';
    }
    $h .= '<li class="page-item' . ($cur >= $pages ? ' disabled' : '') . '"><a class="page-link" href="' . ($cur >= $pages ? '#' : e(url_with_page($cur + 1))) . '"><i class="bi bi-chevron-right"></i></a></li>';
    $h .= '</ul></nav>';
    return $h;
}

// Pastikan skema tambahan tersedia (sekali per sesi) agar kompatibel dgn DB lama.
if (empty($_SESSION['_skema_v']) || $_SESSION['_skema_v'] !== 2) {
    pastikan_skema($pdo);
    $_SESSION['_skema_v'] = 2;
}

// Jalankan proteksi CSRF untuk semua POST (setelah seluruh helper siap).
csrf_verify();
