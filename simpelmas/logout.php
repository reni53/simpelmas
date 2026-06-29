<?php
require_once __DIR__ . '/includes/functions.php';

// Ingat peran sebelum sesi dihapus agar bisa diarahkan ke halaman login yang tepat
$wasAdmin = is_admin();

$_SESSION = [];
session_destroy();
session_start();
set_flash('info', 'Anda telah keluar dari sistem.');

// Admin kembali ke login admin, masyarakat ke login masyarakat
redirect($wasAdmin ? 'admin/login.php' : 'login.php');
