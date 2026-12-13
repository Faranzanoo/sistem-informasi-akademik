<?php
declare(strict_types=1);

const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const PENDIDIKAN = ['D3', 'S1', 'S2', 'S3'];
const REGEX_NAMA = '/^[\p{L} .\'\-]+$/u';   // huruf, spasi, titik, apostrof, strip

function atau_null(string $s): ?string
{
    return $s === '' ? null : $s;
}

function tanggal_valid(string $s, bool $bolehMasaDepan = false): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $s);
    return $dt && $dt->format('Y-m-d') === $s && ($bolehMasaDepan || $s <= date('Y-m-d'));
}

function masker_nik(?string $n): string
{
    $n = (string)$n;
    return strlen($n) < 9 ? ($n === '' ? '-' : $n) : substr($n, 0, 4) . str_repeat('*', strlen($n) - 8) . substr($n, -4);
}

/** Bobot nilai akhir: tugas 30%, UTS 30%, UAS 40%. */
function hitung_akhir(float $tugas, float $uts, float $uas): float
{
    return round($tugas * 0.3 + $uts * 0.3 + $uas * 0.4, 2);
}

function predikat_nilai(float $n): string
{
    return $n >= 90 ? 'A' : ($n >= 80 ? 'B' : ($n >= 70 ? 'C' : ($n >= 60 ? 'D' : 'E')));
}

/** Angka 0-100 maks. 2 desimal; null jika kosong/tidak valid. */
function nilai_valid(string $s): ?float
{
    $s = str_replace(',', '.', trim($s));
    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $s)) {
        return null;
    }
    $f = (float)$s;
    return $f <= 100 ? $f : null;
}

function fmt_nilai($v): string
{
    return $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');
}

/** Data pegawai yang tertaut ke akun login saat ini (untuk role Guru). */
function pegawai_login(mysqli $db): ?array
{
    $idUser = (int)($_SESSION['id_user'] ?? 0);
    if ($idUser < 1) {
        return null;
    }
    $stmt = $db->prepare('SELECT id_pegawai, nama_lengkap FROM m_pegawai WHERE id_user = ? LIMIT 1');
    $stmt->bind_param('i', $idUser);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ?: null;
}

/** Pasangan (kelas, mapel) yang diajar seorang guru berdasarkan jadwal. */
function pasangan_ajar(mysqli $db, int $idPegawai): array
{
    $stmt = $db->prepare('SELECT DISTINCT id_kelas, id_mapel FROM t_jadwal WHERE id_guru = ? AND id_kelas IS NOT NULL AND id_mapel IS NOT NULL');
    $stmt->bind_param('i', $idPegawai);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $r;
}

/** [id_kelas => "Nama Kelas (2025/2026 Ganjil)"] */
function daftar_kelas(mysqli $db): array
{
    $out = [];
    $res = $db->query('SELECT k.id_kelas, k.nama_kelas, t.nama_tahun, t.semester FROM m_kelas k LEFT JOIN m_tahun_ajaran t ON t.id_tahun = k.id_tahun ORDER BY k.nama_kelas, k.id_kelas');
    while ($r = $res->fetch_assoc()) {
        $out[(int)$r['id_kelas']] = $r['nama_kelas'] . ($r['nama_tahun'] ? ' (' . $r['nama_tahun'] . ' ' . $r['semester'] . ')' : '');
    }
    return $out;
}

/** [id_mapel => ['nama' => ..., 'kkm' => ...]] */
function daftar_mapel(mysqli $db): array
{
    $out = [];
    $res = $db->query('SELECT id_mapel, nama_mapel, kkm FROM m_mapel ORDER BY nama_mapel');
    while ($r = $res->fetch_assoc()) {
        $out[(int)$r['id_mapel']] = ['nama' => $r['nama_mapel'], 'kkm' => (int)($r['kkm'] ?? 75)];
    }
    return $out;
}

/** [id_pegawai => nama_lengkap] */
function daftar_guru(mysqli $db): array
{
    $out = [];
    $res = $db->query('SELECT id_pegawai, nama_lengkap FROM m_pegawai ORDER BY nama_lengkap');
    while ($r = $res->fetch_assoc()) {
        $out[(int)$r['id_pegawai']] = $r['nama_lengkap'];
    }
    return $out;
}

const STATUS_HADIR = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'];
const BULAN = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

function rupiah($n): string
{
    $f = (float)$n;
    return 'Rp ' . number_format($f, $f == floor($f) ? 0 : 2, ',', '.');
}

/** Jumlah uang: angka > 0, maks. 10 digit + 2 desimal; null jika tidak valid. */
function uang_valid(string $s): ?float
{
    $s = str_replace(',', '.', trim($s));
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $s) || (float)$s <= 0) {
        return null;
    }
    return (float)$s;
}

