<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_role(ROLE_GURU_ADMIN);

$guru = role() === 'Guru';
$pegawai = $guru ? pegawai_login($koneksi) : null;
$jadwal = $guru ? ($pegawai ? jadwal_untuk($koneksi, (int)$pegawai['id_pegawai']) : []) : jadwal_untuk($koneksi, null);

$idJadwal = (int)(filter_input(INPUT_GET, 'jadwal', FILTER_VALIDATE_INT) ?: 0);
$bulan = filter_input(INPUT_GET, 'bulan');
$bulan = is_string($bulan) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) ? $bulan : '';
$dipilih = $idJadwal > 0 && isset($jadwal[$idJadwal]);
$ditolak = ($idJadwal > 0 && !$dipilih) ? 'Jadwal tidak ditemukan atau bukan milik Anda.' : '';

$baris = [];
if ($dipilih) {
    $dari = $bulan !== '' ? $bulan . '-01' : '1000-01-01';
    $sampai = $bulan !== '' ? date('Y-m-t', strtotime($bulan . '-01')) : '9999-12-31';
    $idKelas = (int)$jadwal[$idJadwal]['id_kelas'];
    $stmt = $koneksi->prepare("SELECT s.id_siswa, s.nisn, s.nama_lengkap,
        COALESCE(SUM(a.status_hadir = 'Hadir'), 0) AS hadir, COALESCE(SUM(a.status_hadir = 'Terlambat'), 0) AS terlambat,
        COALESCE(SUM(a.status_hadir = 'Izin'), 0) AS izin, COALESCE(SUM(a.status_hadir = 'Sakit'), 0) AS sakit,
        COALESCE(SUM(a.status_hadir = 'Alpa'), 0) AS alpa, COUNT(a.id_absensi) AS total
        FROM (SELECT DISTINCT id_siswa FROM t_registrasi_kelas WHERE id_kelas = ?) r
        JOIN m_siswa s ON s.id_siswa = r.id_siswa AND s.deleted_at IS NULL
        LEFT JOIN t_absensi a ON a.id_siswa = s.id_siswa AND a.id_jadwal = ? AND a.tanggal BETWEEN ? AND ?
        GROUP BY s.id_siswa, s.nisn, s.nama_lengkap ORDER BY s.nama_lengkap");
    $stmt->bind_param('iiss', $idKelas, $idJadwal, $dari, $sampai);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

render_header('Rekap Kehadiran', 'absensi');
?>
<section class="card">
    <div class="page-head"><div><h2>Rekap Kehadiran</h2><p>Ringkasan kehadiran setiap siswa pada satu jadwal.</p></div></div>
    <nav class="tabs"><a href="absensi.php">Input Absensi</a><a href="absensi_rekap.php" class="on">Rekap Kehadiran</a></nav>

    <?php if ($guru && !$pegawai): ?>
        <div class="flash flash-error">Akun Anda belum ditautkan ke data guru. Hubungi admin agar akun ini dikaitkan di menu Data Guru.</div>
    <?php elseif (!$jadwal): ?>
        <div class="flash flash-error"><?= $guru ? 'Anda belum memiliki jadwal mengajar.' : 'Belum ada jadwal.' ?></div>
    <?php else: ?>
    <form method="get" action="absensi_rekap.php" class="filter-form">
        <div class="form-group"><label for="jadwal">Jadwal</label>
            <select id="jadwal" name="jadwal" data-autosubmit>
                <option value="">-- Pilih jadwal --</option>
                <?php foreach ($jadwal as $id => $j): ?><option value="<?= (int)$id ?>"<?= $id === $idJadwal ? ' selected' : '' ?>><?= e(label_jadwal($j, !$guru)) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="bulan">Bulan (opsional)</label>
            <input type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>" data-autosubmit></div>
        <button type="submit" class="btn btn-add">Tampilkan</button>
    </form>
    <?php endif; ?>

    <?php if ($ditolak !== ''): ?><div class="flash flash-error"><?= e($ditolak) ?></div><?php endif; ?>
    <?php if ($dipilih): ?>
        <?php if (!$baris): ?>
            <p class="empty">Belum ada siswa yang terdaftar di kelas ini.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th class="text-center">No</th><th>Siswa</th><th class="text-center">Hadir</th><th class="text-center">Terlambat</th><th class="text-center">Izin</th><th class="text-center">Sakit</th><th class="text-center">Alpa</th><th class="text-center">Kehadiran</th></tr></thead>
            <tbody>
            <?php $no = 1; foreach ($baris as $b):
                $total = (int)$b['total'];
                $persen = $total > 0 ? (int)round(((int)$b['hadir'] + (int)$b['terlambat']) / $total * 100) : null;
                ?>
                <tr>
                    <td class="text-center" data-label="No"><?= $no++ ?></td>
                    <td data-label="Siswa"><div><strong><?= e($b['nama_lengkap']) ?></strong><br><span class="text-muted"><?= e($b['nisn']) ?></span></div></td>
                    <td class="text-center" data-label="Hadir"><?= (int)$b['hadir'] ?></td>
                    <td class="text-center" data-label="Terlambat"><?= (int)$b['terlambat'] ?></td>
                    <td class="text-center" data-label="Izin"><?= (int)$b['izin'] ?></td>
                    <td class="text-center" data-label="Sakit"><?= (int)$b['sakit'] ?></td>
                    <td class="text-center" data-label="Alpa"><?= (int)$b['alpa'] ?></td>
                    <td class="text-center" data-label="Kehadiran"><?php if ($persen === null): ?>-<?php else: ?><span class="badge <?= $persen >= 75 ? 'badge-ok' : 'badge-bad' ?>"><?= $persen ?>%</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <p class="text-muted">Kehadiran = (Hadir + Terlambat) / total pertemuan yang tercatat.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php render_footer();
