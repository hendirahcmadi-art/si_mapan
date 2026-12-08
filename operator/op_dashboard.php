<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_operator();
$kel_id = kelurahan_id_sesi();

$stmt = $pdo->prepare("SELECT COUNT(*) AS total,
        COALESCE(SUM(kondisi_atap = 'rusak_berat'), 0) AS atap_berat,
        COALESCE(SUM(kondisi_dinding = 'papan_rusak_belum_diplester'), 0) AS dinding_rusak,
        COALESCE(SUM(DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')), 0) AS bulan_ini
    FROM pendataan WHERE kelurahan_id = ?");
$stmt->execute([$kel_id]);
$stat = $stmt->fetch();

$stmt = $pdo->prepare('SELECT id, nama_pemohon, alamat, created_at
                       FROM pendataan WHERE kelurahan_id = ?
                       ORDER BY id DESC LIMIT 5');
$stmt->execute([$kel_id]);
$terbaru = $stmt->fetchAll();

$w = info_wilayah($pdo, $kel_id);

$judul_halaman = 'Dashboard';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Dashboard</h2>
    <p><?= e($w['kelurahan']) ?>, <?= e($w['kecamatan']) ?></p>
    <?= flash_tampilkan() ?>

    <div class="grid-statistik">
        <div class="kartu statistik"><span><?= (int)$stat['total'] ?></span>Total data</div>
        <div class="kartu statistik"><span><?= (int)$stat['bulan_ini'] ?></span>Data bulan ini</div>
        <div class="kartu statistik"><span><?= (int)$stat['atap_berat'] ?></span>Atap rusak berat</div>
        <div class="kartu statistik"><span><?= (int)$stat['dinding_rusak'] ?></span>Dinding papan rusak</div>
    </div>

    <section class="kartu">
        <h3>5 Data Terbaru</h3>
        <?php if (!$terbaru): ?>
            <p>Belum ada data. <a href="<?= BASE_URL ?>/operator/op_data_tambah.php">Tambah data pertama</a>.</p>
        <?php else: ?>
            <table class="tabel">
                <thead><tr><th>Nama</th><th>Alamat</th><th>Diinput</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($terbaru as $r): ?>
                    <tr>
                        <td><?= e($r['nama_pemohon']) ?></td>
                        <td><?= e(mb_strimwidth($r['alamat'], 0, 60, '...')) ?></td>
                        <td><?= e(tanggal_indo($r['created_at'])) ?></td>
                        <td><a href="<?= BASE_URL ?>/operator/op_data_detail.php?id=<?= (int)$r['id'] ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>