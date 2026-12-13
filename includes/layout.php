<?php
declare(strict_types=1);

/** Ikon SVG sederhana (inline, aman untuk CSP). */
function ikon(string $nama, int $ukuran = 20): string
{
    static $p = [
        'cap'       => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'home'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'userplus'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'clip'      => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'award'     => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'moon'      => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'sun'       => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'menu'      => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'panel'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'check'     => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'wallet'    => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'key'       => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
    ];
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nama] ?? '') . '</svg>';
}

/** Menu sidebar: [kode, url, label, ikon, role yang boleh melihat] */
function menu_aplikasi(): array
{
    return [
        ['dashboard', 'dashboard.php', 'Dashboard', 'home', ROLE_SEMUA],
        ['mahasiswa', 'mahasiswa.php', 'Data Mahasiswa', 'users', ROLE_ADMIN],
        ['pegawai', 'pegawai.php', 'Data Guru', 'briefcase', ROLE_ADMIN],
        ['jadwal', 'jadwal.php', 'Jadwal Pelajaran', 'calendar', ROLE_ADMIN],
        ['nilai', 'nilai.php', 'Nilai Akademik', 'award', ROLE_GURU_ADMIN],
        ['absensi', 'absensi.php', 'Absensi', 'check', ROLE_GURU_ADMIN],
        ['spp', 'spp.php', 'Pembayaran SPP', 'wallet', ROLE_SPP],
        ['biodata', 'form.php', 'Biodata', 'clip', ROLE_ADMIN],
        ['akun', 'akun.php', 'Kelola Akun', 'key', ROLE_SUPER],
    ];
}

function layout_app(?bool $set = null): bool
{
    static $v = false;
    if ($set !== null) {
        $v = $set;
    }
    return $v;
}

function render_header(string $judul, string $aktif = '', bool $nav = true): void
{
    $flash = get_flash();
    $app = $nav && sudah_login();
    layout_app($app);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <title><?= e($judul) ?> - SIAK</title>
    <script src="assets/theme.js"></script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $app ? 'app' : 'auth' ?>">
<?php if ($app): ?>
<input type="checkbox" id="side-toggle" class="side-toggle" aria-label="Buka menu">
<aside class="sidebar">
    <a href="dashboard.php" class="brand"><?= ikon('cap', 22) ?><span class="label">SIAK</span></a>
    <nav class="side-nav">
        <?php foreach (menu_aplikasi() as [$kode, $url, $nama, $ico, $roles]): ?>
            <?php if (!in_array(role(), $roles, true)) { continue; } ?>
            <a href="<?= e($url) ?>" class="<?= $aktif === $kode ? 'active' : '' ?>" title="<?= e($nama) ?>"><?= ikon($ico) ?><span class="label"><?= e($nama) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-foot">
        <div class="user-chip">
            <span class="avatar"><?= e(strtoupper(mb_substr((string)$_SESSION['username'], 0, 1))) ?></span>
            <span class="label"><strong><?= e($_SESSION['username']) ?></strong><small><?= e(role()) ?></small></span>
        </div>
        <a href="ganti_password.php" class="side-link<?= $aktif === 'password' ? ' active' : '' ?>" title="Ganti Password"><?= ikon('key') ?><span class="label">Ganti Password</span></a>
        <form method="post" action="keluar.php">
            <?= csrf_field() ?>
            <button type="submit" class="side-logout" title="Keluar"><?= ikon('logout') ?><span class="label">Keluar</span></button>
        </form>
    </div>
</aside>
<label for="side-toggle" class="side-overlay" aria-hidden="true"></label>
<div class="app-main">
    <header class="app-top">
        <label for="side-toggle" class="icon-btn burger" role="button" aria-label="Menu"><?= ikon('menu') ?></label>
        <button type="button" class="icon-btn collapse-btn" data-collapse aria-label="Ciutkan menu"><?= ikon('panel') ?></button>
        <h1 class="top-title"><?= e($judul) ?></h1>
        <div class="top-actions">
            <button type="button" class="icon-btn" data-theme-toggle aria-label="Ganti tema terang/gelap"><span class="ico-moon"><?= ikon('moon') ?></span><span class="ico-sun"><?= ikon('sun') ?></span></button>
        </div>
    </header>
    <main class="container">
<?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
<?php else: ?>
<main class="auth-wrap">
<?php endif;
}

function render_footer(): void
{
    $app = layout_app();
    ?>
<?php if ($app): ?>
    </main>
    <footer class="footer">&copy; 2026 Titan Faranzano. All rights reserved.</footer>
</div>
<dialog id="dlg-konfirmasi" class="dlg">
    <form method="dialog">
        <h3>Konfirmasi</h3>
        <p id="dlg-pesan"></p>
        <div class="dlg-actions">
            <button type="submit" value="batal" class="btn btn-back">Batal</button>
            <button type="submit" value="ya" class="btn btn-delete">Ya, lanjutkan</button>
        </div>
    </form>
</dialog>
<div class="toasts" aria-live="polite"></div>
<?php else: ?>
</main>
<footer class="footer">&copy; 2026 Titan Faranzano. All rights reserved.</footer>
<?php endif; ?>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}
