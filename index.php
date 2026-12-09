<?php
require_once 'config/database.php';
require_once 'models/MasterModel.php';

$master   = new MasterModel($pdo);
$services = $master->getServices();
$levels   = $master->getLvlKotor();

// Logika Cek Resi Publik (jika form GET disubmit)
$hasilOrder = null;
$riwayatLog = [];
if (!empty($_GET['resi'])) {
    $kodeResi = trim($_GET['resi']);
    $stmt = $pdo->prepare("
        SELECT o.kode_resi, o.tanggal_masuk, o.estimasi_selesai, o.total_harga, o.status_bayar,
               oi.id AS item_id, oi.merk_sepatu, oi.warna, oi.status_pengerjaan,
               s.nama_layanan, l.nama_tingkat
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN services s ON oi.service_id = s.id
        JOIN lvl_kotor l ON oi.lvl_kotor_id = l.id
        WHERE o.kode_resi = ?
    ");
    $stmt->execute([$kodeResi]);
    $hasilOrder = $stmt->fetch();

    if ($hasilOrder) {
        $stmtLog = $pdo->prepare("
            SELECT status, catatan, waktu_update 
            FROM tracking_logs 
            WHERE order_item_id = ? 
            ORDER BY waktu_update DESC
        ");
        $stmtLog->execute([$hasilOrder['item_id']]);
        $riwayatLog = $stmtLog->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Solution Of Sole - Laundry Sepatu & Service Tracker</title>
        <link rel="stylesheet" href="assets/style.css">
        <link rel="icon" type="image/webp" href="assets/logo-sos.webp">
    </head>
    <body>
        <div class="container">
            <h1>Solution Of Sole</h1>
            <p>Spesialis Perawatan & Cuci Sepatu Profesional</p>

            <!-- NAVIGASI DINAMIS -->
            <p>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer'): ?>
                    <a href="customer.php"><strong>Dashboard Saya (<?= htmlspecialchars($_SESSION['nama']); ?>)</strong></a> | 
                    <a href="actions/logout.php">Logout</a>
                <?php elseif (isset($_SESSION['role']) && in_array($_SESSION['role'], ['staff', 'owner'])): ?>
                    <a href="<?= $_SESSION['role']; ?>.php"><strong>Ke Panel <?= ucfirst($_SESSION['role']); ?></strong></a> | 
                    <a href="actions/logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php"><strong>Pesan Jasa Sekarang (Login / Daftar Customer)</strong></a>
                <?php endif; ?>
            </p>

            <hr>

            <!-- 1. LIVE SERVICE TRACKER (Tanpa login) -->
            <h3>Lacak Progres Sepatu (Service Tracker)</h3>
            <form action="index.php" method="GET">
                <input type="text" style="width: 200px;" name="resi" placeholder="masukkan resi (mis: SOS-...)" value="<?= htmlspecialchars($_GET['resi'] ?? ''); ?>" required>
                <button type="submit">Lacak Progres</button>
            </form>

            <?php if (!empty($_GET['resi'])): ?>
                <br>
                <?php if ($hasilOrder): ?>
                    <div class="alert">
                        <p>
                            <strong>Kode Resi:</strong> <?= htmlspecialchars($hasilOrder['kode_resi']); ?><br>
                            <strong>Sepatu:</strong> <?= htmlspecialchars($hasilOrder['merk_sepatu']); ?> (<?= htmlspecialchars($hasilOrder['warna']); ?>)<br>
                            <strong>Layanan:</strong> <?= htmlspecialchars($hasilOrder['nama_layanan']); ?> — Tingkat Kotor: <?= htmlspecialchars($hasilOrder['nama_tingkat']); ?><br>
                            <strong>Estimasi Selesai:</strong> <?= $hasilOrder['estimasi_selesai']; ?> | 
                            <strong>Total Biaya:</strong> Rp <?= number_format($hasilOrder['total_harga'], 0, ',', '.'); ?> (<?= $hasilOrder['status_bayar']; ?>)<br>
                            <strong>Status Terkini:</strong> <u><?= htmlspecialchars($hasilOrder['status_pengerjaan']); ?></u>
                        </p>

                        <strong>Riwayat Tahapan Pengerjaan:</strong>
                        <table>
                            <tr>
                                <th>Waktu</th>
                                <th>Status</th>
                                <th>Catatan</th>
                            </tr>
                            <?php foreach ($riwayatLog as $log): ?>
                            <tr>
                                <td><?= $log['waktu_update']; ?></td>
                                <td><strong><?= htmlspecialchars($log['status']); ?></strong></td>
                                <td><?= htmlspecialchars($log['catatan'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="alert"><em>Kode resi <strong><?= htmlspecialchars($_GET['resi']); ?></strong> tidak ditemukan.</em></p>
                <?php endif; ?>
            <?php endif; ?>

            <hr>

            <!-- 2. KATALOG LAYANAN & TARIF PATEN -->
            <h3>Daftar Layanan & Price List</h3>
            <table>
                <tr>
                    <th>Jenis Layanan</th>
                    <th>Harga Dasar</th>
                    <th>Estimasi Pengerjaan</th>
                </tr>
                <?php foreach ($services as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['nama_layanan']); ?></td>
                    <td>Rp <?= number_format($s['harga_dasar'], 0, ',', '.'); ?></td>
                    <td><?= $s['estimasi_hari']; ?> Hari</td>
                </tr>
                <?php endforeach; ?>
            </table>

            <h4>Keterangan Tingkat Kekotoran</h4>
            <table>
                <tr>
                    <th>Tingkat</th>
                    <th>Biaya Tambahan</th>
                    <th>Keterangan</th>
                </tr>
                <?php foreach ($levels as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['nama_tingkat']); ?></td>
                    <td>+ Rp <?= number_format($l['biaya_tambahan'], 0, ',', '.'); ?></td>
                    <td><?= htmlspecialchars($l['deskripsi']); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>

            <footer>
                <p><a href="login.php"><strong>Ingin mencuci sepatu? Login atau Daftar di sini &rarr;</strong></a></p>
                <hr>
                <p><small>Hubungi Kami: <a href="whatsapp:081283040695" target="_blank">0812-8304-0695</a> | Instagram: <a href="https://www.instagram.com/solution.of.sole" target="_blank">@solution.of.sole</a></small></p>
                <p><small>Copyright &copy; 2024 SolutionOfSole. All rights reserved.</small></p>
            </footer>
        </div>
    </body>
</html>