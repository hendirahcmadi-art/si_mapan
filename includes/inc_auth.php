<?php
require_once __DIR__ . '/inc_fungsi.php';

// Wajib login. Status & role dicek ulang ke database di setiap halaman,
// jadi akun yang dinonaktifkan admin langsung tidak bisa dipakai.
function wajib_login() {
    global $pdo;

    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }

    $stmt = $pdo->prepare('SELECT role, kelurahan_id, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();

    if (!$u || $u['status'] !== 'aktif') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    $_SESSION['role']         = $u['role'];
    $_SESSION['kelurahan_id'] = $u['kelurahan_id'];
}

function tolak_akses() {
    http_response_code(403);
    exit('Akses ditolak. Kamu tidak berhak membuka halaman ini.');
}

function wajib_admin() {
    wajib_login();
    if ($_SESSION['role'] !== 'admin') {
        tolak_akses();
    }
}

function wajib_operator() {
    wajib_login();
    if ($_SESSION['role'] !== 'operator' || empty($_SESSION['kelurahan_id'])) {
        tolak_akses();
    }
}

// ID kelurahan operator. SELALU diambil dari sesi, tidak pernah dari form atau URL.
function kelurahan_id_sesi() {
    return (int)($_SESSION['kelurahan_id'] ?? 0);
}