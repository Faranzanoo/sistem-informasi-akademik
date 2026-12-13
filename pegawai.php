<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_admin();

$result = $koneksi->query('SELECT id_pegawai, nip, nuptk, nik, nama_lengkap, jenis_kelamin, pendidikan_terakhir, status_sertifikasi FROM m_pegawai ORDER BY nama_lengkap');

render_header('Data Guru', 'pegawai');
?>
<section class="card" data-table-scope>
    <div class="page-head">
        <div><h2>Data Guru</h2><p>Kelola data guru dan pegawai sekolah.</p></div>
        <a href="pegawai_form.php" class="btn btn-add">+ Tambah Guru</a>
    </div>
    <div class="toolbar">
        <div class="search"><?= ikon('search', 18) ?><input type="search" placeholder="Cari nama, NIP, atau NUPTK..." data-table-search aria-label="Cari guru"></div>
        <select data-table-filter="4" aria-label="Filter pendidikan">
            <option value="">Semua pendidikan</option>
            <?php foreach (PENDIDIKAN as $p): ?><option value="<?= e($p) ?>"><?= e($p) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="table-wrap">
    <table data-table data-per-page="10">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th data-sort>Nama</th>
                <th>NIK</th>
                <th class="text-center">L/P</th>
                <th data-sort>Pendidikan</th>
                <th class="text-center">Sertifikasi</th>
                <th class="text-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php $no = 1; ?>
        <?php while ($r = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center no" data-label="No"><?= $no++ ?></td>
                <td data-label="Nama"><div><strong><?= e($r['nama_lengkap']) ?></strong><br><span class="text-muted">NIP: <?= e($r['nip'] ?? '-') ?> &middot; NUPTK: <?= e($r['nuptk'] ?? '-') ?></span></div></td>
                <td data-label="NIK"><?= e(masker_nik($r['nik'])) ?></td>
                <td class="text-center" data-label="L/P"><span class="badge badge-<?= e($r['jenis_kelamin'] ?? '') ?>"><?= e($r['jenis_kelamin'] ?? '-') ?></span></td>
                <td data-label="Pendidikan"><?= e($r['pendidikan_terakhir'] ?? '-') ?></td>
                <td class="text-center" data-label="Sertifikasi"><?= (int)$r['status_sertifikasi'] === 1 ? '<span class="badge badge-ok">Ya</span>' : '<span class="badge badge-muted">Belum</span>' ?></td>
                <td class="text-center" data-label="Aksi">
                    <div class="row-actions">
                        <a href="pegawai_form.php?id=<?= (int)$r['id_pegawai'] ?>" class="btn btn-edit btn-sm">Edit</a>
                        <form method="post" action="hapus.php" class="inline" data-confirm="Hapus data guru <?= e($r['nama_lengkap']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="jenis" value="pegawai">
                            <input type="hidden" name="id" value="<?= (int)$r['id_pegawai'] ?>">
                            <button type="submit" class="btn btn-delete btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($no === 1): ?>
            <tr><td colspan="7" class="text-center empty">Belum ada data guru.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <div class="table-meta"><span data-table-meta></span><div class="pager" data-table-pager></div></div>
</section>
<?php render_footer();
