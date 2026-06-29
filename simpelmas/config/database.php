<?php
/**
 * =====================================================================
 *  config/database.php  —  Koneksi Database (PDO + Prepared Statement)
 * =====================================================================
 *  Menggunakan PDO agar aman dari SQL Injection (parameter binding).
 *  Sesuaikan kredensial di bawah dengan konfigurasi XAMPP Anda.
 * ---------------------------------------------------------------------
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'simpelmas');
define('DB_USER', 'root');      // default XAMPP
define('DB_PASS', '');          // default XAMPP kosong

// Nama folder aplikasi di dalam htdocs (untuk base URL).
// Jika diakses sebagai http://localhost/simpelmas/ maka isi 'simpelmas'.
define('APP_NAME', 'SIMPEL MAS');
define('BASE_URL', '/simpelmas');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center">
            <h2>Koneksi Database Gagal</h2>
            <p>' . htmlspecialchars($e->getMessage()) . '</p>
            <p>Pastikan MySQL aktif di XAMPP dan database <b>simpelmas</b> sudah diimpor.</p>
         </div>');
}
