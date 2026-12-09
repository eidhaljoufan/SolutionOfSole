<?php
require_once 'config/database.php';
require_once 'models/MasterModel.php';
require_once 'models/OrderModel.php';

wajibRole(['staff', 'owner']);

$master     = new MasterModel($pdo);
$orderModel = new OrderModel($pdo);

$orders    = $orderModel->getAllOrdersForStaff();
$levels    = $master->getLvlKotor();
$materials = $master->getMaterials();
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Operasional Staff - SolutionOfSole</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>

    <body>
        <div class="container">
            <h2>Panel Operasional Staff - <?= htmlspecialchars($_SESSION['nama']); ?></h2>
            <p>
                <?php if ($_SESSION['role'] === 'owner'): ?>
                    <a href="owner.php">← Dashboard Owner</a> | 
                <?php endif; ?>
                <a href="index.php">Web Publik</a> | 
                <a href="actions/logout.php">Logout</a>
            </p>

            <?php if (isset($_GET['pesan'])): ?>
                <p class="alert"><strong>Info:</strong> <?= htmlspecialchars($_GET['pesan']); ?></p>
            <?php endif; ?>

            <hr>

            <h3>1. Antrean Order & Update Service Tracker</h3>
            <table>
                <tr>
                    <th>Resi & Pelanggan</th>
                    <th>Sepatu & Layanan</th>
                    <th>Status & Bayar</th>
                    <th>Tindakan Staff</th>
                </tr>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($o['kode_resi']); ?></strong><br>
                        <?= htmlspecialchars($o['nama_pelanggan']); ?> (<?= htmlspecialchars($o['no_hp']); ?>)
                    </td>
                    <td>
                        <?= htmlspecialchars($o['merk_sepatu']); ?> (<?= htmlspecialchars($o['warna']); ?>)<br>
                        Layanan: <strong><?= htmlspecialchars($o['nama_layanan']); ?></strong><br>
                        Tingkat Kotor: <?= htmlspecialchars($o['nama_tingkat']); ?>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($o['status_pengerjaan']); ?></strong><br>
                        <small>Bayar: <?= htmlspecialchars($o['status_bayar']); ?></small>
                    </td>
                    <td>
                        <?php if ($o['status_pengerjaan'] === 'Menunggu Validasi'): ?>
                            <form action="actions/staff_proses.php" method="POST">
                                <input type="hidden" name="aksi" value="validasi_order">
                                <input type="hidden" name="order_id" value="<?= $o['order_id']; ?>">
                                <input type="hidden" name="item_id" value="<?= $o['item_id']; ?>">
                                <input type="hidden" name="service_id" value="<?= $o['service_id']; ?>">
                                
                                <label>Cek Kotor Fisik:</label>
                                <select name="lvl_kotor_id">
                                    <?php foreach ($levels as $l): ?>
                                        <option value="<?= $l['id']; ?>" <?= ($l['id'] == $o['lvl_kotor_id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($l['nama_tingkat']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Validasi & Potong Stok</button>
                            </form>
                        <?php else: ?>
                            <form action="actions/staff_proses.php" method="POST">
                                <input type="hidden" name="aksi" value="update_tracker">
                                <input type="hidden" name="order_id" value="<?= $o['order_id']; ?>">
                                <input type="hidden" name="item_id" value="<?= $o['item_id']; ?>">
                                
                                <select name="status_pengerjaan">
                                    <?php foreach (['Antrean Cuci', 'Proses Cuci', 'Pengeringan', 'Quality Control', 'Selesai'] as $st): ?>
                                        <option value="<?= $st; ?>" <?= ($st === $o['status_pengerjaan']) ? 'selected' : ''; ?>><?= $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="status_bayar">
                                    <option value="Belum Lunas" <?= ($o['status_bayar'] === 'Belum Lunas') ? 'selected' : ''; ?>>Belum Lunas</option>
                                    <option value="Lunas" <?= ($o['status_bayar'] === 'Lunas') ? 'selected' : ''; ?>>Lunas</option>
                                </select><br>
                                <input type="text" name="catatan" placeholder="Catatan progres (opsional)">
                                <button type="submit">Update</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <hr>

            <h3>2. Monitoring Stok & Restock Masuk</h3>
            <form action="actions/staff_proses.php" method="POST">
                <input type="hidden" name="aksi" value="restock">
                <select name="material_id" required>
                    <option value="">-- Pilih Bahan/Alat --</option>
                    <?php foreach ($materials as $m): ?>
                        <option value="<?= $m['id']; ?>"><?= htmlspecialchars($m['nama_bahan']); ?> (Sisa: <?= $m['stok_saat_ini'] . ' ' . $m['satuan']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="number" step="0.01" name="jumlah" placeholder="Jumlah Masuk" required>
                <input type="text" name="keterangan" placeholder="Keterangan restock" required>
                <button type="submit">Tambah Stok</button>
            </form>

            <table>
                <tr><th>Bahan / Alat</th><th>Kategori</th><th>Stok Saat Ini</th><th>Batas Min.</th><th>Kondisi</th></tr>
                <?php foreach ($materials as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['nama_bahan']); ?></td>
                    <td><?= $m['kategori']; ?></td>
                    <td><strong><?= $m['stok_saat_ini'] . ' ' . $m['satuan']; ?></strong></td>
                    <td><?= $m['stok_minimum'] . ' ' . $m['satuan']; ?></td>
                    <td><?= ($m['stok_saat_ini'] <= $m['stok_minimum']) ? '<strong>STOK MENIPIS!</strong>' : 'Aman'; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </body>
</html>