function label_jadwal(array $j, bool $denganGuru = false): string
{
    return $j['hari'] . ' ' . substr((string)$j['jam_mulai'], 0, 5) . '-' . substr((string)$j['jam_selesai'], 0, 5)
        . ' | ' . $j['nama_kelas'] . ' | ' . $j['nama_mapel'] . ($denganGuru && $j['guru'] ? ' | ' . $j['guru'] : '');
}

/** [id_jadwal => baris jadwal]; jika $idGuru diisi, hanya jadwal milik guru itu. */
function jadwal_untuk(mysqli $db, ?int $idGuru): array
{
    $sql = "SELECT j.id_jadwal, j.id_kelas, j.hari, j.jam_mulai, j.jam_selesai, k.nama_kelas, m.nama_mapel, p.nama_lengkap AS guru
        FROM t_jadwal j
        LEFT JOIN m_kelas k ON k.id_kelas = j.id_kelas
        LEFT JOIN m_mapel m ON m.id_mapel = j.id_mapel
        LEFT JOIN m_pegawai p ON p.id_pegawai = j.id_guru
        WHERE j.id_kelas IS NOT NULL" . ($idGuru !== null ? ' AND j.id_guru = ?' : '') . "
        ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai, k.nama_kelas";
    $stmt = $db->prepare($sql);
    if ($idGuru !== null) {
        $stmt->bind_param('i', $idGuru);
    }
    $stmt->execute();
    $out = [];
    foreach ($stmt->get_result() as $r) {
        $out[(int)$r['id_jadwal']] = $r;
    }
    $stmt->close();
    return $out;
}

// ---------- Keamanan akun ----------
const ROLE_SUPER = ['SuperAdmin'];
const JENDELA_MENIT = 15;   // lama penguncian setelah terlalu banyak percobaan gagal
const MAKS_GAGAL_USER = 5;  // per (IP + username)
const MAKS_GAGAL_IP = 30;   // per IP

function ip_klien(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

/** Apakah (username, IP) ini sedang dikunci karena terlalu sering gagal? */
function login_terkunci(mysqli $db, string $username, string $ip): bool
{
    $menit = JENDELA_MENIT;
    $stmt = $db->prepare('SELECT COALESCE(SUM(username = ?), 0), COUNT(*) FROM login_attempts WHERE ip = ? AND waktu > (NOW() - INTERVAL ? MINUTE)');
    $stmt->bind_param('ssi', $username, $ip, $menit);
    $stmt->execute();
    $stmt->bind_result($gagalUser, $gagalIp);
    $stmt->fetch();
    $stmt->close();
    return (int)$gagalUser >= MAKS_GAGAL_USER || (int)$gagalIp >= MAKS_GAGAL_IP;
}

function catat_gagal_login(mysqli $db, string $username, string $ip): void
{
    $stmt = $db->prepare('INSERT INTO login_attempts (ip, username) VALUES (?, ?)');
    $stmt->bind_param('ss', $ip, $username);
    $stmt->execute();
    $stmt->close();
    $db->query('DELETE FROM login_attempts WHERE waktu < (NOW() - INTERVAL 1 DAY)');
}

function hapus_gagal_login(mysqli $db, string $username, string $ip): void
{
    $stmt = $db->prepare('DELETE FROM login_attempts WHERE ip = ? AND username = ?');
    $stmt->bind_param('ss', $ip, $username);
    $stmt->execute();
    $stmt->close();
}

/** null jika password baru memenuhi syarat, selain itu pesan kesalahan. */
function password_baru_valid(string $pw, string $username): ?string
{
    if (strlen($pw) < 8) {
        return 'Password baru minimal 8 karakter.';
    }
    if (strlen($pw) > 72) {
        return 'Password baru maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password harus mengandung huruf dan angka.';
    }
    if (strcasecmp($pw, $username) === 0) {
        return 'Password tidak boleh sama dengan username.';
    }
    if (in_array(strtolower($pw), ['password1', 'password123', '12345678', '123456789', 'qwerty123', 'admin123', 'abc12345', '11111111'], true)) {
        return 'Password terlalu mudah ditebak. Pilih yang lebih unik.';
    }
    return null;
}

/** Password sementara acak (tanpa karakter yang mudah tertukar seperti 0/O dan 1/l/I). */
function password_sementara(int $panjang = 12): string
{
    $set = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    do {
        $pw = '';
        for ($i = 0; $i < $panjang; $i++) {
            $pw .= $set[random_int(0, strlen($set) - 1)];
        }
    } while (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw));
    return $pw;
}
