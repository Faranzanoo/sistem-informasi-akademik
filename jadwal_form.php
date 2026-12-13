<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
$kelas = daftar_kelas($koneksi);
$mapel = daftar_mapel($koneksi);
$guru = daftar_guru($koneksi);
$data = ['id_kelas' => '', 'id_mapel' => '', 'id_guru' => '', 'hari' => '', 'jam_mulai' => '', 'jam_selesai' => ''];

if ($id) {
    $stmt = $koneksi->prepare('SELECT id_kelas, id_mapel, id_guru, hari, jam_mulai, jam_selesai FROM t_jadwal WHERE id_jadwal = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        set_flash('error', 'Jadwal tidak ditemukan.');
        redirect('jadwal.php');
    }
    $data = array_map(static function ($v) { return (string)$v; }, $row);
    $data['jam_mulai'] = substr($data['jam_mulai'], 0, 5);
    $data['jam_selesai'] = substr($data['jam_selesai'], 0, 5);
}

/** Apakah ada jadwal lain (kolom $kol = $nilai) yang jamnya bertumpuk pada hari yang sama? */
function jadwal_bentrok(mysqli $db, string $kol, int $nilai, string $hari, string $mulai, string $selesai, int $abaikan): bool
{
    if (!in_array($kol, ['id_guru', 'id_kelas'], true)) {
        throw new InvalidArgumentException('Kolom tidak valid');
    }
    $stmt = $db->prepare("SELECT COUNT(*) FROM t_jadwal WHERE $kol = ? AND hari = ? AND jam_mulai < ? AND jam_selesai > ? AND id_jadwal <> ?");
    $stmt->bind_param('isssi', $nilai, $hari, $selesai, $mulai, $abaikan);
    $stmt->execute();
    $n = (int)$stmt->get_result()->fetch_row()[0];
    $stmt->close();
    return $n > 0;
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $k => $_) {
        $data[$k] = post($k);
    }
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('jadwal_form.php' . ($id ? '?id=' . $id : ''));
    }
    $d = $data;
    $iK = (int)$d['id_kelas']; $iM = (int)$d['id_mapel']; $iG = (int)$d['id_guru'];
    if (!isset($kelas[$iK])) { $err['id_kelas'] = 'Pilih kelas.'; }
    if (!isset($mapel[$iM])) { $err['id_mapel'] = 'Pilih mata pelajaran.'; }
    if (!isset($guru[$iG])) { $err['id_guru'] = 'Pilih guru.'; }
    if (!in_array($d['hari'], HARI, true)) { $err['hari'] = 'Pilih hari.'; }
    $jam = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if (!preg_match($jam, $d['jam_mulai'])) { $err['jam_mulai'] = 'Jam mulai tidak valid.'; }
    if (!preg_match($jam, $d['jam_selesai'])) { $err['jam_selesai'] = 'Jam selesai tidak valid.'; }
    if (!isset($err['jam_mulai']) && !isset($err['jam_selesai']) && $d['jam_selesai'] <= $d['jam_mulai']) {
        $err['jam_selesai'] = 'Jam selesai harus setelah jam mulai.';
    }
    if (!$err) {
        $m = $d['jam_mulai'] . ':00'; $s = $d['jam_selesai'] . ':00'; $abaikan = $id ?? 0;
        if (jadwal_bentrok($koneksi, 'id_guru', $iG, $d['hari'], $m, $s, $abaikan)) { $err['id_guru'] = 'Guru ini sudah mengajar di jam tersebut (bentrok).'; }
        if (jadwal_bentrok($koneksi, 'id_kelas', $iK, $d['hari'], $m, $s, $abaikan)) { $err['id_kelas'] = 'Kelas ini sudah punya jadwal di jam tersebut (bentrok).'; }
    }
    if (!$err) {
        if ($id) {
            $stmt = $koneksi->prepare('UPDATE t_jadwal SET id_kelas=?, id_mapel=?, id_guru=?, hari=?, jam_mulai=?, jam_selesai=? WHERE id_jadwal=?');
            $stmt->bind_param('iiisssi', $iK, $iM, $iG, $d['hari'], $m, $s, $id);
        } else {
            $stmt = $koneksi->prepare('INSERT INTO t_jadwal (id_kelas, id_mapel, id_guru, hari, jam_mulai, jam_selesai) VALUES (?,?,?,?,?,?)');
            $stmt->bind_param('iiisss', $iK, $iM, $iG, $d['hari'], $m, $s);
        }
        $stmt->execute();
        $stmt->close();
        set_flash('success', $id ? 'Jadwal berhasil diperbarui.' : 'Jadwal berhasil ditambahkan.');
        redirect('jadwal.php');
    }
}

