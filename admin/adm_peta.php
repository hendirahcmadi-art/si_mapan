<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';
require __DIR__ . '/../includes/inc_filter_admin.php';

wajib_admin();

[$where, $params, $f] = bangun_filter_admin($_GET);

$stmt = $pdo->prepare("SELECT p.id, p.nama_pemohon, p.alamat, p.kondisi_atap, p.latitude, p.longitude,
                              kel.nama AS kelurahan, kec.nama AS kecamatan
                       FROM pendataan p
                       JOIN kelurahan kel ON kel.id = p.kelurahan_id
                       JOIN kecamatan kec ON kec.id = kel.kecamatan_id
                       WHERE $where AND p.latitude IS NOT NULL AND p.longitude IS NOT NULL
                       LIMIT 5000");
$stmt->execute($params);

$titik = [];
foreach ($stmt as $r) {
    $titik[] = [
        'nama'       => $r['nama_pemohon'],
        'alamat'     => $r['alamat'] . ' (' . $r['kelurahan'] . ', ' . $r['kecamatan'] . ')',
        'atap'       => $r['kondisi_atap'],
        'atap_label' => label_opsi(opsi_kondisi_atap(), $r['kondisi_atap']),
        'lat'        => (float)$r['latitude'],
        'lng'        => (float)$r['longitude'],
        'url'        => BASE_URL . '/admin/adm_data_detail.php?id=' . (int)$r['id'],
    ];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pendataan p
                       JOIN kelurahan kel ON kel.id = p.kelurahan_id
                       WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$judul_halaman = 'Peta Sebaran';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Peta Sebaran</h2>
    <p class="catatan">
        Menampilkan <?= count($titik) ?> titik dari <?= $total ?> data sesuai filter
        (hanya data yang punya koordinat GPS). Butuh koneksi internet untuk memuat peta.
    </p>

    <?php filter_admin_form($pdo, $f); ?>

    <div class="legenda-peta">
        <span><i style="background:#2e7d32"></i> Atap baik</span>
        <span><i style="background:#ef6c00"></i> Rusak ringan</span>
        <span><i style="background:#c62828"></i> Rusak berat</span>
    </div>

    <div id="peta" data-titik="<?= e(json_encode($titik, JSON_UNESCAPED_UNICODE)) ?>"></div>
</main>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= BASE_URL ?>/assets/js/js_peta.js"></script>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>