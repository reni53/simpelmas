# SIMPEL MAS
### Sistem Informasi Pelayanan dan Laporan Masyarakat

Aplikasi web pengaduan & aspirasi masyarakat skala kelurahan. Dibangun dengan **PHP Native, MySQL, Bootstrap 5, HTML5, CSS3, dan JavaScript** — tanpa framework backend — sesuai ketentuan UAS Praktikum Pemrograman Web.

Aplikasi mengikuti konsep **Input – Process – Output (IPO)**:
- **Input** — masyarakat mengirim laporan beserta foto bukti.
- **Process** — admin kelurahan memverifikasi, menindaklanjuti, dan memberi tanggapan.
- **Output** — status laporan, tanggapan admin, dan foto bukti penyelesaian.

---

## Teknologi
- HTML5, CSS3, JavaScript (vanilla)
- PHP Native (PDO + prepared statement)
- MySQL
- Bootstrap 5.3, Bootstrap Icons, Chart.js, SweetAlert2
- Font: Plus Jakarta Sans

---

## Cara Instalasi (XAMPP)

1. **Salin folder** `simpelmas` ke dalam direktori `htdocs` XAMPP Anda.
   - Windows: `C:\xampp\htdocs\simpelmas`
   - macOS: `/Applications/XAMPP/htdocs/simpelmas`

2. **Jalankan Apache & MySQL** dari XAMPP Control Panel.

3. **Buat database & impor data:**
   - Buka `http://localhost/phpmyadmin`
   - Buat database baru bernama **`simpelmas`** (opsional — file SQL sudah membuatnya otomatis).
   - Pilih menu **Import**, unggah file **`database.sql`**, lalu klik **Go**.

   > Jika Anda meng-update dari versi sebelumnya, impor ulang `database.sql` karena ada tabel baru (`penilaian`, `lampiran`).

4. **Periksa konfigurasi** pada `config/database.php` (default sudah cocok dengan XAMPP):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'simpelmas');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('BASE_URL', '/simpelmas');
   ```
   > Jika folder Anda bukan bernama `simpelmas`, sesuaikan `BASE_URL`.

5. **Buka aplikasi:**
   ```
   http://localhost/simpelmas/
   ```
   - **Login Masyarakat:** `http://localhost/simpelmas/login.php` (atau tombol **Masuk** di beranda)
   - **Login Admin (terpisah):** `http://localhost/simpelmas/admin/login.php` (atau link **Login Admin** di footer)

   > Beranda (landing page) ditujukan untuk masyarakat. Sebelum membuat laporan, masyarakat wajib login terlebih dahulu. Admin memiliki halaman login tersendiri agar tidak tertukar — akun masyarakat tidak bisa masuk lewat login admin, dan sebaliknya.

---

## Akun Demo

Semua akun memakai password: **`password123`**

| Role     | Email                | Keterangan          |
|----------|----------------------|---------------------|
| Admin    | admin@simpelmas.id   | Admin Kelurahan     |
| Masyarakat | budi@gmail.com     | User biasa          |
| Masyarakat | siti@gmail.com     | User biasa          |
| Masyarakat | andi@gmail.com     | User biasa          |

---

## Struktur Folder
```
simpelmas/
├── assets/          # css, js, images (ilustrasi & foto dummy)
├── components/      # komponen reusable (navbar, sidebar, topbar, head, dll)
├── config/          # koneksi database (PDO)
├── includes/        # functions.php (helper, auth, upload, dll)
├── uploads/         # hasil upload foto laporan/penyelesaian/profil
├── user/            # halaman masyarakat (dashboard, buat, riwayat, detail, profil)
├── admin/           # halaman admin (dashboard, laporan, verifikasi, tanggapan, users, statistik)
├── index.php        # landing page
├── login.php / register.php / logout.php
└── database.sql     # skema + data dummy
```

---

## Fitur Utama
- **Autentikasi** dua peran (Masyarakat & Admin) dengan session + proteksi halaman.
- **Buat laporan** dengan bukti **beberapa foto dan/atau video** (boleh salah satu atau keduanya, minimal satu). Drag & drop + preview. **Tanpa batas ukuran dari aplikasi** (batas hanya mengikuti `upload_max_filesize` & `post_max_size` di `php.ini`; untuk video besar, naikkan nilai ini di XAMPP).
- **Tracking status** laporan: Menunggu Verifikasi → Diproses → Ditindaklanjuti → Selesai (atau Ditolak).
- **Alur verifikasi sebagai gerbang**: laporan baru wajib diverifikasi admin terlebih dahulu sebelum tampil di menu **Data Laporan** dan **Tanggapan** (verifikasi cukup setujui/tolak, tanpa foto).
- **Aturan foto pada tanggapan**: status *Diproses* tidak memerlukan foto; status *Ditindaklanjuti* dan *Selesai* **wajib** melampirkan foto bukti. Semua foto (bukti pelapor, foto verifikasi, progres perbaikan, dan bukti penyelesaian) tampil di timeline dan dapat dilihat oleh **kedua belah pihak** (admin lewat halaman Detail, warga lewat menu Riwayat → Detail).
- **CRUD penuh** data laporan, kategori & data user (modal + SweetAlert + pencarian + filter + pagination).
- **Penilaian warga**: setelah laporan **Selesai**, masyarakat memberi rating bintang (1–5) + komentar atas kinerja perbaikan. Satu laporan satu penilaian.
- **Statistik kepuasan** di panel admin: rata-rata rating, klasifikasi Baik/Cukup/Buruk, dan grafik distribusi bintang.
- **Cetak laporan bulanan** (menu *Laporan Bulanan*): pilih bulan & tahun, lalu cetak rekap + rincian sebagai bukti laporan ke atasan (tombol Cetak / `window.print()`).
- **Statistik & grafik** (Chart.js): per status, per kategori, dan tren bulanan.
- **Dark mode**, toast notification, animasi, dan desain responsif (HP/tablet/laptop).

---

## Keamanan Dasar
- Password di-*hash* dengan `password_hash()` (bcrypt).
- Seluruh query memakai **prepared statement** (anti SQL injection).
- Output di-escape via `htmlspecialchars()` (anti XSS).
- Validasi upload: tipe MIME asli (JPG/PNG), ukuran maks 2 MB.
- Regenerasi session ID saat login.

---

*Dibuat untuk keperluan UAS Praktikum Pemrograman Web.*
