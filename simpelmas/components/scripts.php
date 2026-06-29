<?php
/** components/scripts.php — script penutup reusable */
$flash = function_exists('get_flash') ? get_flash() : null;
?>
  <!-- Bootstrap bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <!-- App JS -->
  <?php if (!empty($use_map)): ?>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <?php endif; ?>
  <?php $jsVer = @filemtime(__DIR__ . '/../assets/js/main.js') ?: time(); ?>
  <script src="<?= url('assets/js/main.js') ?>?v=<?= $jsVer ?>"></script>

  <?php if ($flash): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function(){
      var t = <?= json_encode($flash['type']) ?>;
      var m = <?= json_encode($flash['message']) ?>;
      if (t === 'danger' || t === 'warning') {
        // Hal penting (error/peringatan) -> pop-up tengah
        Swal.fire({ icon: (t === 'danger' ? 'error' : 'warning'), text: m, confirmButtonColor: '#2563eb' });
      } else {
        // Info ringan (sukses/info) -> toast kecil di pojok, tidak mengganggu
        Swal.fire({
          toast: true, position: 'top-end',
          icon: (t === 'info' ? 'info' : 'success'),
          title: m, showConfirmButton: false,
          timer: 2000, timerProgressBar: true
        });
      }
    });
  </script>
  <?php endif; ?>
</body>
</html>
