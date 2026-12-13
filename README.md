# SIAK - Sistem Informasi Akademik

Aplikasi web (PHP native + MySQL) untuk tugas mata kuliah **Pemrograman Web II**.
Mengelola data mahasiswa, guru, jadwal pelajaran, nilai, absensi, dan pembayaran SPP.

## Fitur
- **Ganti Password** untuk semua pengguna, dan **Kelola Akun** (khusus SuperAdmin) untuk mereset password pengguna yang lupa dengan password sementara yang tampil sekali
- **Login** dengan password ter-hash, pembatasan percobaan login, dan session aman
- **Data Mahasiswa** (tambah, ubah, hapus *soft delete*), **Data Guru**, **Jadwal Pelajaran** (menolak jadwal bentrok guru/kelas), **Nilai Akademik** (input per kelas dan mapel, nilai akhir dan predikat otomatis), **Absensi** (input harian per jadwal dan rekap kehadiran), **Pembayaran SPP** (catat per siswa per bulan, mencegah pembayaran ganda), dan **Biodata**
- **Hak akses per peran:**
  - `SuperAdmin` dan `Kurikulum`: semua menu
  - `Guru`: hanya Dashboard (jadwal sendiri), Nilai, dan Absensi untuk kelas dan mapel yang ada di jadwalnya
  - `Keuangan`: hanya Dashboard dan Pembayaran SPP
  - Peran lain (mis. Siswa) tidak bisa login
- Tampilan modern dan responsif: sidebar yang bisa dilipat, mode gelap, pencarian/filter/urut/halaman pada tabel, notifikasi (toast), dan dialog konfirmasi hapus

## Keamanan yang diterapkan
- Semua query memakai **prepared statement** (anti SQL Injection)
- Output di-escape (anti XSS), ditambah header CSP, X-Frame-Options, dll.
- **Token CSRF** pada semua form; hapus data dan logout lewat POST
- Session aman (`HttpOnly`, `SameSite`, regenerasi ID saat login, timeout 30 menit)
- Pembatasan percobaan login (anti brute force) dan pesan error umum
- NIK guru disamarkan di daftar
- Kredensial database ada di `config.php` yang **tidak ikut Git** (`.gitignore`)

## Kebutuhan
PHP 7.4+ (ekstensi `mysqli`, `mbstring`) dan MySQL/MariaDB. Disarankan memakai [Laragon](https://laragon.org).

## Instalasi (Laragon, Windows)
1. Salin folder project ke `C:\laragon\www\sistem-informasi-akademik`, lalu **Start All** di Laragon.
2. Buka **Terminal** Laragon:
   ```bash
   cd C:\laragon\www\sistem-informasi-akademik
   copy config.example.php config.php
   mysql -u root < database.sql
   php tools/buat_admin.php buat admin email@contoh.com
   ```
   Perintah terakhir meminta password (min. 8 karakter) dan membuat akun `SuperAdmin`.
3. Jika tabel `m_users` Anda sudah berisi akun lama berpassword teks biasa, jalankan sekali:
   ```bash
   php tools/buat_admin.php upgrade
   ```
4. Buka `http://localhost/sistem-informasi-akademik/login.php`

**Lupa password:** pengguna meminta admin; SuperAdmin membuka *Kelola Akun > Reset Password*. Jika password SuperAdmin sendiri
hilang, jalankan di terminal: `php tools/buat_admin.php buat <username>`.

**Agar guru bisa login dan mengisi nilai/absensi:** buat akun dengan role `Guru`, lalu tautkan di menu
*Data Guru > Edit > Akun Login*. Guru hanya melihat kelas dan mapel dari jadwalnya sendiri.

## Struktur
```
config.example.php   contoh konfigurasi (config.php dibuat sendiri, tidak di-commit)
koneksi.php          koneksi database
database.sql         skema tabel (tanpa data asli)
includes/            bootstrap keamanan, layout, validasi
assets/              CSS dan JavaScript
tools/buat_admin.php alat terminal untuk membuat akun / upgrade password
*.php                halaman aplikasi
```

## Catatan
GitHub hanya menyimpan kode sumber. GitHub Pages tidak menjalankan PHP/MySQL, sehingga aplikasi
dijalankan lokal (Laragon) atau di hosting PHP.

## Hak Cipta

Copyright (c) 2026 **Titan Faranzano**. All rights reserved.

Kode sumber ini dibuat untuk keperluan tugas mata kuliah Pemrograman Web II. Dilarang menyalin,
memodifikasi, atau mendistribusikan ulang sebagian maupun seluruh isi repository ini tanpa izin
tertulis dari pemilik hak cipta.
