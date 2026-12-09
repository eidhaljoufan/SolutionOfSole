<?php
require_once '../config/database.php';
require_once '../models/OrderModel.php';

wajibRole(['customer']);
$orderModel = new OrderModel($pdo);
$aksi       = $_POST['aksi'] ?? '';

if ($aksi === 'booking_customer') {
    $customer = $orderModel->getCustomerByUserId($_SESSION['user_id']);
    
    if (!$customer) {
        header("Location: ../customer.php?pesan=profil_customer_tidak_ditemukan");
        exit;
    }

    $merk       = trim($_POST['merk_sepatu'] ?? '');
    $warna      = trim($_POST['warna'] ?? '');
    $serviceId  = (int)($_POST['service_id'] ?? 0);
    $lvlKotorId = (int)($_POST['lvl_kotor_id'] ?? 0);

    if (!preg_match('/[a-zA-Z]/', $merk) || !preg_match('/[a-zA-Z]/', $warna) || $serviceId <= 0 || $lvlKotorId <= 0) {
        header("Location: ../customer.php?pesan=input_booking_tidak_valid");
        exit;
    }

    $kodeResi = $orderModel->buatOrderCustomer($customer['id'], $merk, $warna, $serviceId, $lvlKotorId);

    if ($kodeResi) {
        header("Location: ../customer.php?pesan=booking_berhasil&resi=" . $kodeResi);
    } else {
        header("Location: ../customer.php?pesan=gagal_membuat_order");
    }
    exit;

} elseif ($aksi === 'edit_customer_order') {
    $customer = $orderModel->getCustomerByUserId($_SESSION['user_id']);
    $merk     = trim($_POST['merk_sepatu'] ?? '');
    $warna    = trim($_POST['warna'] ?? '');

    if (!$customer || !preg_match('/[a-zA-Z]/', $merk) || !preg_match('/[a-zA-Z]/', $warna)) {
        header("Location: ../customer.php?pesan=input_edit_tidak_valid");
        exit;
    }

    $sukses = $orderModel->updateOrderCustomer(
        $customer['id'],
        (int)$_POST['order_id'],
        (int)$_POST['item_id'],
        $merk,
        $warna,
        (int)$_POST['service_id']
    );

    $msg = $sukses ? 'pesanan_berhasil_diperbarui' : 'gagal_edit_batas_waktu_1_hari_habis_atau_sudah_diproses';
    header("Location: ../customer.php?pesan=" . $msg);
    exit;
}

header("Location: ../customer.php");
exit;