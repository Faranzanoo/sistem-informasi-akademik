<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_role(ROLE_GURU_ADMIN);

$guru = role() === 'Guru';
$pasangan = [];
$pegawai = null;
$kelasList = daftar_kelas($koneksi);
$mapelList = daftar_mapel($koneksi);

if ($guru) {
    // Guru hanya boleh menilai kelas & mapel yang ada di jadwalnya sendiri
    $pegawai = pegawai_login($koneksi);
    $pasangan = $pegawai ? pasangan_ajar($koneksi, (int)$pegawai['id_pegawai']) : [];
    $kelasList = array_intersect_key($kelasList, array_flip(array_column($pasangan, 'id_kelas')));
    $mapelList = array_intersect_key($mapelList, array_flip(array_column($pasangan, 'id_mapel')));
}

$src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$idKelas = (int)(filter_var($src['kelas'] ?? null, FILTER_VALIDATE_INT) ?: 0);
$idMapel = (int)(filter_var($src['mapel'] ?? null, FILTER_VALIDATE_INT) ?: 0);
$dipilih = $idKelas > 0 && $idMapel > 0;
$ditolak = '';

if ($dipilih && (!isset($kelasList[$idKelas]) || !isset($mapelList[$idMapel]))) {
    $dipilih = false;
    $ditolak = 'Kelas atau mata pelajaran tidak ditemukan.';
}
if ($dipilih && $guru) {
    $boleh = false;
    foreach ($pasangan as $p) {
        if ((int)$p['id_kelas'] === $idKelas && (int)$p['id_mapel'] === $idMapel) {
            $boleh = true;
        }
    }
    if (!$boleh) {
        $dipilih = false;
        $ditolak = 'Anda tidak mengajar mata pelajaran tersebut di kelas ini.';
    }
}

