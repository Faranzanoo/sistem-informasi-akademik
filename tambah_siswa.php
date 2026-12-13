<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/siswa.php';
wajib_admin();

$data = array_fill_keys(FIELD_SISWA, '');
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = input_siswa();
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('tambah_siswa.php');
    }
    $err = validasi_siswa($data);
    if (!$err) {
        try {
            simpan_siswa($koneksi, $data);
            set_flash('success', 'Data siswa berhasil ditambahkan.');
            redirect('mahasiswa.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {
                throw $ex;
            }
            $err['nis'] = 'NIS/NISN sudah terdaftar (termasuk data yang sudah dihapus).';
        }
    }
}

render_header('Tambah Data Mahasiswa', 'mahasiswa');
?>
<section class="card card-form">
    <div class="page-head"><div><h2>Tambah Data Mahasiswa</h2><p>Isi data berikut dengan lengkap.</p></div></div>
    <?php render_form_siswa($data, $err, 'tambah_siswa.php', 'Simpan Data'); ?>
</section>
<?php render_footer();
