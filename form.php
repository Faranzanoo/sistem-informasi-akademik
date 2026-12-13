<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/siswa.php';
wajib_admin();

$data = ['nama_mahasiswa' => '', 'jenis_kelamin' => '', 'nomor_handphone' => '', 'alamat' => ''];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $k => $_) {
        $data[$k] = post($k);
    }
    if (!csrf_valid()) {
        $err[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if ($data['nama_mahasiswa'] === '' || mb_strlen($data['nama_mahasiswa']) > 100 || !preg_match(REGEX_NAMA, $data['nama_mahasiswa'])) {
        $err[] = 'Nama hanya boleh berisi huruf (maks. 100 karakter)!';
    }
    if (!in_array($data['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
        $err[] = 'Pilih jenis kelamin.';
    }
    if (!preg_match('/^\d{9,15}$/', $data['nomor_handphone'])) {
        $err[] = 'Nomor handphone hanya boleh berisi angka (9-15 digit)!';
    }
    if ($data['alamat'] === '' || mb_strlen($data['alamat']) > 500) {
        $err[] = 'Alamat wajib diisi (maks. 500 karakter).';
    }

    if (!$err) {
        $stmt = $koneksi->prepare('INSERT INTO biodata (nama_mahasiswa, jenis_kelamin, nomor_handphone, alamat) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $data['nama_mahasiswa'], $data['jenis_kelamin'], $data['nomor_handphone'], $data['alamat']);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Data berhasil disimpan.');
        redirect('form.php');
    }
}

render_header('Input Biodata', 'biodata');
?>
<section class="card card-form">
<div class="page-head"><div><h2>Input Biodata Mahasiswa</h2><p>Lengkapi biodata di bawah ini.</p></div></div>
<?php foreach ($err as $m): ?>
    <div class="flash flash-error"><?= e($m) ?></div>
<?php endforeach; ?>
<form name="formMahasiswa" method="post" action="form.php" novalidate>
    <?= csrf_field() ?>
    <div class="form-group"><label for="nama_mahasiswa">Nama Mahasiswa</label>
        <input type="text" id="nama_mahasiswa" name="nama_mahasiswa" placeholder="Masukkan nama" maxlength="100" required value="<?= e($data['nama_mahasiswa']) ?>"></div>
    <div class="form-group"><label for="jenis_kelamin">Jenis Kelamin</label>
        <select id="jenis_kelamin" name="jenis_kelamin" required>
            <option value="">-- Pilih --</option>
            <?php foreach (['Laki-laki', 'Perempuan'] as $jk): ?>
                <option value="<?= e($jk) ?>"<?= $data['jenis_kelamin'] === $jk ? ' selected' : '' ?>><?= e($jk) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="form-group"><label for="nomor_handphone">Nomor Handphone</label>
        <input type="text" id="nomor_handphone" name="nomor_handphone" placeholder="08xxxxxxxxxx" maxlength="15" inputmode="numeric" required value="<?= e($data['nomor_handphone']) ?>"></div>
    <div class="form-group"><label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" rows="4" maxlength="500" required><?= e($data['alamat']) ?></textarea></div>
    <div class="actions"><button type="submit" class="btn btn-save">Simpan Data</button></div>
</form>
</section>
<?php render_footer();
