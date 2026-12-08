<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';
require __DIR__ . '/../includes/inc_upload.php';

wajib_operator();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('operator/op_data_daftar.php');
}
csrf_verifikasi();

$kel_id = kelurahan_id_sesi();
$id     = (int)($_POST['id'] ?? 0);

// Hanya bisa menghapus data milik kelurahan sendiri
$stmt = $pdo->prepare('DELETE FROM pendataan WHERE id = ? AND kelurahan_id = ?');
$stmt->execute([$id, $kel_id]);

if ($stmt->rowCount() > 0) {
    hapus_folder_data($kel_id, $id);   // tabel foto_rumah terhapus otomatis (CASCADE)
    flash_sukses('Data berhasil dihapus.');
} else {
    flash_error('Data tidak ditemukan.');
}

redirect('operator/op_data_daftar.php');