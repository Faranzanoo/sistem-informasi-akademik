<?php
require __DIR__ . '/includes/bootstrap.php';
wajib_role(ROLE_SPP);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
$data = ['id_siswa' => '', 'bulan_spp' => (string)(int)date('n'), 'tahun_spp' => date('Y'), 'jumlah_bayar' => '', 'metode' => 'Cash'];

if ($id) {
    $stmt = $koneksi->prepare('SELECT id_siswa, bulan_spp, tahun_spp, jumlah_bayar, metode FROM t_pembayaran_spp WHERE id_bayar = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        set_flash('error', 'Data pembayaran tidak ditemukan.');
        redirect('spp.php');
    }
    $data = array_map(static function ($v) { return (string)$v; }, $row);
    $data['jumlah_bayar'] = fmt_nilai($data['jumlah_bayar']);
}

$siswa = [];
foreach ($koneksi->query('SELECT id_siswa, nama_lengkap, nisn FROM m_siswa WHERE deleted_at IS NULL ORDER BY nama_lengkap') as $r) {
    $siswa[(int)$r['id_siswa']] = $r['nama_lengkap'] . ' (' . $r['nisn'] . ')';
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $k => $_) {
        $data[$k] = post($k);
    }
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('spp_form.php' . ($id ? '?id=' . $id : ''));
    }
    $d = $data;
    $iS = (int)$d['id_siswa']; $bln = (int)$d['bulan_spp']; $thn = (int)$d['tahun_spp'];
    if (!isset($siswa[$iS])) { $err['id_siswa'] = 'Pilih siswa.'; }
    if (!preg_match('/^\d{1,2}$/', $d['bulan_spp']) || $bln < 1 || $bln > 12) { $err['bulan_spp'] = 'Pilih bulan.'; }
    if (!preg_match('/^\d{4}$/', $d['tahun_spp']) || $thn < 2000 || $thn > 2100) { $err['tahun_spp'] = 'Tahun harus antara 2000 dan 2100.'; }
    $jumlah = uang_valid($d['jumlah_bayar']);
    if ($jumlah === null) { $err['jumlah_bayar'] = 'Jumlah harus angka lebih dari 0 (maks. 2 desimal).'; }
    if (!in_array($d['metode'], ['Cash', 'Transfer'], true)) { $err['metode'] = 'Pilih metode pembayaran.'; }

    if (!$err) {   // satu siswa hanya satu pembayaran per periode
        $abaikan = $id ?? 0;
        $stmt = $koneksi->prepare('SELECT COUNT(*) FROM t_pembayaran_spp WHERE id_siswa = ? AND bulan_spp = ? AND tahun_spp = ? AND id_bayar <> ?');
        $stmt->bind_param('iiii', $iS, $bln, $thn, $abaikan);
        $stmt->execute();
        if ((int)$stmt->get_result()->fetch_row()[0] > 0) {
            $err['bulan_spp'] = 'Siswa ini sudah tercatat membayar SPP untuk periode tersebut.';
        }
        $stmt->close();
    }
    if (!$err) {
        if ($id) {
            $stmt = $koneksi->prepare('UPDATE t_pembayaran_spp SET id_siswa=?, bulan_spp=?, tahun_spp=?, jumlah_bayar=?, metode=? WHERE id_bayar=?');
            $stmt->bind_param('iiidsi', $iS, $bln, $thn, $jumlah, $d['metode'], $id);
        } else {
            $stmt = $koneksi->prepare('INSERT INTO t_pembayaran_spp (id_siswa, bulan_spp, tahun_spp, jumlah_bayar, metode) VALUES (?,?,?,?,?)');
            $stmt->bind_param('iiids', $iS, $bln, $thn, $jumlah, $d['metode']);
        }
        $stmt->execute();
        $stmt->close();
        set_flash('success', $id ? 'Pembayaran berhasil diperbarui.' : 'Pembayaran berhasil dicatat.');
        redirect('spp.php');
    }
}

$msg = static function (string $k) use (&$err): string {
    return isset($err[$k]) ? '<span class="field-error">' . e($err[$k]) . '</span>' : '';
};
render_header($id ? 'Edit Pembayaran' : 'Catat Pembayaran', 'spp');
?>
<section class="card card-form">
    <div class="page-head"><div><h2><?= $id ? 'Edit Pembayaran SPP' : 'Catat Pembayaran SPP' ?></h2><p>Tanggal bayar tercatat otomatis.</p></div></div>
    <form method="post" action="spp_form.php<?= $id ? '?id=' . (int)$id : '' ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="id_siswa">Siswa</label>
            <select id="id_siswa" name="id_siswa" required>
                <option value="">-- Pilih siswa --</option>
                <?php foreach ($siswa as $k => $label): ?><option value="<?= (int)$k ?>"<?= (string)$k === $data['id_siswa'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select><?= $msg('id_siswa') ?></div>
        <div class="grid-2">
            <div class="form-group"><label for="bulan_spp">Bulan</label>
                <select id="bulan_spp" name="bulan_spp" required>
                    <?php foreach (BULAN as $n => $nama): ?><option value="<?= $n ?>"<?= (string)$n === $data['bulan_spp'] ? ' selected' : '' ?>><?= e($nama) ?></option><?php endforeach; ?>
                </select><?= $msg('bulan_spp') ?></div>
            <div class="form-group"><label for="tahun_spp">Tahun</label>
                <input type="number" id="tahun_spp" name="tahun_spp" min="2000" max="2100" required value="<?= e($data['tahun_spp']) ?>"><?= $msg('tahun_spp') ?></div>
            <div class="form-group"><label for="jumlah_bayar">Jumlah (Rp)</label>
                <input type="number" id="jumlah_bayar" name="jumlah_bayar" min="1" step="any" inputmode="decimal" required value="<?= e($data['jumlah_bayar']) ?>"><?= $msg('jumlah_bayar') ?></div>
            <div class="form-group"><label for="metode">Metode</label>
                <select id="metode" name="metode" required>
                    <?php foreach (['Cash', 'Transfer'] as $m): ?><option value="<?= e($m) ?>"<?= $data['metode'] === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
                </select><?= $msg('metode') ?></div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-save"><?= $id ? 'Simpan Perubahan' : 'Simpan Pembayaran' ?></button>
            <a href="spp.php" class="btn btn-back">Batal</a>
        </div>
    </form>
</section>
<?php render_footer();
