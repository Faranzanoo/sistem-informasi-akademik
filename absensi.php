<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_role(ROLE_GURU_ADMIN);

$guru = role() === 'Guru';
$pegawai = $guru ? pegawai_login($koneksi) : null;
// Guru hanya melihat jadwalnya sendiri; admin melihat semua
$jadwal = $guru ? ($pegawai ? jadwal_untuk($koneksi, (int)$pegawai['id_pegawai']) : []) : jadwal_untuk($koneksi, null);

$src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$idJadwal = (int)(filter_var($src['jadwal'] ?? null, FILTER_VALIDATE_INT) ?: 0);
$tanggal = is_string($src['tanggal'] ?? null) && tanggal_valid($src['tanggal']) ? $src['tanggal'] : date('Y-m-d');
$dipilih = $idJadwal > 0 && isset($jadwal[$idJadwal]);
$ditolak = ($idJadwal > 0 && !$dipilih) ? 'Jadwal tidak ditemukan atau bukan milik Anda.' : '';

$baris = [];
if ($dipilih) {
    $idKelas = (int)$jadwal[$idJadwal]['id_kelas'];
    $stmt = $koneksi->prepare('SELECT DISTINCT s.id_siswa, s.nisn, s.nama_lengkap, a.status_hadir, a.keterangan
        FROM t_registrasi_kelas r
        JOIN m_siswa s ON s.id_siswa = r.id_siswa AND s.deleted_at IS NULL
        LEFT JOIN t_absensi a ON a.id_siswa = s.id_siswa AND a.id_jadwal = ? AND a.tanggal = ?
        WHERE r.id_kelas = ? ORDER BY s.nama_lengkap');
    $stmt->bind_param('isi', $idJadwal, $tanggal, $idKelas);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$errors = [];
if ($dipilih && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect("absensi.php?jadwal=$idJadwal&tanggal=$tanggal");
    }
    if (!is_string($_POST['tanggal'] ?? null) || !tanggal_valid($_POST['tanggal'])) {
        $errors[] = 'Tanggal tidak valid atau melebihi hari ini.';
    }
    $status = isset($_POST['status']) && is_array($_POST['status']) ? $_POST['status'] : [];
    $ket = isset($_POST['ket']) && is_array($_POST['ket']) ? $_POST['ket'] : [];
    $simpan = [];
    foreach ($baris as $b) {   // hanya siswa yang memang terdaftar di kelas jadwal ini
        $id = (int)$b['id_siswa'];
        $st = $status[$id] ?? '';
        if (!is_string($st) || !in_array($st, STATUS_HADIR, true)) {
            $errors[] = $b['nama_lengkap'] . ': pilih status kehadiran.';
            continue;
        }
        $k = isset($ket[$id]) && is_string($ket[$id]) ? trim($ket[$id]) : '';
        if (mb_strlen($k) > 255) {
            $errors[] = $b['nama_lengkap'] . ': keterangan maksimal 255 karakter.';
            continue;
        }
        $simpan[$id] = [$st, $k];
    }
    if (!$errors && $simpan) {
        $koneksi->begin_transaction();
        try {
            $cek = $koneksi->prepare('SELECT id_absensi FROM t_absensi WHERE id_siswa = ? AND id_jadwal = ? AND tanggal = ? LIMIT 1');
            $ins = $koneksi->prepare('INSERT INTO t_absensi (id_siswa, id_jadwal, tanggal, status_hadir, keterangan) VALUES (?,?,?,?,?)');
            $upd = $koneksi->prepare('UPDATE t_absensi SET status_hadir = ?, keterangan = ? WHERE id_absensi = ?');
            foreach ($simpan as $idSiswa => [$st, $k]) {
                $ketDb = $k === '' ? null : $k;
                $cek->bind_param('iis', $idSiswa, $idJadwal, $tanggal);
                $cek->execute();
                $ada = $cek->get_result()->fetch_row();
                if ($ada) {
                    $idAbs = (int)$ada[0];
                    $upd->bind_param('ssi', $st, $ketDb, $idAbs);
                    $upd->execute();
                } else {
                    $ins->bind_param('iisss', $idSiswa, $idJadwal, $tanggal, $st, $ketDb);
                    $ins->execute();
                }
            }
            $koneksi->commit();
        } catch (Throwable $ex) {
            $koneksi->rollback();
            throw $ex;
        }
        set_flash('success', 'Absensi ' . count($simpan) . ' siswa tanggal ' . date('d-m-Y', strtotime($tanggal)) . ' berhasil disimpan.');
        redirect("absensi.php?jadwal=$idJadwal&tanggal=$tanggal");
    }
    // saat ada galat, tampilkan kembali isian yang dikirim
    foreach ($baris as &$b) {
        $id = (int)$b['id_siswa'];
        if (isset($status[$id]) && is_string($status[$id])) { $b['status_hadir'] = $status[$id]; }
        if (isset($ket[$id]) && is_string($ket[$id])) { $b['keterangan'] = $ket[$id]; }
    }
    unset($b);
}

// Catatan (tidak memblokir): hari pada tanggal yang dipilih tidak sama dengan hari jadwal
$catatan = '';
if ($dipilih) {
    $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'][(int)date('N', strtotime($tanggal))];
    if ($namaHari !== $jadwal[$idJadwal]['hari']) {
        $catatan = 'Catatan: jadwal ini hari ' . $jadwal[$idJadwal]['hari'] . ', sedangkan tanggal yang dipilih jatuh pada hari ' . $namaHari . '.';
    }
}

render_header('Absensi', 'absensi');
?>
<section class="card">
    <div class="page-head"><div><h2>Absensi</h2><p>Pilih jadwal dan tanggal, lalu tandai kehadiran setiap siswa.</p></div></div>
    <nav class="tabs"><a href="absensi.php" class="on">Input Absensi</a><a href="absensi_rekap.php">Rekap Kehadiran</a></nav>

    <?php if ($guru && !$pegawai): ?>
        <div class="flash flash-error">Akun Anda belum ditautkan ke data guru. Hubungi admin agar akun ini dikaitkan di menu Data Guru.</div>
    <?php elseif (!$jadwal): ?>
        <div class="flash flash-error"><?= $guru ? 'Anda belum memiliki jadwal mengajar.' : 'Belum ada jadwal. Buat jadwal terlebih dahulu.' ?></div>
    <?php else: ?>
    <form method="get" action="absensi.php" class="filter-form">
        <div class="form-group"><label for="jadwal">Jadwal</label>
            <select id="jadwal" name="jadwal" data-autosubmit>
                <option value="">-- Pilih jadwal --</option>
                <?php foreach ($jadwal as $id => $j): ?><option value="<?= (int)$id ?>"<?= $id === $idJadwal ? ' selected' : '' ?>><?= e(label_jadwal($j, !$guru)) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="tanggal">Tanggal</label>
            <input type="date" id="tanggal" name="tanggal" max="<?= e(date('Y-m-d')) ?>" value="<?= e($tanggal) ?>" data-autosubmit></div>
        <button type="submit" class="btn btn-add">Tampilkan</button>
    </form>
    <?php endif; ?>

    <?php if ($ditolak !== ''): ?><div class="flash flash-error"><?= e($ditolak) ?></div><?php endif; ?>
    <?php foreach ($errors as $m): ?><div class="flash flash-error"><?= e($m) ?></div><?php endforeach; ?>

    <?php if ($dipilih): ?>
        <?php if ($catatan !== ''): ?><div class="note"><?= e($catatan) ?></div><?php endif; ?>
        <?php if (!$baris): ?>
            <p class="empty">Belum ada siswa yang terdaftar di kelas ini (data registrasi kelas masih kosong).</p>
        <?php else: ?>
        <form method="post" action="absensi.php">
            <?= csrf_field() ?>
            <input type="hidden" name="jadwal" value="<?= $idJadwal ?>">
            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
            <div class="toolbar"><button type="button" class="btn btn-back btn-sm" data-set-all="Hadir">Tandai semua Hadir</button></div>
            <div class="table-wrap">
            <table>
                <thead><tr><th class="text-center">No</th><th>Siswa</th><th>Status</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php $no = 1; foreach ($baris as $b): $id = (int)$b['id_siswa']; $st = $b['status_hadir'] ?? 'Hadir'; ?>
                    <tr>
                        <td class="text-center" data-label="No"><?= $no++ ?></td>
                        <td data-label="Siswa"><div><strong><?= e($b['nama_lengkap']) ?></strong><br><span class="text-muted"><?= e($b['nisn']) ?></span></div></td>
                        <td data-label="Status"><select name="status[<?= $id ?>]" data-status aria-label="Status <?= e($b['nama_lengkap']) ?>">
                            <?php foreach (STATUS_HADIR as $opt): ?><option value="<?= e($opt) ?>"<?= $st === $opt ? ' selected' : '' ?>><?= e($opt) ?></option><?php endforeach; ?>
                        </select></td>
                        <td data-label="Keterangan"><input type="text" name="ket[<?= $id ?>]" maxlength="255" value="<?= e($b['keterangan'] ?? '') ?>" placeholder="Opsional" aria-label="Keterangan <?= e($b['nama_lengkap']) ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <div class="actions"><button type="submit" class="btn btn-save">Simpan Absensi</button></div>
        </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php render_footer();
