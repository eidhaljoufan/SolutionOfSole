<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

$host     = 'sql205.infinityfree.com';
$port     = '3306';
$dbname   = 'if0_43642515_XXX'; // Ganti XXX sesuai nama database di panel InfinityFree
$username = 'if0_43642515';
$password = 'S0lut1on0fS0le';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Sinkronkan jam MySQL ke WIB (+07:00) agar batas edit 24 jam akurat
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function wajibRole($roles = []) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $roles)) {
        header("Location: /login.php?pesan=akses_ditolak");
        exit;
    }
}