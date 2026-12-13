<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_login();

$admin = is_admin();
render_header('Dashboard', 'dashboard');

if ($admin) {
    $n = $koneksi->query('SELECT (SELECT COUNT(*) FROM m_siswa WHERE deleted_at IS NULL), (SELECT COUNT(*) FROM m_pegawai), (SELECT COUNT(*) FROM m_kelas), (SELECT COUNT(*) FROM t_jadwal)')->fetch_row();
    ?>
<section class="hero">
    <h2>Selamat datang, <?= e($_SESSION['username']) ?>!</h2>
    <p>Kelola data akademik sekolah dari satu tempat.</p>
</section>
<div class="stats">
    <div class="stat"><div class="num"><?= (int)$n[0] ?></div><div class="lbl">Mahasiswa</div></div>
    <div class="stat"><div class="num"><?= (int)$n[1] ?></div><div class="lbl">Guru</div></div>
    <div class="stat"><div class="num"><?= (int)$n[2] ?></div><div class="lbl">Kelas</div></div>
    <div class="stat"><div class="num"><?= (int)$n[3] ?></div><div class="lbl">Jadwal</div></div>
</div>
<h3 class="section-title">Menu</h3>
<div class="menu-grid">
    <a class="menu-card" href="mahasiswa.php"><span class="ico"><?= ikon('users', 22) ?></span><strong>Data Mahasiswa</strong><span class="desc">Lihat, ubah, dan hapus data</span></a>
    <a class="menu-card" href="pegawai.php"><span class="ico"><?= ikon('briefcase', 22) ?></span><strong>Data Guru</strong><span class="desc">Kelola data guru dan pegawai</span></a>
    <a class="menu-card" href="jadwal.php"><span class="ico"><?= ikon('calendar', 22) ?></span><strong>Jadwal Pelajaran</strong><span class="desc">Atur jadwal kelas, mapel, guru</span></a>
    <a class="menu-card" href="nilai.php"><span class="ico"><?= ikon('award', 22) ?></span><strong>Nilai Akademik</strong><span class="desc">Input dan rekap nilai</span></a>
    <a class="menu-card" href="absensi.php"><span class="ico"><?= ikon('check', 22) ?></span><strong>Absensi</strong><span class="desc">Catat dan rekap kehadiran siswa</span></a>
    <a class="menu-card" href="spp.php"><span class="ico"><?= ikon('wallet', 22) ?></span><strong>Pembayaran SPP</strong><span class="desc">Catat pembayaran per bulan</span></a>
    <a class="menu-card" href="tambah_siswa.php"><span class="ico"><?= ikon('userplus', 22) ?></span><strong>Tambah Mahasiswa</strong><span class="desc">Input data mahasiswa baru</span></a>
    <a class="menu-card" href="form.php"><span class="ico"><?= ikon('clip', 22) ?></span><strong>Input Biodata</strong><span class="desc">Form biodata mahasiswa</span></a>
</div>
<?php
} elseif (role() === 'Keuangan') {
    $bln = (int)date('n'); $thn = (int)date('Y');
    $stmt = $koneksi->prepare('SELECT COUNT(*), COALESCE(SUM(jumlah_bayar), 0) FROM t_pembayaran_spp WHERE bulan_spp = ? AND tahun_spp = ?');
    $stmt->bind_param('ii', $bln, $thn);
    $stmt->execute();
    $k = $stmt->get_result()->fetch_row();
    $stmt->close();
    ?>
<section class="hero">
    <h2>Selamat datang, <?= e($_SESSION['username']) ?>!</h2>
    <p>Kelola pencatatan pembayaran SPP siswa.</p>
</section>
<div class="stats">
    <div class="stat"><div class="num"><?= (int)$k[0] ?></div><div class="lbl">Transaksi <?= e(BULAN[$bln] . ' ' . $thn) ?></div></div>
    <div class="stat"><div class="num"><?= e(rupiah($k[1])) ?></div><div class="lbl">Pemasukan <?= e(BULAN[$bln]) ?></div></div>
</div>
<p><a href="spp.php" class="btn btn-add">Buka Pembayaran SPP</a></p>
<?php
} else {
    $peg = pegawai_login($koneksi);
    ?>
<section class="hero">
    <h2>Selamat datang, <?= e($peg['nama_lengkap'] ?? $_SESSION['username']) ?>!</h2>
    <p>Berikut jadwal mengajar Anda dan akses untuk mengisi nilai.</p>
</section>
<?php if (!$peg): ?>
    <section class="card"><p>Akun Anda belum ditautkan ke data guru. Hubungi admin agar akun ini dikaitkan di menu Data Guru.</p></section>
<?php else:
    $stmt = $koneksi->prepare("SELECT j.hari, j.jam_mulai, j.jam_selesai, k.nama_kelas, m.nama_mapel FROM t_jadwal j LEFT JOIN m_kelas k ON k.id_kelas = j.id_kelas LEFT JOIN m_mapel m ON m.id_mapel = j.id_mapel WHERE j.id_guru = ? ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai");
    $stmt->bind_param('i', $peg['id_pegawai']);
    $stmt->execute();
    $jadwal = $stmt->get_result();
    ?>
<section class="card">
    <div class="page-head"><div><h2>Jadwal Mengajar</h2><p>Jadwal yang terdaftar atas nama Anda.</p></div><div class="row-actions"><a href="absensi.php" class="btn btn-back">Absensi</a><a href="nilai.php" class="btn btn-add">Input Nilai</a></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Hari</th><th>Jam</th><th>Kelas</th><th>Mata Pelajaran</th></tr></thead>
        <tbody>
        <?php $ada = false; while ($r = $jadwal->fetch_assoc()): $ada = true; ?>
            <tr>
                <td data-label="Hari"><?= e($r['hari']) ?></td>
                <td data-label="Jam"><?= e(substr((string)$r['jam_mulai'], 0, 5)) ?> - <?= e(substr((string)$r['jam_selesai'], 0, 5)) ?></td>
                <td data-label="Kelas"><?= e($r['nama_kelas']) ?></td>
                <td data-label="Mapel"><?= e($r['nama_mapel']) ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if (!$ada): ?><tr><td colspan="4" class="text-center empty">Belum ada jadwal mengajar.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php endif;
}
render_footer();
