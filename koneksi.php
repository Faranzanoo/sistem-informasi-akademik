<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Konfigurasi belum dibuat. Salin config.example.php menjadi config.php.');
}
$config = require $configFile;

// Error MySQL dilempar sebagai exception (tidak pernah ditampilkan mentah ke pengguna)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $koneksi = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    error_log('Koneksi DB gagal: ' . $ex->getMessage());
    http_response_code(500);
    exit(!empty($config['debug']) ? 'Koneksi database gagal: ' . htmlspecialchars($ex->getMessage()) : 'Tidak dapat terhubung ke database.');
}
