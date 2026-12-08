<?php
require_once '../config/database.php';
require_once '../models/MasterModel.php';

wajibRole(['owner']); // Hanya Owner yang bisa/boleh ubah master data
$master = new MasterModel($pdo);
$aksi   = $_POST['aksi'] ?? '';

if ($aksi === 'tambah_service') {
    $master->tambahService($_POST['nama_layanan'], $_POST['harga_dasar'], $_POST['estimasi_hari']);
} elseif ($aksi === 'tambah_lvl') {
    $master->tambahLvlKotor($_POST['nama_tingkat'], $_POST['biaya_tambahan'], $_POST['deskripsi']);
} elseif ($aksi === 'tambah_material') {
    $master->tambahMaterial($_POST['nama_bahan'], $_POST['kategori'], $_POST['stok_awal'], $_POST['satuan'], $_POST['stok_minimum']);
} elseif ($aksi === 'tambah_formula') {
    $master->tambahFormula($_POST['service_id'], $_POST['lvl_kotor_id'], $_POST['material_id'], $_POST['jumlah_takaran']);
}

header("Location: ../owner.php?pesan=data_tersimpan");
exit;