<?php
$db_host = 'localhost';
$db_nama = 'simapan';
$db_user = 'root';   // default XAMPP
$db_pass = '';       // default XAMPP kosong. Ganti di server asli!

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_nama;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    if (defined('MODE_DEBUG') && MODE_DEBUG) {
        exit('Koneksi database gagal: ' . $ex->getMessage());
    }
    exit('Terjadi gangguan pada sistem. Coba lagi nanti.');
}