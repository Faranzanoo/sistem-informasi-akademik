<?php
declare(strict_types=1);

const ALAT_TRANSPORTASI = ['Jalan Kaki', 'Motor', 'Mobil', 'Angkutan Umum', 'Jemputan'];

const FIELD_SISWA = ['nisn', 'nis', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tgl_lahir',
    'alamat_jalan', 'nama_ayah', 'nama_ibu', 'no_hp_ortu', 'alat_transportasi'];

function input_siswa(): array
{
    $d = [];
    foreach (FIELD_SISWA as $f) {
        $d[$f] = post($f);
    }
    return $d;
}

function validasi_siswa(array $d): array
{
    $err = [];
    if (!preg_match('/^\d{10}$/', $d['nisn'])) {
        $err['nisn'] = 'NISN harus 10 digit angka.';
    }
    if ($d['nis'] !== '' && !preg_match('/^[A-Za-z0-9.\-\/]{1,20}$/', $d['nis'])) {
        $err['nis'] = 'NIS maksimal 20 karakter (huruf/angka).';
    }
    if ($d['nama_lengkap'] === '' || mb_strlen($d['nama_lengkap']) > 150 || !preg_match(REGEX_NAMA, $d['nama_lengkap'])) {
        $err['nama_lengkap'] = 'Nama wajib diisi, hanya huruf (maks. 150 karakter).';
    }
    if (!in_array($d['jenis_kelamin'], ['L', 'P'], true)) {
        $err['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }
    foreach (['tempat_lahir' => 50, 'nama_ayah' => 100, 'nama_ibu' => 100] as $f => $max) {
        if ($d[$f] !== '' && (mb_strlen($d[$f]) > $max || !preg_match(REGEX_NAMA, $d[$f]))) {
            $err[$f] = "Hanya huruf, maks. $max karakter.";
        }
    }
    if ($d['tgl_lahir'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $d['tgl_lahir']);
        if (!$dt || $dt->format('Y-m-d') !== $d['tgl_lahir'] || $d['tgl_lahir'] > date('Y-m-d')) {
            $err['tgl_lahir'] = 'Tanggal lahir tidak valid.';
        }
    }
    if (mb_strlen($d['alamat_jalan']) > 500) {
        $err['alamat_jalan'] = 'Maksimal 500 karakter.';
    }
    if ($d['no_hp_ortu'] !== '' && !preg_match('/^\d{9,15}$/', $d['no_hp_ortu'])) {
        $err['no_hp_ortu'] = 'Nomor HP harus 9-15 digit angka.';
    }
    if ($d['alat_transportasi'] !== '' && !in_array($d['alat_transportasi'], ALAT_TRANSPORTASI, true)) {
        $err['alat_transportasi'] = 'Pilihan tidak valid.';
    }
    return $err;
}

/** Simpan data (INSERT bila $id null, UPDATE bila ada). Melempar mysqli_sql_exception jika gagal. */
function simpan_siswa(mysqli $db, array $d, ?int $id = null): void
{
    // Kolom opsional di database bertipe NULL (ada yang UNIQUE/ENUM), jadi string kosong disimpan sebagai NULL
    $n = static function (string $s): ?string {
        return $s === '' ? null : $s;
    };
    $v = [$d['nisn'], $n($d['nis']), $d['nama_lengkap'], $d['jenis_kelamin'], $n($d['tempat_lahir']), $n($d['tgl_lahir']),
        $n($d['alamat_jalan']), $n($d['nama_ayah']), $n($d['nama_ibu']), $n($d['no_hp_ortu']), $n($d['alat_transportasi'])];

    if ($id === null) {
        $stmt = $db->prepare('INSERT INTO m_siswa (nisn, nis, nama_lengkap, jenis_kelamin, tempat_lahir, tgl_lahir, alamat_jalan, nama_ayah, nama_ibu, no_hp_ortu, alat_transportasi) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->bind_param('sssssssssss', ...$v);
    } else {
        $stmt = $db->prepare('UPDATE m_siswa SET nisn=?, nis=?, nama_lengkap=?, jenis_kelamin=?, tempat_lahir=?, tgl_lahir=?, alamat_jalan=?, nama_ayah=?, nama_ibu=?, no_hp_ortu=?, alat_transportasi=? WHERE id_siswa=?');
        $v[] = $id;
        $stmt->bind_param('sssssssssssi', ...$v);
    }
    $stmt->execute();
    $stmt->close();
}

function pesan_error(array $err, string $k): string
{
    return isset($err[$k]) ? '<span class="field-error">' . e($err[$k]) . '</span>' : '';
}

function render_form_siswa(array $d, array $err, string $action, string $tombol): void
{
    $sel = static function (string $a, string $b): string {
        return $a === $b ? ' selected' : '';
    };
    ?>
<form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
        <div class="form-group"><label for="nisn">NISN</label>
            <input type="text" id="nisn" name="nisn" maxlength="10" required value="<?= e($d['nisn']) ?>"><?= pesan_error($err, 'nisn') ?></div>
        <div class="form-group"><label for="nis">NIS (opsional)</label>
            <input type="text" id="nis" name="nis" maxlength="20" value="<?= e($d['nis']) ?>"><?= pesan_error($err, 'nis') ?></div>
    </div>
    <div class="form-group"><label for="nama_lengkap">Nama Lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="150" required value="<?= e($d['nama_lengkap']) ?>"><?= pesan_error($err, 'nama_lengkap') ?></div>
    <div class="form-group"><label for="jenis_kelamin">Jenis Kelamin</label>
        <select id="jenis_kelamin" name="jenis_kelamin" required>
            <option value="">-- Pilih --</option>
            <option value="L"<?= $sel($d['jenis_kelamin'], 'L') ?>>Laki-Laki</option>
            <option value="P"<?= $sel($d['jenis_kelamin'], 'P') ?>>Perempuan</option>
        </select><?= pesan_error($err, 'jenis_kelamin') ?></div>
    <div class="grid-2">
        <div class="form-group"><label for="tempat_lahir">Tempat Lahir</label>
            <input type="text" id="tempat_lahir" name="tempat_lahir" maxlength="50" value="<?= e($d['tempat_lahir']) ?>"><?= pesan_error($err, 'tempat_lahir') ?></div>
        <div class="form-group"><label for="tgl_lahir">Tanggal Lahir</label>
            <input type="date" id="tgl_lahir" name="tgl_lahir" max="<?= e(date('Y-m-d')) ?>" value="<?= e($d['tgl_lahir']) ?>"><?= pesan_error($err, 'tgl_lahir') ?></div>
    </div>
    <div class="form-group"><label for="alamat_jalan">Alamat Jalan</label>
        <textarea id="alamat_jalan" name="alamat_jalan" rows="3" maxlength="500"><?= e($d['alamat_jalan']) ?></textarea><?= pesan_error($err, 'alamat_jalan') ?></div>

    <h3>Data Orang Tua &amp; Lainnya</h3>
    <div class="grid-2">
        <div class="form-group"><label for="nama_ayah">Nama Ayah</label>
            <input type="text" id="nama_ayah" name="nama_ayah" maxlength="100" value="<?= e($d['nama_ayah']) ?>"><?= pesan_error($err, 'nama_ayah') ?></div>
        <div class="form-group"><label for="nama_ibu">Nama Ibu</label>
            <input type="text" id="nama_ibu" name="nama_ibu" maxlength="100" value="<?= e($d['nama_ibu']) ?>"><?= pesan_error($err, 'nama_ibu') ?></div>
        <div class="form-group"><label for="no_hp_ortu">No HP Orang Tua</label>
            <input type="text" id="no_hp_ortu" name="no_hp_ortu" maxlength="15" inputmode="numeric" value="<?= e($d['no_hp_ortu']) ?>"><?= pesan_error($err, 'no_hp_ortu') ?></div>
        <div class="form-group"><label for="alat_transportasi">Alat Transportasi</label>
            <select id="alat_transportasi" name="alat_transportasi">
                <option value="">-- Pilih --</option>
                <?php foreach (ALAT_TRANSPORTASI as $a): ?>
                    <option value="<?= e($a) ?>"<?= $sel($d['alat_transportasi'], $a) ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select><?= pesan_error($err, 'alat_transportasi') ?></div>
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-save"><?= e($tombol) ?></button>
        <a href="mahasiswa.php" class="btn btn-back">Batal</a>
    </div>
</form>
<?php
}
