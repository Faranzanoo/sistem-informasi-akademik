<?php
declare(strict_types=1);

// ---------- Header keamanan ----------
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

// ---------- Session aman ----------
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
if (session_status() === PHP_SESSION_NONE) {
    session_name('siak_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
// Logout otomatis setelah 30 menit tidak aktif
if (!empty($_SESSION['username'])) {
    if (time() - (int)($_SESSION['last_active'] ?? 0) > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['last_active'] = time();
    }
}

// ---------- Fungsi bantu ----------
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Ambil input POST sebagai string (aman terhadap input array seperti nama[]=x). */
function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function sudah_login(): bool
{
    return !empty($_SESSION['username']);
}

function wajib_login(): void
{
    if (!sudah_login()) {
        redirect('login.php');
    }
}

const ROLE_ADMIN = ['SuperAdmin', 'Kurikulum'];
const ROLE_GURU_ADMIN = ['SuperAdmin', 'Kurikulum', 'Guru'];        // nilai, absensi
const ROLE_SPP = ['SuperAdmin', 'Kurikulum', 'Keuangan'];           // pembayaran SPP
const ROLE_SEMUA = ['SuperAdmin', 'Kurikulum', 'Guru', 'Keuangan'];

function role(): string
{
    return (string)($_SESSION['role'] ?? '');
}

function is_admin(): bool
{
    return in_array(role(), ROLE_ADMIN, true);
}

/** Halaman hanya untuk peran tertentu; selain itu tampil 403. */
function wajib_role(array $roles): void
{
    wajib_login();
    if (!in_array(role(), $roles, true)) {
        http_response_code(403);
        render_header('Akses ditolak', '');
        echo '<section class="card"><h2>Akses ditolak</h2><p>Akun Anda tidak memiliki izin untuk membuka halaman ini.</p>'
            . '<p><a class="btn btn-add" href="dashboard.php">Kembali ke Dashboard</a></p></section>';
        render_footer();
        exit;
    }
}

function wajib_admin(): void
{
    wajib_role(ROLE_ADMIN);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- Database & penanganan error ----------
require_once __DIR__ . '/../koneksi.php';   // menyediakan $koneksi dan $config

ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $ex) use ($config) {
    error_log((string)$ex);   // detail hanya masuk log server
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo !empty($config['debug']) ? '<pre>' . e($ex->getMessage()) . '</pre>' : 'Terjadi kesalahan pada server.';
});

require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/akademik.php';
