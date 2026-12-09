<?php
class OrderModel {
    private $db;
    public function __construct($pdo) { $this->db = $pdo; }

    // --- BAGIAN CUSTOMER ---
    public function getCustomerByUserId($userId) {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function buatOrderCustomer($customerId, $merk, $warna, $serviceId, $lvlKotorId) {
        $this->db->beginTransaction();
        try {
            $stmtSvc = $this->db->prepare("SELECT harga_dasar, estimasi_hari FROM services WHERE id = ?");
            $stmtSvc->execute([$serviceId]);
            $service = $stmtSvc->fetch();

            $stmtLvl = $this->db->prepare("SELECT biaya_tambahan FROM lvl_kotor WHERE id = ?");
            $stmtLvl->execute([$lvlKotorId]);
            $lvl = $stmtLvl->fetch();

            $subtotal        = $service['harga_dasar'] + $lvl['biaya_tambahan'];
            $estimasiSelesai = date('Y-m-d', strtotime("+{$service['estimasi_hari']} days"));
            $kodeResi        = 'SOS-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $stmtOrder = $this->db->prepare("
                INSERT INTO orders (kode_resi, customer_id, estimasi_selesai, total_harga, status_order, status_bayar) 
                VALUES (?, ?, ?, ?, 'Pending', 'Belum Lunas')
            ");
            $stmtOrder->execute([$kodeResi, $customerId, $estimasiSelesai, $subtotal]);
            $orderId = $this->db->lastInsertId();

            $stmtItem = $this->db->prepare("
                INSERT INTO order_items (order_id, merk_sepatu, warna, service_id, lvl_kotor_id, subtotal, status_pengerjaan) 
                VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Validasi')
            ");
            $stmtItem->execute([$orderId, $merk, $warna, $serviceId, $lvlKotorId, $subtotal]);
            $orderItemId = $this->db->lastInsertId();

            $stmtLog = $this->db->prepare("
                INSERT INTO tracking_logs (order_item_id, status, catatan) 
                VALUES (?, 'Order Dibuat', 'Menunggu sepatu diterima & divalidasi oleh staff')
            ");
            $stmtLog->execute([$orderItemId]);

            $this->db->commit();
            return $kodeResi;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getOrdersByCustomer($customerId) {
        $sql = "SELECT o.id AS order_id, o.kode_resi, o.tanggal_masuk, o.estimasi_selesai, o.total_harga, o.status_order, o.status_bayar,
                       TIMESTAMPDIFF(SECOND, o.tanggal_masuk, NOW()) AS umur_detik,
                       oi.id AS item_id, oi.merk_sepatu, oi.warna, oi.service_id, oi.lvl_kotor_id, oi.status_pengerjaan,
                       s.nama_layanan, l.nama_tingkat
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                JOIN services s ON oi.service_id = s.id
                JOIN lvl_kotor l ON oi.lvl_kotor_id = l.id
                WHERE o.customer_id = ?
                ORDER BY o.tanggal_masuk DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function updateOrderCustomer($customerId, $orderId, $itemId, $merk, $warna, $serviceId) {
        $this->db->beginTransaction();
        try {
            $stmtCek = $this->db->prepare("
                SELECT o.tanggal_masuk, oi.lvl_kotor_id, oi.status_pengerjaan,
                       TIMESTAMPDIFF(SECOND, o.tanggal_masuk, NOW()) AS umur_detik
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                WHERE o.id = ? AND oi.id = ? AND o.customer_id = ?
            ");
            $stmtCek->execute([$orderId, $itemId, $customerId]);
            $data = $stmtCek->fetch();

            if (!$data || $data['umur_detik'] > 86400 || $data['status_pengerjaan'] !== 'Menunggu Validasi') {
                $this->db->rollBack();
                return false;
            }

            $stmtSvc = $this->db->prepare("SELECT harga_dasar, estimasi_hari FROM services WHERE id = ?");
            $stmtSvc->execute([$serviceId]);
            $service = $stmtSvc->fetch();

            $stmtLvl = $this->db->prepare("SELECT biaya_tambahan FROM lvl_kotor WHERE id = ?");
            $stmtLvl->execute([$data['lvl_kotor_id']]);
            $lvl = $stmtLvl->fetch();

            $subtotalBaru = $service['harga_dasar'] + $lvl['biaya_tambahan'];
            $estimasiBaru = date('Y-m-d', strtotime($data['tanggal_masuk'] . " +{$service['estimasi_hari']} days"));

            $this->db->prepare("UPDATE order_items SET merk_sepatu = ?, warna = ?, service_id = ?, subtotal = ? WHERE id = ?")
                     ->execute([$merk, $warna, $serviceId, $subtotalBaru, $itemId]);

            $this->db->prepare("UPDATE orders SET total_harga = ?, estimasi_selesai = ? WHERE id = ?")
                     ->execute([$subtotalBaru, $estimasiBaru, $orderId]);

            $this->db->prepare("INSERT INTO tracking_logs (order_item_id, status, catatan) VALUES (?, 'Order Diubah', 'Customer memperbarui detail sepatu/layanan')")
                     ->execute([$itemId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // --- BAGIAN STAFF ---
        public function getAllOrdersForStaff() {
        $sql = "SELECT o.id AS order_id, o.kode_resi, o.tanggal_masuk, o.estimasi_selesai, o.total_harga, o.status_order, o.status_bayar,
                       c.nama_pelanggan, c.no_hp,
                       oi.id AS item_id, oi.merk_sepatu, oi.warna, oi.service_id, oi.lvl_kotor_id, oi.status_pengerjaan,
                       s.nama_layanan, l.nama_tingkat,
                       (SELECT TIMESTAMPDIFF(SECOND, MAX(tl.waktu_update), NOW()) 
                        FROM tracking_logs tl 
                        WHERE tl.order_item_id = oi.id AND tl.status = 'Selesai') AS detik_selesai
                FROM orders o
                JOIN customers c ON o.customer_id = c.id
                JOIN order_items oi ON o.id = oi.order_id
                JOIN services s ON oi.service_id = s.id
                JOIN lvl_kotor l ON oi.lvl_kotor_id = l.id
                ORDER BY FIELD(oi.status_pengerjaan, 'Menunggu Validasi', 'Antrean Cuci', 'Proses Cuci', 'Pengeringan', 'Quality Control', 'Selesai'), o.tanggal_masuk ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function validasiDanPotongStok($orderId, $itemId, $serviceId, $lvlKotorBaruId, $staffId) {
        $this->db->beginTransaction();
        try {
            $stmtHarga = $this->db->prepare("
                SELECT (s.harga_dasar + l.biaya_tambahan) AS subtotal_baru
                FROM services s, lvl_kotor l
                WHERE s.id = ? AND l.id = ?
            ");
            $stmtHarga->execute([$serviceId, $lvlKotorBaruId]);
            $subtotalBaru = $stmtHarga->fetchColumn();

            $this->db->prepare("UPDATE order_items SET lvl_kotor_id = ?, subtotal = ?, status_pengerjaan = 'Antrean Cuci' WHERE id = ?")
                     ->execute([$lvlKotorBaruId, $subtotalBaru, $itemId]);

            $this->db->prepare("UPDATE orders SET total_harga = ?, status_order = 'Diproses' WHERE id = ?")
                     ->execute([$subtotalBaru, $orderId]);

            // Cek formula takaran bahan
            $stmtFormula = $this->db->prepare("
                SELECT f.material_id, f.jumlah_takaran, m.nama_bahan, m.stok_saat_ini
                FROM formula f
                JOIN material m ON f.material_id = m.id
                WHERE f.service_id = ? AND f.lvl_kotor_id = ?
            ");
            $stmtFormula->execute([$serviceId, $lvlKotorBaruId]);
            $resepList = $stmtFormula->fetchAll();

            foreach ($resepList as $resep) {
                if ($resep['stok_saat_ini'] < $resep['jumlah_takaran']) {
                    throw new Exception("Stok bahan '{$resep['nama_bahan']}' tidak mencukupi!");
                }

                $this->db->prepare("UPDATE material SET stok_saat_ini = stok_saat_ini - ? WHERE id = ?")
                         ->execute([$resep['jumlah_takaran'], $resep['material_id']]);

                $this->db->prepare("
                    INSERT INTO material_logs (material_id, order_item_id, tipe, jumlah, keterangan)
                    VALUES (?, ?, 'KELUAR', ?, 'Pemakaian otomatis order item #$itemId')
                ")->execute([$resep['material_id'], $itemId, $resep['jumlah_takaran']]);
            }

            $this->db->prepare("
                INSERT INTO tracking_logs (order_item_id, status, catatan, updated_by)
                VALUES (?, 'Antrean Cuci', 'Sepatu divalidasi & bahan baku dialokasikan', ?)
            ")->execute([$itemId, $staffId]);

            $this->db->commit();
            return ['sukses' => true, 'pesan' => 'Order divalidasi & stok bahan otomatis terpotong!'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['sukses' => false, 'pesan' => $e->getMessage()];
        }
    }

    public function updateProgresTracker($orderId, $itemId, $statusBaru, $statusBayar, $catatan, $staffId) {
        // Cek apakah status saat ini sudah Selesai & sudah lewat 24 jam (86400 detik)
        $stmtCek = $this->db->prepare("
            SELECT oi.status_pengerjaan,
                   (SELECT TIMESTAMPDIFF(SECOND, MAX(tl.waktu_update), NOW()) 
                    FROM tracking_logs tl 
                    WHERE tl.order_item_id = oi.id AND tl.status = 'Selesai') AS detik_selesai
            FROM order_items oi WHERE oi.id = ?
        ");
        $stmtCek->execute([$itemId]);
        $cek = $stmtCek->fetch();

        if ($cek && $cek['status_pengerjaan'] === 'Selesai' && ($cek['detik_selesai'] === null || $cek['detik_selesai'] > 86400)) {
            return false; // Terkunci permanen jika sudah lewat 24 jam
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE order_items SET status_pengerjaan = ? WHERE id = ?")
                     ->execute([$statusBaru, $itemId]);

            $statusOrder = ($statusBaru === 'Selesai') ? 'Selesai' : 'Diproses';
            $this->db->prepare("UPDATE orders SET status_order = ?, status_bayar = ? WHERE id = ?")
                     ->execute([$statusOrder, $statusBayar, $orderId]);

            $this->db->prepare("
                INSERT INTO tracking_logs (order_item_id, status, catatan, updated_by)
                VALUES (?, ?, ?, ?)
            ")->execute([$itemId, $statusBaru, $catatan, $staffId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function restockMaterial($materialId, $jumlahTambah, $keterangan) {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE material SET stok_saat_ini = stok_saat_ini + ? WHERE id = ?")
                     ->execute([$jumlahTambah, $materialId]);

            $this->db->prepare("
                INSERT INTO material_logs (material_id, tipe, jumlah, keterangan)
                VALUES (?, 'MASUK', ?, ?)
            ")->execute([$materialId, $jumlahTambah, $keterangan]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}