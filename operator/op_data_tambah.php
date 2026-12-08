<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_operator();

$mode     = 'tambah';
$d        = [];
$foto_ada = [];

$judul_halaman = 'Tambah Data';
include __DIR__ . '/../includes/inc_header.php';
include __DIR__ . '/../includes/inc_sidebar.php';
?>
<main class="konten">
    <h2>Tambah Data Rumah</h2>
    <?= flash_tampilkan() ?>
    <?php include __DIR__ . '/../includes/inc_form_pendataan.php'; ?>
</main>
<?php include __DIR__ . '/../includes/inc_footer.php'; ?>