<?php
require_once '../config/database.php';
require_once '../models/AuthModel.php';

$auth = new AuthModel($pdo);
$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'login_customer') {
    $user = $auth->login(trim($_POST['username']));
    if ($user && password_verify($_POST['password'], $user['password']) && $user['role'] === 'customer') {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];
        header("Location: ../customer.php");
    } else {
        header("Location: ../login.php?pesan=username atau password salah!!!");
    }
    exit;
}

if ($aksi === 'login_internal') {
    $user = $auth->login(trim($_POST['username']));
    if ($user && password_verify($_POST['password'], $user['password']) && in_array($user['role'], ['staff', 'owner'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];
        header("Location: ../" . $user['role'] . ".php");
    } else {
        header("Location: ../admin/index.php?pesan=akses internal gagal!");
    }
    exit;
}

if ($aksi === 'register') {
    $sukses = $auth->registerCustomer(
        trim($_POST['nama']),
        trim($_POST['username']),
        $_POST['password'],
        trim($_POST['no_hp']),
        trim($_POST['alamat'])
    );
    $msg = $sukses ? 'register berhasil, silahkan login!' : 'username sudah dipakai';
    header("Location: ../login.php?pesan=" . $msg);
    exit;
}