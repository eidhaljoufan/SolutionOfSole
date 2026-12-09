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

    $merk       = trim($_POST['merk_sepatu']);
    $warna      = trim($_POST['warna']);
    $serviceId  = $_POST['service_id'];
    $lvlKotorId = $_POST['lvl_kotor_id'];

    $kodeResi = $orderModel->buatOrderCustomer($customer['id'], $merk, $warna, $serviceId, $lvlKotorId);

    if ($kodeResi) {
        header("Location: ../customer.php?pesan=booking_berhasil&resi=" . $kodeResi);
    } else {
        header("Location: ../customer.php?pesan=gagal_membuat_order");
    }

    header("Location: ../customer.php");
    
    exit;
}