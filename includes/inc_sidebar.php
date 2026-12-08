<?php
$halaman_aktif = basename($_SERVER['SCRIPT_NAME']);

function menu_item($file, $folder, $teks, $aktif) {
    $kelas = ($aktif === $file) ? ' class="aktif"' : '';
    return '<li><a' . $kelas . ' href="' . BASE_URL . '/' . $folder . '/' . $file . '">'
         . e($teks) . '</a></li>';
}
?>
<aside class="sidebar">
    <?php if (($_SESSION['role'] ?? '') === 'operator'): ?>
        <?php $w = info_wilayah($pdo, kelurahan_id_sesi()); ?>
        <div class="info-wilayah">
            <strong><?= e($w['kelurahan']) ?></strong><br>
            <small><?= e($w['kecamatan']) ?></small>
        </div>
        <ul>
            <?= menu_item('op_dashboard.php',   'operator', 'Dashboard',    $halaman_aktif) ?>
            <?= menu_item('op_data_daftar.php', 'operator', 'Data Rumah',   $halaman_aktif) ?>
            <?= menu_item('op_data_tambah.php', 'operator', 'Tambah Data',  $halaman_aktif) ?>
            <?= menu_item('op_profil.php',      'operator', 'Profil Akun',  $halaman_aktif) ?>
        </ul>
    <?php else: ?>
        <ul>
            <?= menu_item('adm_dashboard.php',         'admin', 'Dashboard',       $halaman_aktif) ?>
            <?= menu_item('adm_data_daftar.php',       'admin', 'Semua Data',      $halaman_aktif) ?>
            <?= menu_item('adm_operator_daftar.php',   'admin', 'Akun Operator',   $halaman_aktif) ?>
            <?= menu_item('adm_wilayah_kecamatan.php', 'admin', 'Data Kecamatan',  $halaman_aktif) ?>
            <?= menu_item('adm_wilayah_kelurahan.php', 'admin', 'Data Kelurahan',  $halaman_aktif) ?>
            <?= menu_item('adm_peta.php',              'admin', 'Peta Sebaran',    $halaman_aktif) ?>
            <?= menu_item('adm_export.php',            'admin', 'Ekspor Data',     $halaman_aktif) ?>
        </ul>
    <?php endif; ?>
</aside>