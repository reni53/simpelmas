<?php
/** components/head.php — <head> reusable
 *  Sediakan variabel $page_title sebelum include.
 */
if (!isset($page_title)) $page_title = 'SIMPEL MAS';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($page_title) ?> · SIMPEL MAS</title>
  <meta name="description" content="Sistem Informasi Pelayanan dan Laporan Masyarakat Kelurahan">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <!-- Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Style aplikasi (dengan cache-busting otomatis agar selalu memuat versi terbaru) -->
  <?php $cssVer = @filemtime(__DIR__ . '/../assets/css/style.css') ?: time(); ?>
  <link href="<?= url('assets/css/style.css') ?>?v=<?= $cssVer ?>" rel="stylesheet">
  <?php if (!empty($use_map)): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <?php endif; ?>
  <link rel="icon" type="image/png" href="<?= url('assets/images/logo.png') ?>">
</head>
<body>
