<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Lokal (nanti diganti kredensial InfinityFree saat upload)
$host   = "localhost"; 
$dbname = "sos_db";
$user   = "root";
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}

function wajibRole($roles = []) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $roles)) {
        header("Location: login.php?pesan=akses_ditolak");
        exit;
    }
}