$baris = [];
if ($dipilih) {
    $stmt = $koneksi->prepare('SELECT r.id_reg, s.nisn, s.nama_lengkap, n.id_nilai, n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.predikat
        FROM t_registrasi_kelas r
        JOIN m_siswa s ON s.id_siswa = r.id_siswa AND s.deleted_at IS NULL
        LEFT JOIN t_nilai n ON n.id_reg = r.id_reg AND n.id_mapel = ?
        WHERE r.id_kelas = ? ORDER BY s.nama_lengkap');
    $stmt->bind_param('ii', $idMapel, $idKelas);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$errors = [];
$posted = [];
if ($dipilih && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect("nilai.php?kelas=$idKelas&mapel=$idMapel");
    }
    $input = isset($_POST['nilai']) && is_array($_POST['nilai']) ? $_POST['nilai'] : [];
    $simpan = [];
    foreach ($baris as $b) {   // hanya siswa yang memang terdaftar di kelas ini yang diproses
        $idReg = (int)$b['id_reg'];
        $in = $input[$idReg] ?? null;
        if (!is_array($in)) {
            continue;
        }
        $v = [];
        foreach (['tugas', 'uts', 'uas'] as $k) {
            $v[$k] = isset($in[$k]) && is_string($in[$k]) ? trim($in[$k]) : '';
        }
        $posted[$idReg] = $v;
        if ($v['tugas'] === '' && $v['uts'] === '' && $v['uas'] === '') {
            continue;   // baris kosong dilewati (nilai lama tidak diubah)
        }
        $n = [nilai_valid($v['tugas']), nilai_valid($v['uts']), nilai_valid($v['uas'])];
        if (in_array(null, $n, true)) {
            $errors[] = $b['nama_lengkap'] . ': isi ketiga nilai dengan angka 0-100 (maks. 2 desimal).';
            continue;
        }
        $simpan[$idReg] = $n;
    }
    if (!$errors && $simpan) {
        $koneksi->begin_transaction();
        try {
            $cek = $koneksi->prepare('SELECT id_nilai FROM t_nilai WHERE id_reg = ? AND id_mapel = ? LIMIT 1');
            $ins = $koneksi->prepare('INSERT INTO t_nilai (id_reg, id_mapel, nilai_tugas, nilai_uts, nilai_uas, nilai_akhir, predikat) VALUES (?,?,?,?,?,?,?)');
            $upd = $koneksi->prepare('UPDATE t_nilai SET nilai_tugas=?, nilai_uts=?, nilai_uas=?, nilai_akhir=?, predikat=? WHERE id_nilai=?');
            foreach ($simpan as $idReg => [$t, $u, $a]) {
                $akhir = hitung_akhir($t, $u, $a);
                $pred = predikat_nilai($akhir);
                $cek->bind_param('ii', $idReg, $idMapel);
                $cek->execute();
                $ada = $cek->get_result()->fetch_row();
                if ($ada) {
                    $idNilai = (int)$ada[0];
                    $upd->bind_param('ddddsi', $t, $u, $a, $akhir, $pred, $idNilai);
                    $upd->execute();
                } else {
                    $ins->bind_param('iidddds', $idReg, $idMapel, $t, $u, $a, $akhir, $pred);
                    $ins->execute();
                }
            }
            $koneksi->commit();
        } catch (Throwable $ex) {
            $koneksi->rollback();
            throw $ex;
        }
        set_flash('success', count($simpan) . ' nilai siswa berhasil disimpan.');
        redirect("nilai.php?kelas=$idKelas&mapel=$idMapel");
    }
    if (!$errors && !$simpan) {
        $errors[] = 'Belum ada nilai yang diisi.';
    }
}

// Ringkasan nilai akhir yang tersimpan
$akhirList = [];
foreach ($baris as $b) {
    if ($b['nilai_akhir'] !== null) {
        $akhirList[] = (float)$b['nilai_akhir'];
    }
}
$kkm = $dipilih ? (int)$mapelList[$idMapel]['kkm'] : 0;

render_header('Nilai Akademik', 'nilai');
?>
<section class="card">
    <div class="page-head"><div><h2>Nilai Akademik</h2><p>Pilih kelas dan mata pelajaran, lalu isi nilai. Nilai akhir = tugas 30% + UTS 30% + UAS 40%.</p></div></div>

    <?php if ($guru && !$pegawai): ?>
        <div class="flash flash-error">Akun Anda belum ditautkan ke data guru. Hubungi admin agar akun ini dikaitkan di menu Data Guru.</div>
    <?php elseif (!$kelasList || !$mapelList): ?>
        <div class="flash flash-error"><?= $guru ? 'Anda belum memiliki jadwal mengajar.' : 'Data kelas atau mata pelajaran masih kosong.' ?></div>
    <?php else: ?>
    <form method="get" action="nilai.php" class="filter-form">
        <div class="form-group"><label for="kelas">Kelas</label>
            <select id="kelas" name="kelas" data-autosubmit>
                <option value="">-- Pilih kelas --</option>
                <?php foreach ($kelasList as $k => $label): ?><option value="<?= (int)$k ?>"<?= $k === $idKelas ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="mapel">Mata Pelajaran</label>
            <select id="mapel" name="mapel" data-autosubmit>
                <option value="">-- Pilih mapel --</option>
                <?php foreach ($mapelList as $k => $m): ?><option value="<?= (int)$k ?>"<?= $k === $idMapel ? ' selected' : '' ?>><?= e($m['nama']) ?></option><?php endforeach; ?>
            </select></div>
        <button type="submit" class="btn btn-add">Tampilkan</button>
    </form>
    <?php endif; ?>

    <?php if ($ditolak !== ''): ?><div class="flash flash-error"><?= e($ditolak) ?></div><?php endif; ?>
    <?php foreach ($errors as $m): ?><div class="flash flash-error"><?= e($m) ?></div><?php endforeach; ?>

    <?php if ($dipilih): ?>
        <?php if (!$baris): ?>
            <p class="empty">Belum ada siswa yang terdaftar di kelas ini (data registrasi kelas masih kosong).</p>
        <?php else: ?>
        <div class="chips">
            <span class="chip">KKM: <?= $kkm ?></span>
            <span class="chip">Sudah dinilai: <?= count($akhirList) ?>/<?= count($baris) ?></span>
            <?php if ($akhirList): ?>
                <span class="chip">Rata-rata: <?= e(number_format(array_sum($akhirList) / count($akhirList), 2, '.', '')) ?></span>
                <span class="chip">Tertinggi: <?= e(number_format(max($akhirList), 2, '.', '')) ?></span>
                <span class="chip">Terendah: <?= e(number_format(min($akhirList), 2, '.', '')) ?></span>
                <span class="chip">Di bawah KKM: <?= count(array_filter($akhirList, static function ($x) use ($kkm) { return $x < $kkm; })) ?></span>
            <?php endif; ?>
        </div>
        <form method="post" action="nilai.php">
            <?= csrf_field() ?>
            <input type="hidden" name="kelas" value="<?= $idKelas ?>">
            <input type="hidden" name="mapel" value="<?= $idMapel ?>">
            <div class="table-wrap">
            <table>
                <thead><tr><th class="text-center">No</th><th>Siswa</th><th class="text-center">Tugas</th><th class="text-center">UTS</th><th class="text-center">UAS</th><th class="text-center">Akhir</th><th class="text-center">Predikat</th></tr></thead>
                <tbody>
                <?php $no = 1; foreach ($baris as $b):
                    $idReg = (int)$b['id_reg'];
                    $nilaiInput = isset($posted[$idReg]) ? $posted[$idReg] : ['tugas' => fmt_nilai($b['nilai_tugas']), 'uts' => fmt_nilai($b['nilai_uts']), 'uas' => fmt_nilai($b['nilai_uas'])];
                    $akhir = $b['nilai_akhir'] !== null ? (float)$b['nilai_akhir'] : null;
                    ?>
                    <tr data-nilai-row data-kkm="<?= $kkm ?>">
                        <td class="text-center" data-label="No"><?= $no++ ?></td>
                        <td data-label="Siswa"><div><strong><?= e($b['nama_lengkap']) ?></strong><br><span class="text-muted"><?= e($b['nisn']) ?></span></div></td>
                        <?php foreach (['tugas' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS'] as $k => $lbl): ?>
                            <td class="text-center" data-label="<?= e($lbl) ?>"><input class="nilai-input" type="number" inputmode="decimal" step="0.01" min="0" max="100" data-n="<?= e($k) ?>" name="nilai[<?= $idReg ?>][<?= e($k) ?>]" value="<?= e($nilaiInput[$k]) ?>" aria-label="<?= e($lbl . ' ' . $b['nama_lengkap']) ?>"></td>
                        <?php endforeach; ?>
                        <td class="text-center" data-label="Akhir"><span data-akhir class="<?= $akhir !== null && $akhir < $kkm ? 'below' : '' ?>"><?= $akhir !== null ? e(number_format($akhir, 2, '.', '')) : '-' ?></span></td>
                        <td class="text-center" data-label="Predikat"><span data-predikat><?= e($b['predikat'] ?? '-') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <div class="actions"><button type="submit" class="btn btn-save">Simpan Nilai</button></div>
        </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php render_footer();