$msg = static function (string $k) use (&$err): string {
    return isset($err[$k]) ? '<span class="field-error">' . e($err[$k]) . '</span>' : '';
};
$pilih = static function (array $opsi, string $sel, callable $label): string {
    $h = '<option value="">-- Pilih --</option>';
    foreach ($opsi as $k => $v) {
        $h .= '<option value="' . (int)$k . '"' . ((string)$k === $sel ? ' selected' : '') . '>' . e($label($v)) . '</option>';
    }
    return $h;
};
render_header($id ? 'Edit Jadwal' : 'Tambah Jadwal', 'jadwal');
?>
<section class="card card-form">
    <div class="page-head"><div><h2><?= $id ? 'Edit Jadwal' : 'Tambah Jadwal' ?></h2><p>Sistem akan menolak jadwal yang bentrok.</p></div></div>
    <?php if (!$kelas || !$mapel || !$guru): ?>
        <div class="flash flash-error">Data kelas, mata pelajaran, atau guru masih kosong. Lengkapi dulu data tersebut sebelum membuat jadwal.</div>
    <?php endif; ?>
    <form method="post" action="jadwal_form.php<?= $id ? '?id=' . (int)$id : '' ?>" novalidate>
        <?= csrf_field() ?>
        <div class="grid-2">
            <div class="form-group"><label for="id_kelas">Kelas</label>
                <select id="id_kelas" name="id_kelas" required><?= $pilih($kelas, $data['id_kelas'], static function ($v) { return $v; }) ?></select><?= $msg('id_kelas') ?></div>
            <div class="form-group"><label for="id_mapel">Mata Pelajaran</label>
                <select id="id_mapel" name="id_mapel" required><?= $pilih($mapel, $data['id_mapel'], static function ($v) { return $v['nama']; }) ?></select><?= $msg('id_mapel') ?></div>
            <div class="form-group"><label for="id_guru">Guru Pengajar</label>
                <select id="id_guru" name="id_guru" required><?= $pilih($guru, $data['id_guru'], static function ($v) { return $v; }) ?></select><?= $msg('id_guru') ?></div>
            <div class="form-group"><label for="hari">Hari</label>
                <select id="hari" name="hari" required>
                    <option value="">-- Pilih --</option>
                    <?php foreach (HARI as $h): ?><option value="<?= e($h) ?>"<?= $data['hari'] === $h ? ' selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                </select><?= $msg('hari') ?></div>
            <div class="form-group"><label for="jam_mulai">Jam Mulai</label>
                <input type="time" id="jam_mulai" name="jam_mulai" required value="<?= e($data['jam_mulai']) ?>"><?= $msg('jam_mulai') ?></div>
            <div class="form-group"><label for="jam_selesai">Jam Selesai</label>
                <input type="time" id="jam_selesai" name="jam_selesai" required value="<?= e($data['jam_selesai']) ?>"><?= $msg('jam_selesai') ?></div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-save"><?= $id ? 'Simpan Perubahan' : 'Simpan Jadwal' ?></button>
            <a href="jadwal.php" class="btn btn-back">Batal</a>
        </div>
    </form>
</section>
<?php render_footer();
