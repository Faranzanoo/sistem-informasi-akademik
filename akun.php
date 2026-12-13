<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_role(ROLE_SUPER);   // hanya SuperAdmin; Kurikulum tidak boleh mereset akun SuperAdmin
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('error', 'Permintaan tidak valid. Silakan coba lagi.');
        redirect('akun.php');
    }
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $stmt = $koneksi->prepare('SELECT username, role FROM m_users WHERE id_user = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $u = $id ? $stmt->get_result()->fetch_assoc() : null;
    $stmt->close();

    if (!$u || !in_array($u['role'], ROLE_SEMUA, true)) {
        set_flash('error', 'Akun tidak ditemukan.');
    } elseif ($id === (int)$_SESSION['id_user']) {
        set_flash('error', 'Untuk mengganti password akun sendiri, gunakan menu Ganti Password.');
    } else {
        $pw = password_sementara();
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare('UPDATE m_users SET password_hash = ? WHERE id_user = ?');
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['reset_info'] = ['username' => $u['username'], 'password' => $pw];   // ditampilkan satu kali
    }
    redirect('akun.php');
}

$info = $_SESSION['reset_info'] ?? null;
unset($_SESSION['reset_info']);

$roles = "'" . implode("','", ROLE_SEMUA) . "'";
$result = $koneksi->query("SELECT u.id_user, u.username, u.email, u.role, u.is_active, p.nama_lengkap
    FROM m_users u LEFT JOIN m_pegawai p ON p.id_user = u.id_user
    WHERE u.role IN ($roles) ORDER BY FIELD(u.role, $roles), u.username");

render_header('Kelola Akun', 'akun');
?>
<?php if ($info): ?>
<div class="secret" role="alert">
    <strong>Password sementara untuk <?= e($info['username']) ?></strong>
    <code><?= e($info['password']) ?></code>
    <p>Catat dan sampaikan ke pengguna. Password ini <strong>hanya tampil sekali</strong> (hilang jika halaman dimuat ulang). Minta pengguna segera menggantinya lewat menu Ganti Password.</p>
</div>
<?php endif; ?>
<section class="card" data-table-scope>
    <div class="page-head"><div><h2>Kelola Akun</h2><p>Reset password pengguna yang lupa. Akun Siswa dan Orang Tua tidak memakai aplikasi ini.</p></div></div>
    <div class="toolbar">
        <div class="search"><?= ikon('search', 18) ?><input type="search" placeholder="Cari username atau nama..." data-table-search aria-label="Cari akun"></div>
        <select data-table-filter="3" aria-label="Filter role">
            <option value="">Semua role</option>
            <?php foreach (ROLE_SEMUA as $r): ?><option value="<?= e($r) ?>"><?= e($r) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="table-wrap">
    <table data-table data-per-page="10">
        <thead><tr><th class="text-center">No</th><th data-sort>Username</th><th data-sort>Nama</th><th>Role</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
        <?php $no = 1; ?>
        <?php while ($r = $result->fetch_assoc()): $diri = (int)$r['id_user'] === (int)$_SESSION['id_user']; ?>
            <tr>
                <td class="text-center no" data-label="No"><?= $no++ ?></td>
                <td data-label="Username"><div><strong><?= e($r['username']) ?></strong><?= $diri ? ' <span class="badge badge-ok">Anda</span>' : '' ?><br><span class="text-muted"><?= e($r['email']) ?></span></div></td>
                <td data-label="Nama"><?= e($r['nama_lengkap'] ?? '-') ?></td>
                <td data-label="Role"><?= e($r['role']) ?></td>
                <td class="text-center" data-label="Status"><?= ($r['is_active'] === null || (int)$r['is_active'] === 1) ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
                <td class="text-center" data-label="Aksi">
                    <?php if ($diri): ?>
                        <a href="ganti_password.php" class="btn btn-back btn-sm">Ganti Password</a>
                    <?php else: ?>
                        <form method="post" action="akun.php" class="inline" data-confirm="Reset password <?= e($r['username']) ?>? Password lamanya tidak berlaku lagi.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id_user'] ?>">
                            <button type="submit" class="btn btn-edit btn-sm">Reset Password</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($no === 1): ?><tr><td colspan="6" class="text-center empty">Belum ada akun.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <div class="table-meta"><span data-table-meta></span><div class="pager" data-table-pager></div></div>
</section>
<?php render_footer();
