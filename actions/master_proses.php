<?php
require_once '../config/database.php';
require_once '../models/MasterModel.php';

wajibRole(['owner']);
$master = new MasterModel($pdo);
$aksi   = $_POST['aksi'] ?? '';

function teksValid($str) {
    return preg_match('/[a-zA-Z]/', trim($str));
}
function angkaValid($val) {
    return is_numeric($val) && $val >= 0;
}

// --- PROSES HAPUS VIA BUTTON POST ---
if (in_array($aksi, ['hapus_service', 'hapus_lvl', 'hapus_material', 'hapus_formula', 'hapus_user'])) {
    if ($aksi === 'hapus_user' && (int)$_POST['id'] === (int)$_SESSION['user_id']) {
        header("Location: ../owner.php?pesan=tidak_bisa_menghapus_akun_sendiri");
        exit;
    }

    $mapTabel = [
        'hapus_service'  => 'services',
        'hapus_lvl'      => 'lvl_kotor',
        'hapus_material' => 'material',
        'hapus_formula'  => 'formula',
        'hapus_user'     => 'users'
    ];
    $sukses = $master->hapusData($mapTabel[$aksi], (int)$_POST['id']);
    $pesan  = $sukses ? 'data_berhasil_dihapus' : 'gagal_hapus_data_masih_terikat_transaksi';
    header("Location: ../owner.php?pesan=" . $pesan);
    exit;
}

// --- PROSES TAMBAH & EDIT ---
if ($aksi === 'tambah_service') {
    if (!teksValid($_POST['nama_layanan']) || !angkaValid($_POST['harga_dasar']) || !angkaValid($_POST['estimasi_hari'])) {
        header("Location: ../owner.php?pesan=input_service_tidak_valid"); exit;
    }
    $master->tambahService(trim($_POST['nama_layanan']), $_POST['harga_dasar'], (int)$_POST['estimasi_hari']);

} elseif ($aksi === 'edit_service') {
    if (!teksValid($_POST['nama_layanan']) || !angkaValid($_POST['harga_dasar']) || !angkaValid($_POST['estimasi_hari'])) {
        header("Location: ../owner.php?pesan=input_edit_service_tidak_valid"); exit;
    }
    $master->updateService((int)$_POST['id'], trim($_POST['nama_layanan']), $_POST['harga_dasar'], (int)$_POST['estimasi_hari']);

} elseif ($aksi === 'tambah_lvl') {
    if (!teksValid($_POST['nama_tingkat']) || !angkaValid($_POST['biaya_tambahan'])) {
        header("Location: ../owner.php?pesan=input_tingkat_kotor_tidak_valid"); exit;
    }
    $master->tambahLvlKotor(trim($_POST['nama_tingkat']), $_POST['biaya_tambahan'], trim($_POST['deskripsi']));

} elseif ($aksi === 'edit_lvl') {
    if (!teksValid($_POST['nama_tingkat']) || !angkaValid($_POST['biaya_tambahan'])) {
        header("Location: ../owner.php?pesan=input_edit_tingkat_tidak_valid"); exit;
    }
    $master->updateLvlKotor((int)$_POST['id'], trim($_POST['nama_tingkat']), $_POST['biaya_tambahan'], trim($_POST['deskripsi']));

} elseif ($aksi === 'tambah_material') {
    if (!teksValid($_POST['nama_bahan']) || !teksValid($_POST['satuan']) || !angkaValid($_POST['stok_awal']) || !angkaValid($_POST['stok_minimum'])) {
        header("Location: ../owner.php?pesan=input_material_tidak_valid"); exit;
    }
    $master->tambahMaterial(trim($_POST['nama_bahan']), $_POST['kategori'], $_POST['stok_awal'], trim($_POST['satuan']), $_POST['stok_minimum']);

} elseif ($aksi === 'edit_material') {
    if (!teksValid($_POST['nama_bahan']) || !teksValid($_POST['satuan']) || !angkaValid($_POST['stok_saat_ini']) || !angkaValid($_POST['stok_minimum'])) {
        header("Location: ../owner.php?pesan=input_edit_material_tidak_valid"); exit;
    }
    $master->updateMaterial((int)$_POST['id'], trim($_POST['nama_bahan']), $_POST['kategori'], $_POST['stok_saat_ini'], trim($_POST['satuan']), $_POST['stok_minimum']);

} elseif ($aksi === 'tambah_formula') {
    if (!angkaValid($_POST['service_id']) || !angkaValid($_POST['lvl_kotor_id']) || !angkaValid($_POST['material_id']) || !angkaValid($_POST['jumlah_takaran'])) {
        header("Location: ../owner.php?pesan=input_formula_tidak_valid"); exit;
    }
    $master->tambahFormula((int)$_POST['service_id'], (int)$_POST['lvl_kotor_id'], (int)$_POST['material_id'], $_POST['jumlah_takaran']);

} elseif ($aksi === 'edit_formula') {
    if (!angkaValid($_POST['service_id']) || !angkaValid($_POST['lvl_kotor_id']) || !angkaValid($_POST['material_id']) || !angkaValid($_POST['jumlah_takaran'])) {
        header("Location: ../owner.php?pesan=input_edit_formula_tidak_valid"); exit;
    }
    $master->updateFormula((int)$_POST['id'], (int)$_POST['service_id'], (int)$_POST['lvl_kotor_id'], (int)$_POST['material_id'], $_POST['jumlah_takaran']);
}

header("Location: ../owner.php?pesan=perubahan_berhasil_disimpan");
exit;