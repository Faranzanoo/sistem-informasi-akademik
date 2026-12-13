<?php
/**
 * CONTOH konfigurasi. Salin file ini menjadi config.php lalu isi sesuai server Anda:
 *   Windows (Laragon) : copy config.example.php config.php
 *
 * config.php sudah masuk .gitignore sehingga TIDAK akan ikut ter-push ke GitHub.
 */
return [
    'db_host' => 'localhost',
    'db_user' => 'root',      // default Laragon: root
    'db_pass' => '',          // default Laragon: kosong (ganti di server produksi!)
    'db_name' => 'siak',
    'debug'   => false,       // true hanya saat pengembangan lokal
];
