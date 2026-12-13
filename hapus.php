<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_login();

// Daftar entitas yang boleh dihapus (nama tabel/kolom hanya dari daftar ini, bukan dari input)
$entitas = [
    'siswa'   => ['tabel' => 'm_siswa',   'pk' => 'id_siswa',   'soft' => true,  'kembali' => 'mahasiswa.php', 'label' => 'Data mahasiswa', 'roles' => ROLE_ADMIN],
    'pegawai' => ['tabel' => 'm_pegawai', 'pk' => 'id_pegawai', 'soft' => false, 'kembali' => 'pegawai.php',   'label' => 'Data guru',      'roles' => ROLE_ADMIN],
    'jadwal'  => ['tabel' => 't_jadwal',  'pk' => 'id_jadwal',  'soft' => false, 'kembali' => 'jadwal.php',    'label' => 'Jadwal',          'roles' => ROLE_ADMIN],
    'spp'     => ['tabel' => 't_pembayaran_spp', 'pk' => 'id_bayar', 'soft' => false, 'kembali' => 'spp.php',   'label' => 'Data pembayaran', 'roles' => ROLE_SPP],
];
$jenis = post('jenis');
if (!isset($entitas[$jenis])) {
    set_flash('error', 'Permintaan hapus tidak valid.');
    redirect('dashboard.php');
}
$e = $entitas[$jenis];
wajib_role($e['roles']);   // izin dicek per jenis data

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    set_flash('error', 'Permintaan hapus tidak valid.');
    redirect($e['kembali']);
}
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('error', 'ID data tidak valid.');
    redirect($e['kembali']);
}

try {
    $sql = $e['soft']
        ? "UPDATE {$e['tabel']} SET deleted_at = NOW() WHERE {$e['pk']} = ? AND deleted_at IS NULL"
        : "DELETE FROM {$e['tabel']} WHERE {$e['pk']} = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $ada = $stmt->affected_rows > 0;
    $stmt->close();
    set_flash($ada ? 'success' : 'error', $ada ? $e['label'] . ' berhasil dihapus.' : 'Data tidak ditemukan.');
} catch (mysqli_sql_exception $ex) {
    if ($ex->getCode() !== 1451) {   // 1451 = masih dipakai tabel lain (foreign key)
        throw $ex;
    }
    set_flash('error', $e['label'] . ' tidak bisa dihapus karena masih dipakai data lain (misalnya kelas, jadwal, atau absensi). Hapus/ubah data terkait lebih dulu.');
}
redirect($e['kembali']);
