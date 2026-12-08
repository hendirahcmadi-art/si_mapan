<?php
// Tampilkan error hanya saat pengembangan. Ubah ke false saat sudah online.
define('MODE_DEBUG', true);

if (MODE_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Zona waktu Karimun (WIB)
date_default_timezone_set('Asia/Jakarta');

// Identitas aplikasi
define('APP_NAMA',  'SI MAPAN');
define('APP_DESKRIPSI', 'Pendataan Rumah Tidak Layak Huni Kabupaten Karimun');

// Alamat dasar aplikasi, tanpa garis miring di akhir.
// Sesuaikan dengan nama folder proyek kamu di htdocs.
define('BASE_URL', 'http://localhost/simapan');

// Lokasi folder di server
define('ROOT_PATH',   dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/rumah');
define('UPLOAD_URL',  BASE_URL . '/uploads/rumah');

// Batas foto
define('FOTO_MAKS_BYTE', 5 * 1024 * 1024);                 // 5 MB per foto
define('FOTO_TIPE_MIME', ['image/jpeg', 'image/png', 'image/webp']);
define('FOTO_EKSTENSI',  ['jpg', 'jpeg', 'png', 'webp']);

// Jumlah data per halaman pada daftar
define('PER_HALAMAN', 20);

// Sesi
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('SIMAPANSESS');
    session_start();
}