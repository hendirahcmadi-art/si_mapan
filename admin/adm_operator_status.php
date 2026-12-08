<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';
require __DIR__ . '/../includes/inc_fungsi.php';
require __DIR__ . '/../includes/inc_csrf.php';
require __DIR__ . '/../includes/inc_auth.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/adm_operator_daftar.php');
}
csrf_verifikasi();

$id     = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!in_array($status, ['aktif', 'nonaktif'], true)) {
    flash_error('Status tidak valid.');
    redirect('admin/adm_operator_daftar.php');
}

$stmt = $pdo->prepare("SELECT id, nama, kelurahan_id FROM users WHERE id = ? AND role = 'operator'");
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    flash_error('Akun operator tidak ditemukan.');
    redirect('admin/adm_operator_daftar.php');
}

// Satu kelurahan hanya boleh punya satu operator aktif
if ($status === 'aktif') {
    $stmt = $pdo->prepare("SELECT nama FROM users
                           WHERE role = 'operator' AND status = 'aktif'
                             AND kelurahan_id = ? AND id <> ?");
    $stmt->execute([$u['kelurahan_id'], $id]);
    $lain = $stmt->fetchColumn();
    if ($lain !== false) {
        flash_error("Kelurahan ini sudah punya operator aktif ($lain). Nonaktifkan dulu akun tersebut.");
        redirect('admin/adm_operator_daftar.php');
    }
}

$pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $id]);
flash_sukses('Akun ' . $u['nama'] . ' sekarang ' . $status . '.');
redirect('admin/adm_operator_daftar.php');