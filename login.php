<?php
require __DIR__ . '/includes/bootstrap.php';

if (sudah_login()) {
    redirect('dashboard.php');
}

// Peran yang boleh masuk. Menu yang terlihat dibatasi per peran (lihat wajib_role di tiap halaman)
const ROLE_BOLEH_LOGIN = ROLE_SEMUA;
// Hash palsu: password_verify tetap dijalankan walau username tidak ada (cegah timing attack)
const HASH_DUMMY = '$2y$10$4mlc3x5Vb2IcurHrweWa8.OLFlmrivwcEH6QgVuWJO.ixlp6IfXzu';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mb_substr(post('username'), 0, 50);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (strlen($password) > 200) {
        $password = '';
    }
    $ip = ip_klien();

    if (!csrf_valid()) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (login_terkunci($koneksi, $username, $ip)) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . JENDELA_MENIT . ' menit.';
    } else {
        // Cari user (prepared statement) lalu verifikasi hash
        $stmt = $koneksi->prepare('SELECT id_user, username, password_hash, role, is_active FROM m_users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($idUserDb, $unameDb, $hashDb, $roleDb, $aktifDb);
        $ditemukan = ($stmt->fetch() === true);
        $stmt->close();

        $boleh = $ditemukan && in_array($roleDb, ROLE_BOLEH_LOGIN, true) && ($aktifDb === null || (int)$aktifDb === 1);
        $valid = password_verify($password, $ditemukan ? $hashDb : HASH_DUMMY) && $boleh;
        if ($valid) {
            session_regenerate_id(true);          // cegah session fixation
            $_SESSION = ['id_user' => (int)$idUserDb, 'username' => $unameDb, 'role' => $roleDb, 'last_active' => time()];
            hapus_gagal_login($koneksi, $username, $ip);
            redirect('dashboard.php');
        }
        catat_gagal_login($koneksi, $username, $ip);
        $error = 'Username atau password salah!';
    }
}

render_header('Login', '', false);
?>
<div class="auth-card">
    <div class="auth-logo"><?= ikon('cap', 28) ?></div>
    <h1>SIAK</h1>
    <p class="sub">Sistem Informasi Akademik</p>
    <?php if ($error !== ''): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="50" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false">
            <span class="hint">Gunakan username, bukan email.</span>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="pw-wrap">
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <button type="button" class="pw-toggle" data-toggle="password">Lihat</button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Masuk</button>
    </form>
    <p class="hint text-center">Lupa password? Hubungi admin sekolah.</p>
</div>
<?php render_footer();
