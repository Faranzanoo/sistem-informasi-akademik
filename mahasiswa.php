<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_admin();

$result = $koneksi->query('SELECT id_siswa, nis, nisn, nama_lengkap, jenis_kelamin FROM m_siswa WHERE deleted_at IS NULL ORDER BY nama_lengkap');

render_header('Data Mahasiswa', 'mahasiswa');
?>
<section class="card" data-table-scope>
    <div class="page-head">
        <div><h2>Data Mahasiswa</h2><p>Daftar mahasiswa yang terdaftar di sistem.</p></div>
        <a href="tambah_siswa.php" class="btn btn-add">+ Tambah Data</a>
    </div>
    <div class="toolbar">
        <div class="search"><?= ikon('search', 18) ?><input type="search" placeholder="Cari nama, NIS, atau NISN..." data-table-search aria-label="Cari mahasiswa"></div>
        <select data-table-filter="3" aria-label="Filter jenis kelamin">
            <option value="">Semua L/P</option><option value="L">Laki-laki (L)</option><option value="P">Perempuan (P)</option>
        </select>
    </div>
    <div class="table-wrap">
    <table data-table data-per-page="10">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th data-sort>NIS / NISN</th>
                <th data-sort>Nama Lengkap</th>
                <th class="text-center">L/P</th>
                <th class="text-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php $no = 1; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center no" data-label="No"><?= $no++ ?></td>
                <td data-label="NIS / NISN"><div><strong><?= e($row['nis'] ?? '-') ?></strong><br><span class="text-muted"><?= e($row['nisn']) ?></span></div></td>
                <td data-label="Nama"><?= e($row['nama_lengkap']) ?></td>
                <td class="text-center" data-label="L/P"><span class="badge badge-<?= e($row['jenis_kelamin'] ?? '') ?>"><?= e($row['jenis_kelamin'] ?? '-') ?></span></td>
                <td class="text-center" data-label="Aksi">
                    <div class="row-actions">
                        <a href="edit_siswa.php?id=<?= (int)$row['id_siswa'] ?>" class="btn btn-edit btn-sm">Edit</a>
                        <form method="post" action="hapus.php" class="inline" data-confirm="Hapus data <?= e($row['nama_lengkap']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="jenis" value="siswa">
                            <input type="hidden" name="id" value="<?= (int)$row['id_siswa'] ?>">
                            <button type="submit" class="btn btn-delete btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($no === 1): ?>
            <tr><td colspan="5" class="text-center empty">Belum ada data mahasiswa.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <div class="table-meta"><span data-table-meta></span><div class="pager" data-table-pager></div></div>
</section>
<?php render_footer();
