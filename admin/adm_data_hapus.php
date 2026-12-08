<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';
require __DIR__ . '/../includes/inc_upload.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/adm_data_daftar.php');
}
csrf_verifikasi();

$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT kelurahan_id FROM pendataan WHERE id = ?');
$stmt->execute([$id]);
$kel_id = $stmt->fetchColumn();

if ($kel_id === false) {
    flash_error('Data tidak ditemukan.');
} else {
    $pdo->prepare('DELETE FROM pendataan WHERE id = ?')->execute([$id]);
    hapus_folder_data((int)$kel_id, $id);   // tabel foto_rumah terhapus otomatis (CASCADE)
    flash_sukses('Data berhasil dihapus.');
}

redirect('admin/adm_data_daftar.php');