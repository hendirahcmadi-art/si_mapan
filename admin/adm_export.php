<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';
require __DIR__ . '/../includes/inc_filter_admin.php';

wajib_admin();

[$where, $params, $f] = bangun_filter_admin($_GET);

// Cegah rumus Excel dari isian teks pengguna
function csv_aman($v) {
    $v = (string)$v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}
// Angka panjang (KK, NIK, HP) dipaksa tampil sebagai teks di Excel
function csv_teks($v) {
    return '="' . preg_replace('/[^0-9+]/', '', (string)$v) . '"';
}

// ---------- Unduh ----------
if (isset($_GET['download'])) {
    $stmt = $pdo->prepare("SELECT p.*, kel.nama AS kelurahan, kec.nama AS kecamatan, u.nama AS operator_nama
                           FROM pendataan p
                           JOIN kelurahan kel ON kel.id = p.kelurahan_id
                           JOIN kecamatan kec ON kec.id = kel.kecamatan_id
                           LEFT JOIN users u ON u.id = p.user_id
                           WHERE $where
                           ORDER BY kec.nama, kel.nama, p.id");
    $stmt->execute($params);
    session_write_close();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="simapan_data_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
    fputcsv($out, ['No', 'Kecamatan', 'Kelurahan/Desa', 'Nama Pemohon', 'Jenis Kelamin', 'No KK', 'No KTP',
                   'No HP/WA', 'Alamat', 'Status Tanah', 'Kondisi Atap', 'Kondisi Dinding',
                   'Kondisi Lantai', 'Latitude', 'Longitude', 'Diinput Oleh', 'Tanggal Input'], ';', '"', '');

    $no = 0;
    while ($r = $stmt->fetch()) {
        $dinding = label_opsi(opsi_kondisi_dinding(), $r['kondisi_dinding']);
        if ($r['kondisi_dinding'] === 'lainnya' && $r['dinding_lainnya']) {
            $dinding .= ': ' . $r['dinding_lainnya'];
        }
        fputcsv($out, [
            ++$no,
            csv_aman($r['kecamatan']),
            csv_aman($r['kelurahan']),
            csv_aman($r['nama_pemohon']),
            label_opsi(opsi_jenis_kelamin(), $r['jenis_kelamin']),
            csv_teks($r['no_kk']),
            csv_teks($r['no_ktp']),
            csv_teks($r['no_hp']),
            csv_aman($r['alamat']),
            label_opsi(opsi_status_tanah(), $r['status_tanah']),
            label_opsi(opsi_kondisi_atap(), $r['kondisi_atap']),
            csv_aman($dinding),
            label_opsi(opsi_kondisi_lantai(), $r['kondisi_lantai']),
            $r['latitude'],
            $r['longitude'],
            csv_aman($r['operator_nama'] ?? ''),
            $r['created_at'],
        ], ';', '"', '');
    }
    fclose($out);
    exit;
}

// ---------- Halaman ----------
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pendataan p
                       JOIN kelurahan kel ON kel.id = p.kelurahan_id
                       WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$judul_halaman = 'Ekspor Data';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Ekspor Data</h2>
    <p class="catatan">Atur filter, lalu unduh. Tanpa filter, seluruh data kabupaten ikut diunduh.</p>

    <?php filter_admin_form($pdo, $f); ?>

    <section class="kartu">
        <p>Data yang akan diunduh: <strong><?= $total ?></strong> baris.</p>
        <?php if ($total > 0): ?>
            <a class="tombol" href="?<?= e(http_build_query($f + ['download' => 1])) ?>">Unduh CSV (bisa dibuka di Excel)</a>
        <?php else: ?>
            <p>Tidak ada data yang cocok dengan filter.</p>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>