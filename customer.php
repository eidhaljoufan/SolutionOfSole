<?php
require_once 'config/database.php';
require_once 'models/MasterModel.php';
require_once 'models/OrderModel.php';

wajibRole(['customer']);

$master     = new MasterModel($pdo);
$orderModel = new OrderModel($pdo);

$customer  = $orderModel->getCustomerByUserId($_SESSION['user_id']);
$services  = $master->getServices();
$levels    = $master->getLvlKotor();
$myOrders  = $customer ? $orderModel->getOrdersByCustomer($customer['id']) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Customer - SolutionOfSole</title>
</head>
<body>
    <h2>Halo, <?= htmlspecialchars($_SESSION['nama']); ?>!</h2>
    <p><a href="index.php">Halaman Utama / Cek Resi</a> | <a href="actions/logout.php">Logout</a></p>

    <?php if (isset($_GET['pesan'])): ?>
        <p><strong>Info:</strong> <?= htmlspecialchars($_GET['pesan']); ?> 
        <?= isset($_GET['resi']) ? '(Kode Resi: <strong>' . htmlspecialchars($_GET['resi']) . '</strong>)' : ''; ?></p>
    <?php endif; ?>

    <hr>

    <!-- FORM BOOKING ORDER -->
    <h3>Buat Pesanan Laundry Sepatu</h3>
    <form action="actions/order_proses.php" method="POST">
        <input type="hidden" name="aksi" value="booking_customer">
        
        <label>Merk & Tipe Sepatu:</label><br>
        <input type="text" name="merk_sepatu" placeholder="Contoh: Nike Air Force 1" required><br><br>

        <label>Warna Dominan:</label><br>
        <input type="text" name="warna" placeholder="Contoh: Putih" required><br><br>

        <label>Pilih Layanan:</label><br>
        <select name="service_id" required>
            <option value="">-- Pilih Layanan --</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= $s['id']; ?>">
                    <?= htmlspecialchars($s['nama_layanan']); ?> - Rp <?= number_format($s['harga_dasar'], 0, ',', '.'); ?> (<?= $s['estimasi_hari']; ?> Hari)
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Perkiraan Tingkat Kekotoran:</label><br>
        <select name="lvl_kotor_id" required>
            <option value="">-- Pilih Tingkat Kotor --</option>
            <?php foreach ($levels as $l): ?>
                <option value="<?= $l['id']; ?>">
                    <?= htmlspecialchars($l['nama_tingkat']); ?> (+Rp <?= number_format($l['biaya_tambahan'], 0, ',', '.'); ?>)
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <button type="submit">Pesan Sekarang</button>
    </form>

    <hr>

    <!-- RIWAYAT & TRACKING SEPATU CUSTOMER -->
    <h3>Riwayat & Progres Sepatu Saya</h3>
    <table border="1" cellpadding="6">
        <tr>
            <th>Kode Resi</th>
            <th>Sepatu</th>
            <th>Layanan & Tingkat Kotor</th>
            <th>Total Biaya</th>
            <th>Estimasi Selesai</th>
            <th>Status Pengerjaan</th>
        </tr>
        <?php foreach ($myOrders as $o): ?>
        <tr>
            <td><strong><?= htmlspecialchars($o['kode_resi']); ?></strong></td>
            <td><?= htmlspecialchars($o['merk_sepatu']); ?> (<?= htmlspecialchars($o['warna']); ?>)</td>
            <td><?= htmlspecialchars($o['nama_layanan']); ?> - <?= htmlspecialchars($o['nama_tingkat']); ?></td>
            <td>Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?></td>
            <td><?= $o['estimasi_selesai']; ?></td>
            <td><strong><?= htmlspecialchars($o['status_pengerjaan']); ?></strong></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>