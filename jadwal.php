<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_admin();

$result = $koneksi->query("SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai, k.nama_kelas, m.nama_mapel, p.nama_lengkap AS guru
    FROM t_jadwal j
    LEFT JOIN m_kelas k ON k.id_kelas = j.id_kelas
    LEFT JOIN m_mapel m ON m.id_mapel = j.id_mapel
    LEFT JOIN m_pegawai p ON p.id_pegawai = j.id_guru
    ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai, k.nama_kelas");
$namaKelas = array_unique(array_map(static function ($n) { return preg_replace('/ \(.*\)$/', '', $n); }, daftar_kelas($koneksi)));

render_header('Jadwal Pelajaran', 'jadwal');
?>
<section class="card" data-table-scope>
    <div class="page-head">
        <div><h2>Jadwal Pelajaran</h2><p>Atur jadwal kelas, mata pelajaran, dan guru pengajar.</p></div>
        <a href="jadwal_form.php" class="btn btn-add">+ Tambah Jadwal</a>
    </div>
    <div class="toolbar">
        <div class="search"><?= ikon('search', 18) ?><input type="search" placeholder="Cari kelas, mapel, atau guru..." data-table-search aria-label="Cari jadwal"></div>
        <select data-table-filter="0" aria-label="Filter hari">
            <option value="">Semua hari</option>
            <?php foreach (HARI as $h): ?><option value="<?= e($h) ?>"><?= e($h) ?></option><?php endforeach; ?>
        </select>
        <select data-table-filter="2" aria-label="Filter kelas">
            <option value="">Semua kelas</option>
            <?php foreach ($namaKelas as $n): ?><option value="<?= e($n) ?>"><?= e($n) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="table-wrap">
    <table data-table data-per-page="10">
        <thead>
            <tr><th>Hari</th><th>Jam</th><th data-sort>Kelas</th><th data-sort>Mata Pelajaran</th><th data-sort>Guru</th><th class="text-center">Aksi</th></tr>
        </thead>
        <tbody>
        <?php $ada = false; ?>
        <?php while ($r = $result->fetch_assoc()): $ada = true; ?>
            <tr>
                <td data-label="Hari"><?= e($r['hari']) ?></td>
                <td data-label="Jam"><?= e(substr((string)$r['jam_mulai'], 0, 5)) ?> - <?= e(substr((string)$r['jam_selesai'], 0, 5)) ?></td>
                <td data-label="Kelas"><?= e($r['nama_kelas']) ?></td>
                <td data-label="Mapel"><?= e($r['nama_mapel']) ?></td>
                <td data-label="Guru"><?= e($r['guru']) ?></td>
                <td class="text-center" data-label="Aksi">
                    <div class="row-actions">
                        <a href="jadwal_form.php?id=<?= (int)$r['id_jadwal'] ?>" class="btn btn-edit btn-sm">Edit</a>
                        <form method="post" action="hapus.php" class="inline" data-confirm="Hapus jadwal <?= e($r['nama_mapel']) ?> - <?= e($r['nama_kelas']) ?> (<?= e($r['hari']) ?>)?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="jenis" value="jadwal">
                            <input type="hidden" name="id" value="<?= (int)$r['id_jadwal'] ?>">
                            <button type="submit" class="btn btn-delete btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if (!$ada): ?>
            <tr><td colspan="6" class="text-center empty">Belum ada jadwal.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <div class="table-meta"><span data-table-meta></span><div class="pager" data-table-pager></div></div>
</section>
<?php render_footer();
