<?php
// Menyimpan satu foto. Mengembalikan ['ok'=>bool, 'nama'=>..., 'pesan'=>...]
function simpan_foto(array $file, $kelurahan_id, $data_id, $posisi) {
    $gagal = function ($pesan) { return ['ok' => false, 'pesan' => $pesan]; };

    if (!isset($file['error']) || is_array($file['error'])) {
        return $gagal('Berkas tidak valid.');
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return $gagal("Foto $posisi terlalu besar.");
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return $gagal("Foto $posisi gagal diunggah (kode {$file['error']}).");
    }
    if ($file['size'] > FOTO_MAKS_BYTE) {
        return $gagal("Foto $posisi lebih dari " . (FOTO_MAKS_BYTE / 1048576) . " MB.");
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return $gagal('Berkas unggahan tidak sah.');
    }

    // Cek isi file yang sebenarnya, bukan nama atau ekstensi dari pengguna
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $peta  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($peta[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return $gagal("Foto $posisi harus berformat JPG, PNG, atau WEBP.");
    }

    $folder = UPLOAD_PATH . "/kel_{$kelurahan_id}/data_{$data_id}";
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return $gagal('Folder penyimpanan foto tidak bisa dibuat.');
    }

    // Hapus foto lama di posisi yang sama (bisa beda ekstensi)
    foreach (glob("$folder/foto_{$data_id}_{$posisi}.*") ?: [] as $lama) {
        @unlink($lama);
    }

    $nama = "foto_{$data_id}_{$posisi}." . $peta[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$folder/$nama")) {
        return $gagal("Foto $posisi gagal disimpan di server.");
    }

    return ['ok' => true, 'nama' => $nama];
}

// Hapus seluruh foto satu data beserta foldernya
function hapus_folder_data($kelurahan_id, $data_id) {
    $folder = UPLOAD_PATH . "/kel_{$kelurahan_id}/data_{$data_id}";
    if (!is_dir($folder)) return;
    foreach (glob("$folder/*") ?: [] as $f) {
        if (is_file($f)) @unlink($f);
    }
    @rmdir($folder);
}