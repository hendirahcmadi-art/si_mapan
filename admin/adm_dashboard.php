<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();

$tot = $pdo->query("SELECT COUNT(*) AS total,
        COALESCE(SUM(kondisi_atap = 'rusak_berat'), 0) AS atap_berat,
        COALESCE(SUM(kondisi_dinding = 'papan_rusak_belum_diplester'), 0) AS dinding_rusak,
        COUNT(DISTINCT kelurahan_id) AS kel_terdata
    FROM pendataan")->fetch();

$jml_kel = (int)$pdo->query('SELECT COUNT(*) FROM kelurahan')->fetchColumn();

$op = $pdo->query("SELECT COALESCE(SUM(status = 'aktif'), 0) AS aktif,
                          COALESCE(SUM(status = 'pending'), 0) AS pending
                   FROM users WHERE role = 'operator'")->fetch();

$per = $pdo->query("SELECT kec.nama,
        COUNT(DISTINCT kel.id) AS jml_kel,
        COUNT(DISTINCT CASE WHEN u.status = 'aktif' THEN u.id END) AS op_aktif,
        COUNT(DISTINCT p.id) AS jml_data,
        COUNT(DISTINCT CASE WHEN p.kondisi_atap = 'rusak_berat' THEN p.id END) AS atap_berat
    FROM kecamatan kec
    LEFT JOIN kelurahan kel ON kel.kecamatan_id = kec.id
    LEFT JOIN users u ON u.kelurahan_id = kel.id AND u.role = 'operator'
    LEFT JOIN pendataan p ON p.kelurahan_id = kel.id
    GROUP BY kec.id, kec.nama
    ORDER BY kec.nama")->fetchAll();

$judul_halaman = 'Dashboard Admin';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Dashboard Admin</h2>
    <?= flash_tampilkan() ?>

    <?php if ((int)$op['pending'] > 0): ?>
        <div class="alert alert-info">
            Ada <strong><?= (int)$op['pending'] ?></strong> akun operator menunggu persetujuan.
            <a href="<?= BASE_URL ?>/admin/adm_operator_daftar.php?status=pending">Tinjau sekarang</a>
        </div>
    <?php endif; ?>

    <div class="grid-statistik">
        <div class="kartu statistik"><span><?= (int)$tot['total'] ?></span>Total data rumah</div>
        <div class="kartu statistik"><span><?= (int)$tot['kel_terdata'] ?> / <?= $jml_kel ?></span>Kelurahan sudah ada data</div>
        <div class="kartu statistik"><span><?= (int)$op['aktif'] ?></span>Operator aktif</div>
        <div class="kartu statistik"><span><?= (int)$tot['atap_berat'] ?></span>Atap rusak berat</div>
        <div class="kartu statistik"><span><?= (int)$tot['dinding_rusak'] ?></span>Dinding papan rusak</div>
    </div>

    <section class="kartu">
        <h3>Rekap per Kecamatan</h3>
        <div class="tabel-gulir">
        <table class="tabel">
            <thead>
                <tr><th>Kecamatan</th><th>Kel/Desa</th><th>Operator Aktif</th>
                    <th>Jumlah Data</th><th>Atap Rusak Berat</th></tr>
            </thead>
            <tbody>
            <?php if (!$per): ?>
                <tr><td colspan="5">Belum ada kecamatan. Isi dulu di menu Data Kecamatan.</td></tr>
            <?php endif; ?>
            <?php foreach ($per as $r): ?>
                <tr>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= (int)$r['jml_kel'] ?></td>
                    <td><?= (int)$r['op_aktif'] ?></td>
                    <td><?= (int)$r['jml_data'] ?></td>
                    <td><?= (int)$r['atap_berat'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>