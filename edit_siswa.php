<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/siswa.php';
wajib_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('error', 'ID data tidak valid.');
    redirect('mahasiswa.php');
}

$stmt = $koneksi->prepare('SELECT ' . implode(', ', FIELD_SISWA) . ' FROM m_siswa WHERE id_siswa = ? AND deleted_at IS NULL');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    set_flash('error', 'Data tidak ditemukan.');
    redirect('mahasiswa.php');
}

$data = array_map(static function ($v) { return (string)$v; }, $row);
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = input_siswa();
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('edit_siswa.php?id=' . $id);
    }
    $err = validasi_siswa($data);
    if (!$err) {
        try {
            simpan_siswa($koneksi, $data, $id);
            set_flash('success', 'Data siswa berhasil diperbarui.');
            redirect('mahasiswa.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {
                throw $ex;
            }
            $err['nis'] = 'NIS/NISN sudah dipakai data lain (termasuk data yang sudah dihapus).';
        }
    }
}

render_header('Edit Data Mahasiswa', 'mahasiswa');
?>
<section class="card card-form">
    <div class="page-head"><div><h2>Edit Data Mahasiswa</h2><p>Perbarui data lalu simpan perubahan.</p></div></div>
    <?php render_form_siswa($data, $err, 'edit_siswa.php?id=' . $id, 'Simpan Perubahan'); ?>
</section>
<?php render_footer();
