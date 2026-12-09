<?php
    require_once 'config/database.php';
    require_once 'models/MasterModel.php';
    require_once 'models/OrderModel.php';

    wajibRole(['customer']);

    $editItemId = isset($_GET['edit_item']) ? (int)$_GET['edit_item'] : 0;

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
        <link rel="stylesheet" href="assets/style.css">
        <link rel="icon" type="image/webp" href="assets/logo-sos.webp">
    </head>

    <body>
        <div class="container">
            <div class="header-bar">
                <div class="brand-header">
                    <img src="assets/logo-sos.webp" alt="Logo SolutionOfSole" class="brand-logo-sm">
                    <div>
                        <h2>Halo, <?= htmlspecialchars($_SESSION['nama']); ?>!</h2>
                        <small>Dashboard Pemesanan & Pelacakan Sepatu — SolutionOfSole</small>
                    </div>
                </div>
                <div>
                    <a href="index.php">Cek Resi Publik</a> | 
                    <a href="actions/logout.php">Logout</a>
                </div>
            </div>

            <?php if (isset($_GET['pesan'])): ?>
                <p class="alert">
                    <strong>Info:</strong> <?= htmlspecialchars($_GET['pesan']); ?> 
                    <?= isset($_GET['resi']) ? '(Kode Resi: <strong>' . htmlspecialchars($_GET['resi']) . '</strong>)' : ''; ?>
                </p>
            <?php endif; ?>

            <hr>

            <!-- INFO METODE PEMBAYARAN & KONFIRMASI WA -->
            <div class="alert">
                <strong>Informasi Pembayaran & Konfirmasi:</strong><br>
                Silakan lakukan transfer sesuai total tagihan ke salah satu rekening/e-wallet berikut:<br>
                • <strong>Bank BCA:</strong> <code>2303270094</code> a.n. <strong>Jhodie Naufal Kertoprodjo</strong><br>
                • <strong>DANA / GoPay:</strong> <code>081283040695</code> a.n. <strong>Jhodie Naufal Kertoprodjo</strong><br><br>
                Setelah transfer, kirim bukti pembayaran via WhatsApp ke <strong>0812-8304-0695</strong> atau klik tombol <strong>Konfirmasi WA</strong> pada tabel pesanan di bawah.
            </div>

            <hr>

            <!-- FORM BOOKING ORDER -->
            <h3>Buat Pesanan Laundry Sepatu</h3>
            <form action="actions/order_proses.php" method="POST">
                <input type="hidden" name="aksi" value="booking_customer">
                
                <label>Merk & Tipe Sepatu:</label><br>
                <input type="text" name="merk_sepatu" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" placeholder="Contoh: Nike Air Force 1" required><br><br>

                <label>Warna Dominan:</label><br>
                <input type="text" name="warna" pattern="[A-Za-z\s]+" title="Hanya huruf dan spasi" placeholder="Contoh: Putih" required><br><br>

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
            <small>*Perubahan nama sepatu & layanan hanya dapat dilakukan maksimal 1x24 jam setelah pesanan dibuat dan sebelum divalidasi staff.</small>

            <?php foreach ($myOrders as $o): 
                $bisaEdit = ($o['umur_detik'] <= 86400 && $o['status_pengerjaan'] === 'Menunggu Validasi');
                if ($bisaEdit && $editItemId === (int)$o['item_id']): ?>
                    <form id="f_cust_<?= $o['item_id']; ?>" action="actions/order_proses.php" method="POST">
                        <input type="hidden" name="aksi" value="edit_customer_order">
                        <input type="hidden" name="order_id" value="<?= $o['order_id']; ?>">
                        <input type="hidden" name="item_id" value="<?= $o['item_id']; ?>">
                    </form>
            <?php endif; endforeach; ?>

            <table>
                <tr>
                    <th>Kode Resi</th>
                    <th>Sepatu & Warna</th>
                    <th>Layanan & Tingkat Kotor</th>
                    <th>Total Biaya</th>
                    <th>Estimasi Selesai</th>
                    <th>Status Pengerjaan</th>
                    <th>Pembayaran & Aksi</th>
                </tr>
                <?php if (empty($myOrders)): ?>
                    <tr><td colspan="7"><em>Belum ada riwayat pesanan.</em></td></tr>
                <?php else: ?>
                    <?php foreach ($myOrders as $o): 
                        $bisaEdit   = ($o['umur_detik'] <= 86400 && $o['status_pengerjaan'] === 'Menunggu Validasi');
                        $sedangEdit = ($bisaEdit && $editItemId === (int)$o['item_id']);
                        $fid        = "f_cust_" . $o['item_id'];

                        $teksWa = "Halo SolutionOfSole, saya " . $_SESSION['nama'] . " ingin konfirmasi pembayaran untuk:\n"
                                . "- Kode Resi: " . $o['kode_resi'] . "\n"
                                . "- Sepatu: " . $o['merk_sepatu'] . " (" . $o['warna'] . ")\n"
                                . "- Total: Rp " . number_format($o['total_harga'], 0, ',', '.') . "\n"
                                . "Berikut saya lampirkan bukti transfernya.";
                        $linkWa = "https://wa.me/6281283040695?text=" . urlencode($teksWa);
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($o['kode_resi']); ?></strong></td>
                        
                        <?php if ($sedangEdit): ?>
                            <td>
                                <input form="<?= $fid; ?>" type="text" name="merk_sepatu" value="<?= htmlspecialchars($o['merk_sepatu']); ?>" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" required><br>
                                <input form="<?= $fid; ?>" type="text" name="warna" value="<?= htmlspecialchars($o['warna']); ?>" pattern="[A-Za-z\s]+" title="Hanya huruf dan spasi" style="width: 110px;" required>
                            </td>
                            <td>
                                <select form="<?= $fid; ?>" name="service_id" required>
                                    <?php foreach ($services as $s): ?>
                                        <option value="<?= $s['id']; ?>" <?= ($s['id'] == $o['service_id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($s['nama_layanan']); ?> (Rp <?= number_format($s['harga_dasar'], 0, ',', '.'); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select><br>
                                <small>Tingkat Kotor: <?= htmlspecialchars($o['nama_tingkat']); ?></small>
                            </td>
                        <?php else: ?>
                            <td><?= htmlspecialchars($o['merk_sepatu']); ?> (<?= htmlspecialchars($o['warna']); ?>)</td>
                            <td><?= htmlspecialchars($o['nama_layanan']); ?> - <?= htmlspecialchars($o['nama_tingkat']); ?></td>
                        <?php endif; ?>

                        <td>Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?></td>
                        <td><?= $o['estimasi_selesai']; ?></td>
                        <td><strong><?= htmlspecialchars($o['status_pengerjaan']); ?></strong></td>
                        <td>
                            <strong><?= htmlspecialchars($o['status_bayar']); ?></strong><br>
                            <?php if ($sedangEdit): ?>
                                <button form="<?= $fid; ?>" type="submit" style="margin-top: 4px;">Simpan</button>
                                <a href="customer.php" class="btn btn-secondary" style="margin-top: 4px;">Batal</a>
                            <?php else: ?>
                                <?php if ($bisaEdit): ?>
                                    <a href="customer.php?edit_item=<?= $o['item_id']; ?>" class="btn btn-secondary" style="margin-top: 4px;">Edit</a>
                                <?php endif; ?>
                                <?php if ($o['status_bayar'] !== 'Lunas'): ?>
                                    <a href="<?= $linkWa; ?>" target="_blank" class="btn" style="margin-top: 4px;">Konfirmasi WA</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
    </body>
</html>