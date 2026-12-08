<?php
require __DIR__ . '/../config/config_app.php';
require __DIR__ . '/../config/config_database.php';

session_write_close();
header('Content-Type: application/json; charset=utf-8');

$kec  = (int)($_GET['kecamatan_id'] ?? 0);
$stmt = $pdo->prepare('SELECT id, nama FROM kelurahan WHERE kecamatan_id = ? ORDER BY nama');
$stmt->execute([$kec]);

$out = [];
foreach ($stmt as $r) {
    $out[] = ['id' => (int)$r['id'], 'nama' => $r['nama']];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);