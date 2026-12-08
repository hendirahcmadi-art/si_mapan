<?php
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

// ---------- Pesan flash ----------
function flash_sukses($pesan) { $_SESSION['flash_pesan'] = $pesan; }
function flash_error($pesan)  { $_SESSION['flash_error'] = $pesan; }

function flash_tampilkan() {
    $html = '';
    if (!empty($_SESSION['flash_pesan'])) {
        $html .= '<div class="alert alert-sukses">' . e($_SESSION['flash_pesan']) . '</div>';
    }
    if (!empty($_SESSION['flash_error'])) {
        $html .= '<div class="alert alert-error">' . e($_SESSION['flash_error']) . '</div>';
    }
    unset($_SESSION['flash_pesan'], $_SESSION['flash_error']);
    return $html;
}

// ---------- Tanggal ----------
function tanggal_indo($waktu) {
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($waktu);
    if (!$t) return '-';
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y, H:i', $t);
}

// ---------- Pilihan form (kunci = nilai ENUM di database) ----------
function opsi_status_tanah() {
    return ['milik_sendiri'=>'Milik sendiri', 'tanah_adat'=>'Tanah adat',
            'sewa'=>'Sewa', 'menumpang'=>'Menumpang'];
}
function opsi_kondisi_atap() {
    return ['baik'=>'Baik', 'rusak_ringan'=>'Rusak ringan', 'rusak_berat'=>'Rusak berat'];
}
function opsi_kondisi_dinding() {
    return ['tembok_layak'=>'Tembok layak',
            'papan_semi_permanen'=>'Papan semi permanen',
            'papan_rusak_belum_diplester'=>'Papan rusak / belum diplester',
            'lainnya'=>'Lainnya'];
}
function opsi_kondisi_lantai() {
    return ['semen'=>'Semen', 'keramik'=>'Keramik', 'lainnya'=>'Lainnya'];
}
function opsi_jenis_kelamin() {
    return ['L'=>'Laki-laki', 'P'=>'Perempuan'];
}
function opsi_posisi_foto() {
    return ['depan'=>'Tampak depan', 'belakang'=>'Tampak belakang',
            'kanan'=>'Samping kanan', 'kiri'=>'Samping kiri', 'dalam'=>'Tampak dalam'];
}

function label_opsi($daftar, $kunci) {
    return $daftar[$kunci] ?? '-';
}

function opsi_html($daftar, $terpilih = '') {
    $out = '';
    foreach ($daftar as $nilai => $teks) {
        $sel = ((string)$nilai === (string)$terpilih) ? ' selected' : '';
        $out .= '<option value="' . e($nilai) . '"' . $sel . '>' . e($teks) . '</option>';
    }
    return $out;
}

// ---------- Info wilayah (nama kelurahan & kecamatan) ----------
function info_wilayah($pdo, $kelurahan_id) {
    $stmt = $pdo->prepare('SELECT kel.nama AS kelurahan, kec.nama AS kecamatan
                           FROM kelurahan kel
                           JOIN kecamatan kec ON kec.id = kel.kecamatan_id
                           WHERE kel.id = ?');
    $stmt->execute([$kelurahan_id]);
    return $stmt->fetch() ?: ['kelurahan' => '-', 'kecamatan' => '-'];
}