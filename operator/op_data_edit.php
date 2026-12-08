<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_operator();
$kel_id = kelurahan_id_sesi();
$id     = (int)($_GET['id'] ?? 0);

// Data milik kelurahan lain dianggap tidak ada
$stmt = $pdo->prepare('SELECT * FROM pendataan WHERE id = ? AND kelurahan_id = ?');
$stmt->execute([$id, $kel_id]);
$d = $stmt->fetch();

if (!$d) {
    flash_error('Data tidak ditemukan.');
    redirect('operator/op_data_daftar.php');
}

$stmt = $pdo->prepare('SELECT posisi, id FROM foto_rumah WHERE pendataan_id = ?');
$stmt->execute([$id]);
$foto_ada = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$mode = 'ubah';

$judul_halaman = 'Edit Data';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Edit Data: <?= e($d['nama_pemohon']) ?></h2>
    <?= flash_tampilkan() ?>
    <?php include __DIR__ . '/../includes/inc_form_pendataan.php'; ?>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>