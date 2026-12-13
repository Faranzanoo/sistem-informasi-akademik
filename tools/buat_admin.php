<?php
/**
 * Alat bantu terminal (CLI) untuk mengelola akun login.
 *
 *   php tools/buat_admin.php buat <username> <email>   -> buat akun SuperAdmin baru
 *   php tools/buat_admin.php buat <username>           -> reset password akun yang sudah ada
 *                                                         (sekaligus dijadikan SuperAdmin & aktif)
 *   php tools/buat_admin.php upgrade                   -> ubah password lama (teks biasa) menjadi hash aman
 *
 * Hanya bisa dijalankan dari terminal, tidak dari browser.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../koneksi.php';

/** Pastikan kolom password_hash cukup panjang untuk menyimpan hash (min. 60 karakter). */
function pastikan_kolom_hash(mysqli $db): void
{
    $r = $db->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'm_users' AND COLUMN_NAME = 'password_hash'")->fetch_row();
    if ($r && (int)$r[0] < 60) {
        $db->query('ALTER TABLE m_users MODIFY password_hash VARCHAR(255) NOT NULL');
    }
}

$perintah = $argv[1] ?? '';

if ($perintah === 'buat' && !empty($argv[2])) {
    $username = $argv[2];
    $email = $argv[3] ?? '';
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $username)) {
        exit("Username harus 3-50 karakter (huruf, angka, _ . -).\n");
    }

    $stmt = $koneksi->prepare('SELECT 1 FROM m_users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $ada = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$ada && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)) {
        exit("Akun baru butuh email yang valid:\n  php tools/buat_admin.php buat $username email@contoh.com\n");
    }

    echo "Password untuk '$username' (min. 8 karakter): ";
    $pw = rtrim((string)fgets(STDIN), "\r\n");
    if (strlen($pw) < 8 || strlen($pw) > 200) {
        exit("Password minimal 8 karakter.\n");
    }
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    pastikan_kolom_hash($koneksi);

    try {
        if ($ada) {
            $stmt = $koneksi->prepare("UPDATE m_users SET password_hash = ?, role = 'SuperAdmin', is_active = 1 WHERE username = ?");
            $stmt->bind_param('ss', $hash, $username);
        } else {
            $stmt = $koneksi->prepare("INSERT INTO m_users (username, password_hash, email, role, is_active) VALUES (?, ?, ?, 'SuperAdmin', 1)");
            $stmt->bind_param('sss', $username, $hash, $email);
        }
        $stmt->execute();
    } catch (mysqli_sql_exception $ex) {
        exit($ex->getCode() === 1062 ? "Email tersebut sudah dipakai akun lain.\n" : 'Gagal: ' . $ex->getMessage() . "\n");
    }
    echo $ada ? "Password '$username' diganti; akun dijadikan SuperAdmin.\n" : "Akun SuperAdmin '$username' berhasil dibuat.\n";
    exit;
}

if ($perintah === 'upgrade') {
    pastikan_kolom_hash($koneksi);
    $res = $koneksi->query('SELECT username, password_hash FROM m_users');
    $upd = $koneksi->prepare('UPDATE m_users SET password_hash = ? WHERE username = ?');
    $n = 0;
    while ($r = $res->fetch_assoc()) {
        if (empty(password_get_info($r['password_hash'])['algo'])) {   // belum berupa hash
            $hash = password_hash($r['password_hash'], PASSWORD_DEFAULT);
            $upd->bind_param('ss', $hash, $r['username']);
            $upd->execute();
            $n++;
        }
    }
    echo "$n akun diubah menjadi hash. Password login tetap sama seperti sebelumnya.\n";
    echo "Catatan: hanya akun berperan SuperAdmin/Kurikulum yang bisa login ke web ini.\n";
    exit;
}

echo "Pemakaian:\n  php tools/buat_admin.php buat <username> <email>\n  php tools/buat_admin.php buat <username>      (reset password)\n  php tools/buat_admin.php upgrade\n";
