<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
$kolom = ['nik', 'nip', 'nuptk', 'nama_lengkap', 'jenis_kelamin', 'tgl_lahir', 'no_hp', 'npwp', 'pendidikan_terakhir', 'tmt_pangkat', 'id_user'];
$data = array_fill_keys($kolom, '');
$data['status_sertifikasi'] = '0';

if ($id) {
    $stmt = $koneksi->prepare('SELECT ' . implode(', ', $kolom) . ', status_sertifikasi FROM m_pegawai WHERE id_pegawai = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        set_flash('error', 'Data guru tidak ditemukan.');
        redirect('pegawai.php');
    }
    $data = array_map(static function ($v) { return (string)$v; }, $row);
}

// Akun role Guru yang belum dipakai guru lain (untuk menautkan akun login)
$stmt = $koneksi->prepare("SELECT u.id_user, u.username FROM m_users u WHERE u.role = 'Guru' AND NOT EXISTS (SELECT 1 FROM m_pegawai p WHERE p.id_user = u.id_user AND p.id_pegawai <> ?) ORDER BY u.username");
$cur = $id ?? 0;
$stmt->bind_param('i', $cur);
$stmt->execute();
$akun = [];
foreach ($stmt->get_result() as $a) {
    $akun[(int)$a['id_user']] = $a['username'];
}
$stmt->close();

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($kolom as $k) {
        $data[$k] = post($k);
    }
    $data['status_sertifikasi'] = isset($_POST['status_sertifikasi']) ? '1' : '0';
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('pegawai_form.php' . ($id ? '?id=' . $id : ''));
    }
    $d = $data;
    if (!preg_match('/^\d{16}$/', $d['nik'])) { $err['nik'] = 'NIK harus 16 digit angka.'; }
    if ($d['nip'] !== '' && !preg_match('/^\d{1,20}$/', $d['nip'])) { $err['nip'] = 'NIP maksimal 20 digit angka.'; }
    if ($d['nuptk'] !== '' && !preg_match('/^\d{16}$/', $d['nuptk'])) { $err['nuptk'] = 'NUPTK harus 16 digit angka.'; }
    if ($d['nama_lengkap'] === '' || mb_strlen($d['nama_lengkap']) > 150 || !preg_match(REGEX_NAMA, $d['nama_lengkap'])) { $err['nama_lengkap'] = 'Nama wajib diisi, hanya huruf (maks. 150 karakter).'; }
    if (!in_array($d['jenis_kelamin'], ['L', 'P'], true)) { $err['jenis_kelamin'] = 'Pilih jenis kelamin.'; }
    if ($d['tgl_lahir'] !== '' && !tanggal_valid($d['tgl_lahir'])) { $err['tgl_lahir'] = 'Tanggal lahir tidak valid.'; }
    if ($d['tmt_pangkat'] !== '' && !tanggal_valid($d['tmt_pangkat'], true)) { $err['tmt_pangkat'] = 'Tanggal tidak valid.'; }
    if ($d['no_hp'] !== '' && !preg_match('/^\d{9,15}$/', $d['no_hp'])) { $err['no_hp'] = 'Nomor HP harus 9-15 digit angka.'; }
    if ($d['npwp'] !== '' && !preg_match('/^[0-9.\-]{1,20}$/', $d['npwp'])) { $err['npwp'] = 'NPWP hanya angka, titik, dan strip (maks. 20 karakter).'; }
    if ($d['pendidikan_terakhir'] !== '' && !in_array($d['pendidikan_terakhir'], PENDIDIKAN, true)) { $err['pendidikan_terakhir'] = 'Pilihan tidak valid.'; }
    if ($d['id_user'] !== '' && !isset($akun[(int)$d['id_user']])) { $err['id_user'] = 'Akun tidak valid atau sudah dipakai guru lain.'; }

    if (!$err) {
        $v = [atau_null($d['id_user']) === null ? null : (int)$d['id_user'], atau_null($d['nip']), atau_null($d['nuptk']), $d['nik'], $d['nama_lengkap'], $d['jenis_kelamin'],
            atau_null($d['tgl_lahir']), atau_null($d['no_hp']), atau_null($d['npwp']), atau_null($d['pendidikan_terakhir']), atau_null($d['tmt_pangkat']), (int)$d['status_sertifikasi']];
        try {
            if ($id) {
                $stmt = $koneksi->prepare('UPDATE m_pegawai SET id_user=?, nip=?, nuptk=?, nik=?, nama_lengkap=?, jenis_kelamin=?, tgl_lahir=?, no_hp=?, npwp=?, pendidikan_terakhir=?, tmt_pangkat=?, status_sertifikasi=? WHERE id_pegawai=?');
                $v[] = $id;
                $stmt->bind_param('i' . str_repeat('s', 10) . 'ii', ...$v);
            } else {
                $stmt = $koneksi->prepare('INSERT INTO m_pegawai (id_user, nip, nuptk, nik, nama_lengkap, jenis_kelamin, tgl_lahir, no_hp, npwp, pendidikan_terakhir, tmt_pangkat, status_sertifikasi) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->bind_param('i' . str_repeat('s', 10) . 'i', ...$v);
            }
            $stmt->execute();
            $stmt->close();
            set_flash('success', $id ? 'Data guru berhasil diperbarui.' : 'Data guru berhasil ditambahkan.');
            redirect('pegawai.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {
                throw $ex;
            }
            $err['nik'] = 'NIK, NIP, atau NUPTK sudah terdaftar pada data guru lain.';
        }
    }
}

