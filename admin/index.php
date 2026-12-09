<?php
require_once '../config/database.php';

if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['staff', 'owner'])) {
    header("Location: ../" . $_SESSION['role'] . ".php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Portal Internal - SolutionOfSole</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="icon" type="image/webp" href="../assets/logo-sos.webp">
</head>
<body>
<div class="container">
    <h2>Login Internal (Staff & Owner)</h2>
    <p><a href="../index.php">&larr; Kembali ke Web Publik</a></p>

    <?php if (isset($_GET['pesan'])): ?>
        <p class="alert"><strong>Info:</strong> <?= htmlspecialchars($_GET['pesan']); ?></p>
    <?php endif; ?>

    <form action="../actions/login_proses.php" method="POST">
        <input type="hidden" name="aksi" value="login_internal">
        <label>Username Staff / Owner:</label><br>
        <input type="text" name="username" required><br><br>
        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>
        <button type="submit">Masuk Sistem</button>
    </form>
</div>
</body>
</html>