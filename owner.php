<?php
    require_once 'config/database.php';
    require_once 'models/MasterModel.php';

    wajibRole(['owner']);

    // Cek tabel mana yang sedang dibuka mode edit-nya
    $editMode = $_GET['edit'] ?? '';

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

    // Ambil Data Master & Users
    $master    = new MasterModel($pdo);
    $services  = $master->getServices();
    $levels    = $master->getLvlKotor();
    $materials = $master->getMaterials();
    $formulas  = $master->getFormulas();
    $users     = $master->getUsers();
?>

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Dashboard Owner - SolutionOfSole</title>
        <link rel="stylesheet" href="assets/style.css">
        <link rel="icon" type="image/webp" href="assets/logo-sos.webp">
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
            <div class="header-bar">
                <h3>1. Master Layanan (Services)</h3>
                <?php if ($editMode === 'services'): ?>
                    <a href="owner.php" class="btn btn-secondary">Selesai Edit</a>
                <?php else: ?>
                    <a href="owner.php?edit=services" class="btn">Mode Edit</a>
                <?php endif; ?>
            </div>
            <form action="actions/master_proses.php" method="POST" class="form-inline">
                <input type="hidden" name="aksi" value="tambah_service">
                <input type="text" name="nama_layanan" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" placeholder="Nama Layanan" required>
                <input type="number" name="harga_dasar" min="0" step="100" placeholder="Harga Dasar (Rp)" required>
                <input type="number" name="estimasi_hari" min="1" step="1" placeholder="Estimasi (Hari)" required>
                <button type="submit">Tambah Layanan</button>
            </form>

            <?php if ($editMode === 'services'): ?>
                <?php foreach ($services as $s): ?>
                    <form id="f_svc_<?= $s['id']; ?>" action="actions/master_proses.php" method="POST">
                        <input type="hidden" name="id" value="<?= $s['id']; ?>">
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>

            <table>
                <tr>
                    <th>Nama Layanan</th>
                    <th>Harga Dasar (Rp)</th>
                    <th>Estimasi (Hari)</th>
                    <?php if ($editMode === 'services'): ?><th>Aksi</th><?php endif; ?>
                </tr>
                <?php foreach ($services as $s): ?>
                <tr>
                    <?php if ($editMode === 'services'): $fid = "f_svc_" . $s['id']; ?>
                        <td><input form="<?= $fid; ?>" type="text" name="nama_layanan" value="<?= htmlspecialchars($s['nama_layanan']); ?>" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" style="width: 95%;" required></td>
                        <td><input form="<?= $fid; ?>" type="number" name="harga_dasar" value="<?= $s['harga_dasar']; ?>" min="0" step="100" style="width: 110px;" required></td>
                        <td><input form="<?= $fid; ?>" type="number" name="estimasi_hari" value="<?= $s['estimasi_hari']; ?>" min="1" step="1" style="width: 70px;" required></td>
                        <td>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="edit_service">Simpan</button>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="hapus_service" class="btn-danger" formnovalidate onclick="return confirm('Yakin hapus layanan ini?')">Hapus</button>
                        </td>
                    <?php else: ?>
                        <td><?= htmlspecialchars($s['nama_layanan']); ?></td>
                        <td>Rp <?= number_format($s['harga_dasar'], 0, ',', '.'); ?></td>
                        <td><?= $s['estimasi_hari']; ?> Hari</td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </table>

            <hr>

            <!-- 2. MASTER TINGKAT KOTOR -->
            <div class="header-bar">
                <h3>2. Tingkat Kekotoran (lvl_kotor)</h3>
                <?php if ($editMode === 'lvl_kotor'): ?>
                    <a href="owner.php" class="btn btn-secondary">Selesai Edit</a>
                <?php else: ?>
                    <a href="owner.php?edit=lvl_kotor" class="btn">Mode Edit</a>
                <?php endif; ?>
            </div>
            <form action="actions/master_proses.php" method="POST" class="form-inline">
                <input type="hidden" name="aksi" value="tambah_lvl">
                <input type="text" name="nama_tingkat" pattern="[A-Za-z\s]+" title="Hanya huruf dan spasi" placeholder="Tingkat (Ringan/Sedang/Berat)" required>
                <input type="number" name="biaya_tambahan" min="0" step="100" placeholder="Biaya Tambahan (Rp)" required>
                <input type="text" name="deskripsi" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" placeholder="Keterangan singkat">
                <button type="submit">Tambah Tingkat</button>
            </form>

            <?php if ($editMode === 'lvl_kotor'): ?>
                <?php foreach ($levels as $l): ?>
                    <form id="f_lvl_<?= $l['id']; ?>" action="actions/master_proses.php" method="POST">
                        <input type="hidden" name="id" value="<?= $l['id']; ?>">
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>

            <table>
                <tr>
                    <th>Tingkat</th>
                    <th>Biaya Tambahan (Rp)</th>
                    <th>Deskripsi</th>
                    <?php if ($editMode === 'lvl_kotor'): ?><th>Aksi</th><?php endif; ?>
                </tr>
                <?php foreach ($levels as $l): ?>
                <tr>
                    <?php if ($editMode === 'lvl_kotor'): $fid = "f_lvl_" . $l['id']; ?>
                        <td><input form="<?= $fid; ?>" type="text" name="nama_tingkat" value="<?= htmlspecialchars($l['nama_tingkat']); ?>" pattern="[A-Za-z\s]+" title="Hanya huruf dan spasi" style="width: 120px;" required></td>
                        <td><input form="<?= $fid; ?>" type="number" name="biaya_tambahan" value="<?= $l['biaya_tambahan']; ?>" min="0" step="100" style="width: 110px;" required></td>
                        <td><input form="<?= $fid; ?>" type="text" name="deskripsi" value="<?= htmlspecialchars($l['deskripsi']); ?>" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" style="width: 95%;"></td>
                        <td>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="edit_lvl">Simpan</button>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="hapus_lvl" class="btn-danger" formnovalidate onclick="return confirm('Yakin hapus tingkat kotor ini?')">Hapus</button>
                        </td>
                    <?php else: ?>
                        <td><?= htmlspecialchars($l['nama_tingkat']); ?></td>
                        <td>Rp <?= number_format($l['biaya_tambahan'], 0, ',', '.'); ?></td>
                        <td><?= htmlspecialchars($l['deskripsi']); ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </table>

            <hr>

            <!-- 3. MASTER MATERIAL & ALAT -->
            <div class="header-bar">
                <h3>3. Inventaris Bahan & Alat (material)</h3>
                <?php if ($editMode === 'material'): ?>
                    <a href="owner.php" class="btn btn-secondary">Selesai Edit</a>
                <?php else: ?>
                    <a href="owner.php?edit=material" class="btn">Mode Edit</a>
                <?php endif; ?>
            </div>
            <form action="actions/master_proses.php" method="POST" class="form-inline">
                <input type="hidden" name="aksi" value="tambah_material">
                <input type="text" name="nama_bahan" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" placeholder="Nama Bahan/Alat" required>
                <select name="kategori">
                    <option value="Bahan">Bahan Habis Pakai</option>
                    <option value="Alat">Alat Kerja</option>
                </select>
                <input type="number" name="stok_awal" min="0" step="0.01" placeholder="Stok Awal" required>
                <input type="text" name="satuan" pattern="[A-Za-z\s]+" title="Hanya huruf (mis: ml, gram, pcs)" placeholder="Satuan (ml / gram / pcs)" required>
                <input type="number" name="stok_minimum" min="0" step="0.01" placeholder="Batas Min." required>
                <button type="submit">Tambah Material</button>
            </form>

            <?php if ($editMode === 'material'): ?>
                <?php foreach ($materials as $m): ?>
                    <form id="f_mat_<?= $m['id']; ?>" action="actions/master_proses.php" method="POST">
                        <input type="hidden" name="id" value="<?= $m['id']; ?>">
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>

            <table>
                <tr>
                    <th>Nama Bahan / Alat</th>
                    <th>Kategori</th>
                    <th>Stok Saat Ini</th>
                    <?php if ($editMode === 'material'): ?><th>Satuan</th><?php endif; ?>
                    <th>Batas Min.</th>
                    <th>Status</th>
                    <?php if ($editMode === 'material'): ?><th>Aksi</th><?php endif; ?>
                </tr>
                <?php foreach ($materials as $m): ?>
                <tr>
                    <?php if ($editMode === 'material'): $fid = "f_mat_" . $m['id']; ?>
                        <td><input form="<?= $fid; ?>" type="text" name="nama_bahan" value="<?= htmlspecialchars($m['nama_bahan']); ?>" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" required></td>
                        <td>
                            <select form="<?= $fid; ?>" name="kategori">
                                <option value="Bahan" <?= ($m['kategori'] === 'Bahan') ? 'selected' : ''; ?>>Bahan</option>
                                <option value="Alat" <?= ($m['kategori'] === 'Alat') ? 'selected' : ''; ?>>Alat</option>
                            </select>
                        </td>
                        <td><input form="<?= $fid; ?>" type="number" name="stok_saat_ini" value="<?= $m['stok_saat_ini']; ?>" min="0" step="0.01" style="width: 80px;" required></td>
                        <td><input form="<?= $fid; ?>" type="text" name="satuan" value="<?= htmlspecialchars($m['satuan']); ?>" pattern="[A-Za-z\s]+" title="Hanya huruf" style="width: 60px;" required></td>
                        <td><input form="<?= $fid; ?>" type="number" name="stok_minimum" value="<?= $m['stok_minimum']; ?>" min="0" step="0.01" style="width: 80px;" required></td>
                        <td><?= ($m['stok_saat_ini'] <= $m['stok_minimum']) ? '<strong>STOK MENIPIS!</strong>' : 'Aman'; ?></td>
                        <td>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="edit_material">Simpan</button>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="hapus_material" class="btn-danger" formnovalidate onclick="return confirm('Yakin hapus bahan/alat ini?')">Hapus</button>
                        </td>
                    <?php else: ?>
                        <td><?= htmlspecialchars($m['nama_bahan']); ?></td>
                        <td><?= $m['kategori']; ?></td>
                        <td><strong><?= $m['stok_saat_ini'] . ' ' . $m['satuan']; ?></strong></td>
                        <td><?= $m['stok_minimum'] . ' ' . $m['satuan']; ?></td>
                        <td><?= ($m['stok_saat_ini'] <= $m['stok_minimum']) ? '<strong>STOK MENIPIS!</strong>' : 'Aman'; ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </table>

            <hr>

            <!-- 4. FORMULA TAKARAN BAHAN -->
            <div class="header-bar">
                <h3>4. Formula Takaran Bahan (Per Layanan + Tingkat Kotor)</h3>
                <?php if ($editMode === 'formula'): ?>
                    <a href="owner.php" class="btn btn-secondary">Selesai Edit</a>
                <?php else: ?>
                    <a href="owner.php?edit=formula" class="btn">Mode Edit</a>
                <?php endif; ?>
            </div>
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
                <input type="number" name="jumlah_takaran" min="0.01" step="0.01" placeholder="Takaran" required>
                <button type="submit">Simpan Formula</button>
            </form>

            <?php if ($editMode === 'formula'): ?>
                <?php foreach ($formulas as $f): ?>
                    <form id="f_frm_<?= $f['id']; ?>" action="actions/master_proses.php" method="POST">
                        <input type="hidden" name="id" value="<?= $f['id']; ?>">
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>

            <table>
                <tr>
                    <th>Layanan</th>
                    <th>Tingkat Kotor</th>
                    <th>Bahan</th>
                    <th>Takaran</th>
                    <?php if ($editMode === 'formula'): ?><th>Aksi</th><?php endif; ?>
                </tr>
                <?php foreach ($formulas as $f): ?>
                <tr>
                    <?php if ($editMode === 'formula'): $fid = "f_frm_" . $f['id']; ?>
                        <td>
                            <select form="<?= $fid; ?>" name="service_id" required>
                                <?php foreach ($services as $s): ?>
                                    <option value="<?= $s['id']; ?>" <?= ($s['id'] == $f['service_id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($s['nama_layanan']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select form="<?= $fid; ?>" name="lvl_kotor_id" required>
                                <?php foreach ($levels as $l): ?>
                                    <option value="<?= $l['id']; ?>" <?= ($l['id'] == $f['lvl_kotor_id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($l['nama_tingkat']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select form="<?= $fid; ?>" name="material_id" required>
                                <?php foreach ($materials as $m): ?>
                                    <option value="<?= $m['id']; ?>" <?= ($m['id'] == $f['material_id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($m['nama_bahan']); ?> (<?= $m['satuan']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input form="<?= $fid; ?>" type="number" name="jumlah_takaran" value="<?= $f['jumlah_takaran']; ?>" min="0.01" step="0.01" style="width: 80px;" required></td>
                        <td>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="edit_formula">Simpan</button>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="hapus_formula" class="btn-danger" formnovalidate onclick="return confirm('Yakin hapus formula ini?')">Hapus</button>
                        </td>
                    <?php else: ?>
                        <td><?= htmlspecialchars($f['nama_layanan']); ?></td>
                        <td><?= htmlspecialchars($f['nama_tingkat']); ?></td>
                        <td><?= htmlspecialchars($f['nama_bahan']); ?></td>
                        <td><?= $f['jumlah_takaran'] . ' ' . $f['satuan']; ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </table>

            <hr>

            <!-- 5. MANAJEMEN PENGGUNA (USERS) -->
            <div class="header-bar">
                <h3>5. Manajemen Pengguna (Users)</h3>
                <?php if ($editMode === 'users'): ?>
                    <a href="owner.php" class="btn btn-secondary">Selesai Edit</a>
                <?php else: ?>
                    <a href="owner.php?edit=users" class="btn">Mode Edit</a>
                <?php endif; ?>
            </div>
            <form action="actions/master_proses.php" method="POST" class="form-inline">
                <input type="hidden" name="aksi" value="tambah_user">
                <input type="text" name="nama" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" placeholder="Nama Lengkap" required>
                <input type="text" name="username" pattern="[A-Za-z0-9_]+" title="Huruf, angka, atau underscore" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password Awal" required>
                <select name="role">
                    <option value="staff">Staff</option>
                    <option value="owner">Owner</option>
                    <option value="customer">Customer</option>
                </select>
                <button type="submit">Tambah User</button>
            </form>

            <?php if ($editMode === 'users'): ?>
                <?php foreach ($users as $u): ?>
                    <form id="f_usr_<?= $u['id']; ?>" action="actions/master_proses.php" method="POST">
                        <input type="hidden" name="id" value="<?= $u['id']; ?>">
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>

            <table>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Role</th>
                    <?php if ($editMode === 'users'): ?>
                        <th>Reset Password (Opsional)</th>
                        <th>Aksi</th>
                    <?php else: ?>
                        <th>Terdaftar Sejak</th>
                    <?php endif; ?>
                </tr>
                <?php foreach ($users as $u): ?>
                <tr>
                    <?php if ($editMode === 'users'): $fid = "f_usr_" . $u['id']; ?>
                        <td><input form="<?= $fid; ?>" type="text" name="nama" value="<?= htmlspecialchars($u['nama']); ?>" pattern=".*[a-zA-Z]+.*" title="Wajib mengandung huruf" required></td>
                        <td><input form="<?= $fid; ?>" type="text" name="username" value="<?= htmlspecialchars($u['username']); ?>" pattern="[A-Za-z0-9_]+" title="Huruf, angka, atau underscore" style="width: 110px;" required></td>
                        <td>
                            <select form="<?= $fid; ?>" name="role">
                                <option value="owner" <?= ($u['role'] === 'owner') ? 'selected' : ''; ?>>Owner</option>
                                <option value="staff" <?= ($u['role'] === 'staff') ? 'selected' : ''; ?>>Staff</option>
                                <option value="customer" <?= ($u['role'] === 'customer') ? 'selected' : ''; ?>>Customer</option>
                            </select>
                        </td>
                        <td><input form="<?= $fid; ?>" type="password" name="password_baru" placeholder="Kosongkan jika tetap" style="width: 140px;"></td>
                        <td>
                            <button form="<?= $fid; ?>" type="submit" name="aksi" value="edit_user">Simpan</button>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <button form="<?= $fid; ?>" type="submit" name="aksi" value="hapus_user" class="btn-danger" formnovalidate onclick="return confirm('Yakin hapus user ini?')">Hapus</button>
                            <?php endif; ?>
                        </td>
                    <?php else: ?>
                        <td><?= htmlspecialchars($u['nama']); ?></td>
                        <td><?= htmlspecialchars($u['username']); ?></td>
                        <td><strong><?= strtoupper($u['role']); ?></strong></td>
                        <td><?= $u['created_at']; ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </body>
</html>