$msg = static function (string $k) use (&$err): string {
    return isset($err[$k]) ? '<span class="field-error">' . e($err[$k]) . '</span>' : '';
};
render_header($id ? 'Edit Guru' : 'Tambah Guru', 'pegawai');
?>
<section class="card card-form">
    <div class="page-head"><div><h2><?= $id ? 'Edit Data Guru' : 'Tambah Data Guru' ?></h2><p>Lengkapi data guru di bawah ini.</p></div></div>
    <form method="post" action="pegawai_form.php<?= $id ? '?id=' . (int)$id : '' ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="nama_lengkap">Nama Lengkap</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="150" required value="<?= e($data['nama_lengkap']) ?>"><?= $msg('nama_lengkap') ?></div>
        <div class="grid-2">
            <div class="form-group"><label for="nik">NIK</label>
                <input type="text" id="nik" name="nik" maxlength="16" inputmode="numeric" required value="<?= e($data['nik']) ?>"><?= $msg('nik') ?></div>
            <div class="form-group"><label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="">-- Pilih --</option>
                    <option value="L"<?= $data['jenis_kelamin'] === 'L' ? ' selected' : '' ?>>Laki-Laki</option>
                    <option value="P"<?= $data['jenis_kelamin'] === 'P' ? ' selected' : '' ?>>Perempuan</option>
                </select><?= $msg('jenis_kelamin') ?></div>
            <div class="form-group"><label for="nip">NIP (opsional)</label>
                <input type="text" id="nip" name="nip" maxlength="20" inputmode="numeric" value="<?= e($data['nip']) ?>"><?= $msg('nip') ?></div>
            <div class="form-group"><label for="nuptk">NUPTK (opsional)</label>
                <input type="text" id="nuptk" name="nuptk" maxlength="16" inputmode="numeric" value="<?= e($data['nuptk']) ?>"><?= $msg('nuptk') ?></div>
            <div class="form-group"><label for="tgl_lahir">Tanggal Lahir</label>
                <input type="date" id="tgl_lahir" name="tgl_lahir" max="<?= e(date('Y-m-d')) ?>" value="<?= e($data['tgl_lahir']) ?>"><?= $msg('tgl_lahir') ?></div>
            <div class="form-group"><label for="no_hp">No HP</label>
                <input type="text" id="no_hp" name="no_hp" maxlength="15" inputmode="numeric" value="<?= e($data['no_hp']) ?>"><?= $msg('no_hp') ?></div>
            <div class="form-group"><label for="npwp">NPWP</label>
                <input type="text" id="npwp" name="npwp" maxlength="20" value="<?= e($data['npwp']) ?>"><?= $msg('npwp') ?></div>
            <div class="form-group"><label for="pendidikan_terakhir">Pendidikan Terakhir</label>
                <select id="pendidikan_terakhir" name="pendidikan_terakhir">
                    <option value="">-- Pilih --</option>
                    <?php foreach (PENDIDIKAN as $p): ?><option value="<?= e($p) ?>"<?= $data['pendidikan_terakhir'] === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
                </select><?= $msg('pendidikan_terakhir') ?></div>
            <div class="form-group"><label for="tmt_pangkat">TMT Pangkat</label>
                <input type="date" id="tmt_pangkat" name="tmt_pangkat" value="<?= e($data['tmt_pangkat']) ?>"><?= $msg('tmt_pangkat') ?></div>
            <div class="form-group"><label for="id_user">Akun Login (role Guru)</label>
                <select id="id_user" name="id_user">
                    <option value="">-- Tidak ditautkan --</option>
                    <?php foreach ($akun as $idU => $uname): ?><option value="<?= (int)$idU ?>"<?= (string)$data['id_user'] === (string)$idU ? ' selected' : '' ?>><?= e($uname) ?></option><?php endforeach; ?>
                </select>
                <span class="hint">Diperlukan agar guru bisa login dan mengisi nilai.</span><?= $msg('id_user') ?></div>
        </div>
        <div class="form-group"><label class="check"><input type="checkbox" name="status_sertifikasi" value="1"<?= $data['status_sertifikasi'] === '1' ? ' checked' : '' ?>> Sudah tersertifikasi</label></div>
        <div class="actions">
            <button type="submit" class="btn btn-save"><?= $id ? 'Simpan Perubahan' : 'Simpan Data' ?></button>
            <a href="pegawai.php" class="btn btn-back">Batal</a>
        </div>
    </form>
</section>
<?php render_footer();
