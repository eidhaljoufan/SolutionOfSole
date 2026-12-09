<?php
require_once 'config/database.php';

if (isset($_SESSION['role'])) {
    header("Location: " . $_SESSION['role'] . ".php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Login Customer - SolutionOfSole</title>
        <link rel="stylesheet" href="assets/style.css">
        <link rel="icon" type="image/webp" href="assets/logo-sos.webp">
    </head>

    <body>
        <div class="container">
            <h2>Login Pelanggan - SolutionOfSole</h2>
            <p><a href="index.php">&larr; Kembali ke Halaman Utama</a></p>

            <?php if (isset($_GET['pesan'])): ?>
                <p class="alert"><strong>Info:</strong> <?= htmlspecialchars($_GET['pesan']); ?></p>
            <?php endif; ?>

            <form action="actions/login_proses.php" method="POST">
                <input type="hidden" name="aksi" value="login_customer">
                <label>Username:</label><br>
                <input type="text" name="username" required><br><br>
                <label>Password:</label><br>
                <input type="password" name="password" required><br><br>
                <button type="submit">Login</button>
            </form>

            <hr>

            <h3>Belum punya akun? Daftar Customer</h3>
            <form action="actions/login_proses.php" method="POST">
                <input type="hidden" name="aksi" value="register">
                <label>Nama Lengkap:</label><br>
                <input type="text" name="nama" required><br><br>
                <label>No. HP / WhatsApp:</label><br>
                <input type="text" name="no_hp" required><br><br>
                <label>Alamat:</label><br>
                <textarea name="alamat" required></textarea><br><br>
                <label>Username:</label><br>
                <input type="text" name="username" required><br><br>
                <label>Password:</label><br>
                <input type="password" name="password" required><br><br>
                <button type="submit">Daftar Sekarang</button>
            </form>
        </div>
    </body>
</html>