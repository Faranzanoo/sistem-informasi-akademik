<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_login();
header('Cache-Control: no-store');

$username = (string)$_SESSION['username'];
$idUser = (int)$_SESSION['id_user'];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Password tidak di-trim: spasi di awal/akhir adalah bagian dari password
    $baca = static function (string $k): string {
        return is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    };
    $lama = $baca('lama');
    $baru = $baca('baru');
    $ulang = $baca('ulang');
    $ip = ip_klien();

    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('ganti_password.php');
    }
    if (login_terkunci($koneksi, $username, $ip)) {
        $err['lama'] = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . JENDELA_MENIT . ' menit.';
    } else {
        $stmt = $koneksi->prepare('SELECT password_hash FROM m_users WHERE id_user = ?');
        $stmt->bind_param('i', $idUser);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        $stmt->close();
        if (strlen($lama) > 200 || !$row || !password_verify($lama, $row[0])) {
            catat_gagal_login($koneksi, $username, $ip);   // tebakan password saat ini dihitung seperti gagal login
            $err['lama'] = 'Password saat ini salah.';
        }
        $pesan = password_baru_valid($baru, $username);
        if ($pesan !== null) {
            $err['baru'] = $pesan;
        } elseif ($baru === $lama) {
            $err['baru'] = 'Password baru tidak boleh sama dengan password saat ini.';
        }
        if ($baru !== $ulang) {
            $err['ulang'] = 'Konfirmasi password tidak sama.';
        }
        if (!$err) {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE m_users SET password_hash = ? WHERE id_user = ?');
            $stmt->bind_param('si', $hash, $idUser);
            $stmt->execute();
            $stmt->close();
            hapus_gagal_login($koneksi, $username, $ip);
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            set_flash('success', 'Password berhasil diganti.');
            redirect('ganti_password.php');
        }
    }
}

$msg = static function (string $k) use (&$err): string {
    return isset($err[$k]) ? '<span class="field-error">' . e($err[$k]) . '</span>' : '';
};
render_header('Ganti Password', 'password');
?>
<section class="card card-form">
    <div class="page-head"><div><h2>Ganti Password</h2><p>Akun: <strong><?= e($username) ?></strong> (<?= e(role()) ?>)</p></div></div>
    <form method="post" action="ganti_password.php" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-group"><label for="lama">Password saat ini</label>
            <div class="pw-wrap"><input type="password" id="lama" name="lama" required autocomplete="current-password"><button type="button" class="pw-toggle" data-toggle="lama">Lihat</button></div>
            <?= $msg('lama') ?></div>
        <div class="form-group"><label for="baru">Password baru</label>
            <div class="pw-wrap"><input type="password" id="baru" name="baru" required minlength="8" maxlength="72" autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle="baru">Lihat</button></div>
            <span class="hint">Minimal 8 karakter, mengandung huruf dan angka. Gunakan password yang tidak dipakai di tempat lain.</span><?= $msg('baru') ?></div>
        <div class="form-group"><label for="ulang">Ulangi password baru</label>
            <div class="pw-wrap"><input type="password" id="ulang" name="ulang" required maxlength="72" autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle="ulang">Lihat</button></div>
            <?= $msg('ulang') ?></div>
        <div class="actions">
            <button type="submit" class="btn btn-save">Simpan Password</button>
            <a href="dashboard.php" class="btn btn-back">Batal</a>
        </div>
    </form>
</section>
<?php render_footer();
