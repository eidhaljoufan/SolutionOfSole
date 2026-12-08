<?php
session_start();

$host = "aws-0-ap-southeast-1.pooler.supabase.com"; // sesuaikan
$port = "6543";
$dbname = "postgres";
$user = "postgres.xxxxxxx"; // sesuaikan
$pass = "PASSWORD_SUPABASE_LU";

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

function wajibRole($roles = []) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $roles)) {
        header("Location: login.php?pesan=akses_ditolak");
        exit;
    }
}