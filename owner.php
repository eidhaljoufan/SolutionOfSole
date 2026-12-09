<?php
require_once 'config/database.php';
require_once 'models/MasterModel.php';

wajibRole(['owner']);

// Query Rekap Eksekutif untuk Owner
$totalOmzetLunas = $pdo->query("SELECT COALESCE(SUM(total_harga), 0) FROM orders WHERE status_bayar = 'Lunas'")->fetchColumn();
$totalPiutang   = $pdo->query("SELECT COALESCE(SUM(total_harga), 0) FROM orders WHERE status_bayar = 'Belum Lunas' AND status_order != 'Dibatalkan'")->fetchColumn();
$totalOrderAktif = $pdo->query("SELECT COUNT(*) FROM orders WHERE status_order IN ('Pending', 'Diproses')")->fetchColumn();

$logBahan = $pdo->query("
    SELECT ml.tanggal, m.nama_bahan, m.satuan, ml.tipe, ml.jumlah, ml.keterangan
    FROM material_logs ml
    JOIN material m ON ml.material_id = m.id
    ORDER BY ml.tanggal DESC LIMIT 10
")->fetchAll();

// Ambil Data Master
$master    = new MasterModel($pdo);
$services  = $master->getServices();
$levels    = $master->getLvlKotor();
$materials = $master->getMaterials();
$formulas  = $master->getFormulas();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Owner - SolutionOfSole</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
    <div class="header-bar">
        <div>
            <h2>Dashboard Owner — <?= htmlspecialchars($_SESSION['nama']); ?></h2>
            <small>Kontrol Keuangan, Inventaris Bahan, & Formula Takaran</small>
        </div>
        <div>
            <a href="staff.php">Panel Staff</a> | 
            <a href="index.php">Web Publik</a> | 
            <a href="actions/logout.php">Logout</a>
        </div>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
        <p class="alert"><strong>Info:</strong> <?= htmlspecialchars($_GET['pesan']); ?></p>
    <?php endif; ?>

    <hr>

    <!-- RINGKASAN OPERASIONAL & KEUANGAN -->
    <h3>Ringkasan Operasional & Keuangan</h3>
    <div class="summary-grid">
        <div class="summary-box">
            <small>Omzet Lunas</small>
            <p><strong>Rp <?= number_format($totalOmzetLunas, 0, ',', '.'); ?></strong></p>
        </div>
        <div class="summary-box">
            <small>Tagihan Belum Lunas</small>
            <p><strong>Rp <?= number_format($totalPiutang, 0, ',', '.'); ?></strong></p>
        </div>
        <div class="summary-box">
            <small>Sepatu Sedang Diproses</small>
            <p><strong><?= $totalOrderAktif; ?> Order</strong></p>
        </div>
    </div>

    <h4>10 Mutasi Bahan Baku Terakhir (Otomatis dari Order & Restock)</h4>
    <table>
        <tr>
            <th>Waktu</th>
            <th>Bahan</th>
            <th>Tipe</th>
            <th>Jumlah</th>
            <th>Keterangan</th>
        </tr>
        <?php if (empty($logBahan)): ?>
            <tr><td colspan="5"><em>Belum ada mutasi pemakaian atau restock bahan.</em></td></tr>
        <?php else: ?>
            <?php foreach ($logBahan as $lb): ?>
            <tr>
                <td><?= $lb['tanggal']; ?></td>
                <td><?= htmlspecialchars($lb['nama_bahan']); ?></td>
                <td><strong><?= $lb['tipe']; ?></strong></td>
                <td><?= $lb['jumlah'] . ' ' . $lb['satuan']; ?></td>
                <td><?= htmlspecialchars($lb['keterangan']); ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <hr>

    <!-- 1. MASTER LAYANAN -->
    <h3>1. Master Layanan (Services)</h3>
    <form action="actions/master_proses.php" method="POST" class="form-inline">
        <input type="hidden" name="aksi" value="tambah_service">
        <input type="text" name="nama_layanan" placeholder="Nama Layanan" required>
        <input type="number" name="harga_dasar" placeholder="Harga Dasar (Rp)" required>
        <input type="number" name="estimasi_hari" placeholder="Estimasi (Hari)" required>
        <button type="submit">Tambah Layanan</button>
    </form>
    <table>
        <tr><th>Layanan</th><th>Harga Dasar</th><th>Estimasi</th></tr>
        <?php foreach ($services as $s): ?>
        <tr>
            <td><?= htmlspecialchars($s['nama_layanan']); ?></td>
            <td>Rp <?= number_format($s['harga_dasar'], 0, ',', '.'); ?></td>
            <td><?= $s['estimasi_hari']; ?> Hari</td>
        </tr>
        <?php endforeach; ?>
    </table>

    <hr>

    <!-- 2. MASTER TINGKAT KOTOR -->
    <h3>2. Tingkat Kekotoran (lvl_kotor)</h3>
    <form action="actions/master_proses.php" method="POST" class="form-inline">
        <input type="hidden" name="aksi" value="tambah_lvl">
        <input type="text" name="nama_tingkat" placeholder="Tingkat (Ringan/Sedang/Berat)" required>
        <input type="number" name="biaya_tambahan" placeholder="Biaya Tambahan (Rp)" required>
        <input type="text" name="deskripsi" placeholder="Keterangan singkat">
        <button type="submit">Tambah Tingkat</button>
    </form>
    <table>
        <tr><th>Tingkat</th><th>Biaya Tambahan</th><th>Deskripsi</th></tr>
        <?php foreach ($levels as $l): ?>
        <tr>
            <td><?= htmlspecialchars($l['nama_tingkat']); ?></td>
            <td>Rp <?= number_format($l['biaya_tambahan'], 0, ',', '.'); ?></td>
            <td><?= htmlspecialchars($l['deskripsi']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <hr>

    <!-- 3. MASTER MATERIAL & ALAT -->
    <h3>3. Inventaris Bahan & Alat (material)</h3>
    <form action="actions/master_proses.php" method="POST" class="form-inline">
        <input type="hidden" name="aksi" value="tambah_material">
        <input type="text" name="nama_bahan" placeholder="Nama Bahan/Alat" required>
        <select name="kategori">
            <option value="Bahan">Bahan Habis Pakai</option>
            <option value="Alat">Alat Kerja</option>
        </select>
        <input type="number" step="0.01" name="stok_awal" placeholder="Stok Awal" required>
        <input type="text" name="satuan" placeholder="Satuan (ml / gram / pcs)" required>
        <input type="number" step="0.01" name="stok_minimum" placeholder="Batas Min." required>
        <button type="submit">Tambah Material</button>
    </form>
    <table>
        <tr><th>Nama</th><th>Kategori</th><th>Stok Saat Ini</th><th>Batas Min.</th><th>Status</th></tr>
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

    <hr>

    <!-- 4. FORMULA TAKARAN BAHAN -->
    <h3>4. Formula Takaran Bahan (Per Layanan + Tingkat Kotor)</h3>
    <form action="actions/master_proses.php" method="POST" class="form-inline">
        <input type="hidden" name="aksi" value="tambah_formula">
        <select name="service_id" required>
            <option value="">-- Pilih Layanan --</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= $s['id']; ?>"><?= htmlspecialchars($s['nama_layanan']); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="lvl_kotor_id" required>
            <option value="">-- Pilih Tingkat Kotor --</option>
            <?php foreach ($levels as $l): ?>
                <option value="<?= $l['id']; ?>"><?= htmlspecialchars($l['nama_tingkat']); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="material_id" required>
            <option value="">-- Pilih Bahan --</option>
            <?php foreach ($materials as $m): ?>
                <option value="<?= $m['id']; ?>"><?= htmlspecialchars($m['nama_bahan']); ?> (<?= $m['satuan']; ?>)</option>
            <?php endforeach; ?>
        </select>
        <input type="number" step="0.01" name="jumlah_takaran" placeholder="Takaran" required>
        <button type="submit">Simpan Formula</button>
    </form>
    <table>
        <tr><th>Layanan</th><th>Tingkat Kotor</th><th>Bahan</th><th>Takaran</th></tr>
        <?php foreach ($formulas as $f): ?>
        <tr>
            <td><?= htmlspecialchars($f['nama_layanan']); ?></td>
            <td><?= htmlspecialchars($f['nama_tingkat']); ?></td>
            <td><?= htmlspecialchars($f['nama_bahan']); ?></td>
            <td><?= $f['jumlah_takaran'] . ' ' . $f['satuan']; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>