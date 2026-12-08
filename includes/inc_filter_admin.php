<?php
// Membangun filter untuk query admin.
// Query yang memakainya harus punya alias: pendataan p, kelurahan kel, kecamatan kec
function bangun_filter_admin(array $g) {
    $f = [
        'kecamatan_id' => (int)($g['kecamatan_id'] ?? 0),
        'kelurahan'    => preg_replace('/\s+/u', ' ', trim($g['kelurahan'] ?? '')),
        'atap'         => (string)($g['atap'] ?? ''),
        'dinding'      => (string)($g['dinding'] ?? ''),
        'q'            => trim($g['q'] ?? ''),
    ];
    if (!isset(opsi_kondisi_atap()[$f['atap']]))       $f['atap'] = '';
    if (!isset(opsi_kondisi_dinding()[$f['dinding']])) $f['dinding'] = '';

    $w = ['1=1'];
    $p = [];
    if ($f['kecamatan_id'] > 0) { $w[] = 'kel.kecamatan_id = ?'; $p[] = $f['kecamatan_id']; }
    if ($f['kelurahan'] !== '') {
        // Cocok sebagian nama, tidak membedakan huruf besar/kecil
        $w[] = 'kel.nama LIKE ?';
        $p[] = '%' . addcslashes($f['kelurahan'], '%_\\') . '%';
    }
    if ($f['atap'] !== '')      { $w[] = 'p.kondisi_atap = ?';   $p[] = $f['atap']; }
    if ($f['dinding'] !== '')   { $w[] = 'p.kondisi_dinding = ?'; $p[] = $f['dinding']; }
    if ($f['q'] !== '') {
        $w[] = '(p.nama_pemohon LIKE ? OR p.no_ktp LIKE ? OR p.no_kk LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($p, $like, $like, $like);
    }
    return [implode(' AND ', $w), $p, $f];
}

function filter_admin_form($pdo, array $f, $teks_tombol = 'Terapkan filter') {
    $kec = $pdo->query('SELECT id, nama FROM kecamatan ORDER BY nama')->fetchAll();
    ?>
<form method="get" class="filter-bar">
    <div>
        <label for="f_kec">Kecamatan</label>
        <select id="f_kec" name="kecamatan_id">
            <option value="0">-- Semua --</option>
            <?php foreach ($kec as $k): ?>
                <option value="<?= (int)$k['id'] ?>" <?= $f['kecamatan_id'] === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="f_kel">Kelurahan / Desa</label>
        <input type="text" id="f_kel" name="kelurahan" maxlength="100"
               placeholder="Ketik nama (kosong = semua)" value="<?= e($f['kelurahan']) ?>">
    </div>
    <div>
        <label for="f_atap">Atap</label>
        <select id="f_atap" name="atap">
            <option value="">-- Semua --</option>
            <?= opsi_html(opsi_kondisi_atap(), $f['atap']) ?>
        </select>
    </div>
    <div>
        <label for="f_dinding">Dinding</label>
        <select id="f_dinding" name="dinding">
            <option value="">-- Semua --</option>
            <?= opsi_html(opsi_kondisi_dinding(), $f['dinding']) ?>
        </select>
    </div>
    <div>
        <label for="f_q">Cari nama / NIK / No. KK</label>
        <input type="search" id="f_q" name="q" value="<?= e($f['q']) ?>">
    </div>
    <div class="filter-aksi">
        <button type="submit"><?= e($teks_tombol) ?></button>
    </div>
</form>
    <?php
}