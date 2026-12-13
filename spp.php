<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_role(ROLE_SPP);

$result = $koneksi->query('SELECT b.id_bayar, s.nama_lengkap, s.nisn, b.bulan_spp, b.tahun_spp, b.jumlah_bayar, b.metode, b.tgl_bayar
    FROM t_pembayaran_spp b LEFT JOIN m_siswa s ON s.id_siswa = b.id_siswa ORDER BY b.tgl_bayar DESC, b.id_bayar DESC');

$bulanIni = (int)date('n');
$tahunIni = (int)date('Y');
$stmt = $koneksi->prepare('SELECT COUNT(*), COALESCE(SUM(jumlah_bayar), 0), COALESCE(SUM(CASE WHEN bulan_spp = ? AND tahun_spp = ? THEN jumlah_bayar END), 0) FROM t_pembayaran_spp');
$stmt->bind_param('ii', $bulanIni, $tahunIni);
$stmt->execute();
$ringkas = $stmt->get_result()->fetch_row();
$stmt->close();
$tahunAda = [];
foreach ($koneksi->query('SELECT DISTINCT tahun_spp FROM t_pembayaran_spp WHERE tahun_spp IS NOT NULL ORDER BY tahun_spp DESC') as $r) {
    $tahunAda[] = (int)$r['tahun_spp'];
}

render_header('Pembayaran SPP', 'spp');
?>
<section class="card" data-table-scope>
    <div class="page-head">
        <div><h2>Pembayaran SPP</h2><p>Catat pembayaran SPP siswa per bulan.</p></div>
        <a href="spp_form.php" class="btn btn-add">+ Catat Pembayaran</a>
    </div>
    <div class="chips">
        <span class="chip">Transaksi: <?= (int)$ringkas[0] ?></span>
        <span class="chip">Total masuk: <?= e(rupiah($ringkas[1])) ?></span>
        <span class="chip">Periode <?= e(BULAN[$bulanIni] . ' ' . $tahunIni) ?>: <?= e(rupiah($ringkas[2])) ?></span>
    </div>
    <div class="toolbar">
        <div class="search"><?= ikon('search', 18) ?><input type="search" placeholder="Cari nama atau NISN siswa..." data-table-search aria-label="Cari pembayaran"></div>
        <select data-table-filter="2" aria-label="Filter bulan">
            <option value="">Semua bulan</option>
            <?php foreach (BULAN as $nama): ?><option value="<?= e($nama) ?>"><?= e($nama) ?></option><?php endforeach; ?>
        </select>
        <select data-table-filter="3" aria-label="Filter tahun">
            <option value="">Semua tahun</option>
            <?php foreach ($tahunAda as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?>
        </select>
        <select data-table-filter="5" aria-label="Filter metode">
            <option value="">Semua metode</option><option value="Cash">Cash</option><option value="Transfer">Transfer</option>
        </select>
    </div>
    <div class="table-wrap">
    <table data-table data-per-page="10">
        <thead>
            <tr><th class="text-center">No</th><th data-sort>Siswa</th><th>Bulan</th><th>Tahun</th><th>Jumlah</th><th>Metode</th><th>Tgl Bayar</th><th class="text-center">Aksi</th></tr>
        </thead>
        <tbody>
        <?php $no = 1; ?>
        <?php while ($r = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center no" data-label="No"><?= $no++ ?></td>
                <td data-label="Siswa"><div><strong><?= e($r['nama_lengkap'] ?? '(siswa dihapus)') ?></strong><br><span class="text-muted"><?= e($r['nisn'] ?? '-') ?></span></div></td>
                <td data-label="Bulan"><?= e(BULAN[(int)$r['bulan_spp']] ?? '-') ?></td>
                <td data-label="Tahun"><?= e($r['tahun_spp'] ?? '-') ?></td>
                <td data-label="Jumlah"><strong><?= e(rupiah($r['jumlah_bayar'])) ?></strong></td>
                <td data-label="Metode"><?= e($r['metode'] ?? '-') ?></td>
                <td data-label="Tgl Bayar"><?= e(date('d-m-Y H:i', strtotime((string)$r['tgl_bayar']))) ?></td>
                <td class="text-center" data-label="Aksi">
                    <div class="row-actions">
                        <a href="spp_form.php?id=<?= (int)$r['id_bayar'] ?>" class="btn btn-edit btn-sm">Edit</a>
                        <form method="post" action="hapus.php" class="inline" data-confirm="Hapus pembayaran <?= e($r['nama_lengkap'] ?? '') ?> (<?= e((BULAN[(int)$r['bulan_spp']] ?? '-') . ' ' . $r['tahun_spp']) ?>)?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="jenis" value="spp">
                            <input type="hidden" name="id" value="<?= (int)$r['id_bayar'] ?>">
                            <button type="submit" class="btn btn-delete btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($no === 1): ?>
            <tr><td colspan="8" class="text-center empty">Belum ada data pembayaran.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <div class="table-meta"><span data-table-meta></span><div class="pager" data-table-pager></div></div>
</section>
<?php render_footer();
