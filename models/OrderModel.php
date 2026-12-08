<?php
class OrderModel {
    private $db;
    public function __construct($pdo) { $this->db = $pdo; }

    // Ambil data profil customer berdasarkan user_id yang sedang login
    public function getCustomerByUserId($userId) {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    // Simpan Booking Order baru dari Customer
    public function buatOrderCustomer($customerId, $merk, $warna, $serviceId, $lvlKotorId) {
        $this->db->beginTransaction();
        try {
            // 1. Ambil harga dasar & estimasi hari dari services
            $stmtSvc = $this->db->prepare("SELECT harga_dasar, estimasi_hari FROM services WHERE id = ?");
            $stmtSvc->execute([$serviceId]);
            $service = $stmtSvc->fetch();

            // 2. Ambil biaya tambahan dari lvl_kotor
            $stmtLvl = $this->db->prepare("SELECT biaya_tambahan FROM lvl_kotor WHERE id = ?");
            $stmtLvl->execute([$lvlKotorId]);
            $lvl = $stmtLvl->fetch();

            $subtotal        = $service['harga_dasar'] + $lvl['biaya_tambahan'];
            $estimasiSelesai = date('Y-m-d', strtotime("+{$service['estimasi_hari']} days"));
            $kodeResi        = 'SOS-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));

            // 3. Insert ke tabel orders
            $stmtOrder = $this->db->prepare("
                INSERT INTO orders (kode_resi, customer_id, estimasi_selesai, total_harga, status_order, status_bayar) 
                VALUES (?, ?, ?, ?, 'Pending', 'Belum Lunas')
            ");
            $stmtOrder->execute([$kodeResi, $customerId, $estimasiSelesai, $subtotal]);
            $orderId = $this->db->lastInsertId();

            // 4. Insert ke tabel order_items
            $stmtItem = $this->db->prepare("
                INSERT INTO order_items (order_id, merk_sepatu, warna, service_id, lvl_kotor_id, subtotal, status_pengerjaan) 
                VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Validasi')
            ");
            $stmtItem->execute([$orderId, $merk, $warna, $serviceId, $lvlKotorId, $subtotal]);
            $orderItemId = $this->db->lastInsertId();

            // 5. Insert log awal ke tracking_logs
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

    // Ambil daftar pesanan & progres sepatu milik customer tertentu
    public function getOrdersByCustomer($customerId) {
        $sql = "SELECT o.kode_resi, o.tanggal_masuk, o.estimasi_selesai, o.total_harga, o.status_order, o.status_bayar,
                       oi.id AS item_id, oi.merk_sepatu, oi.warna, oi.status_pengerjaan, oi.foto_before, oi.foto_after,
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
}