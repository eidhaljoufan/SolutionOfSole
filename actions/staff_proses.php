<?php
require_once '../config/database.php';
require_once '../models/OrderModel.php';

wajibRole(['staff', 'owner']);
$orderModel = new OrderModel($pdo);
$aksi       = $_POST['aksi'] ?? '';

if ($aksi === 'validasi_order') {
    $hasil = $orderModel->validasiDanPotongStok(
        $_POST['order_id'],
        $_POST['item_id'],
        $_POST['service_id'],
        $_POST['lvl_kotor_id'],
        $_SESSION['user_id']
    );
    header("Location: ../staff.php?pesan=" . urlencode($hasil['pesan']));
    exit;
}

if ($aksi === 'update_tracker') {
    $orderModel->updateProgresTracker(
        $_POST['order_id'],
        $_POST['item_id'],
        $_POST['status_pengerjaan'],
        $_POST['status_bayar'],
        trim($_POST['catatan']),
        $_SESSION['user_id']
    );
    header("Location: ../staff.php?pesan=" . urlencode("Status tracker & pembayaran diperbarui!"));
    exit;
}

if ($aksi === 'restock') {
    $orderModel->restockMaterial(
        $_POST['material_id'],
        $_POST['jumlah'],
        trim($_POST['keterangan'])
    );
    header("Location: ../staff.php?pesan=" . urlencode("Stok bahan berhasil ditambahkan!"));
    exit;
}

header("Location: ../staff.php");
exit;