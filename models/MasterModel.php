<?php
class MasterModel {
    private $db;
    public function __construct($pdo) { $this->db = $pdo; }

    // --- READ ---
    public function getServices() {
        return $this->db->query("SELECT * FROM services ORDER BY id ASC")->fetchAll();
    }
    public function getLvlKotor() {
        return $this->db->query("SELECT * FROM lvl_kotor ORDER BY id ASC")->fetchAll();
    }
    public function getMaterials() {
        return $this->db->query("SELECT * FROM material ORDER BY id ASC")->fetchAll();
    }
    public function getFormulas() {
        $sql = "SELECT f.id, f.service_id, f.lvl_kotor_id, f.material_id, f.jumlah_takaran,
                       s.nama_layanan, l.nama_tingkat, m.nama_bahan, m.satuan
                FROM formula f
                JOIN services s ON f.service_id = s.id
                JOIN lvl_kotor l ON f.lvl_kotor_id = l.id
                JOIN material m ON f.material_id = m.id
                ORDER BY s.id ASC, l.id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    // --- CREATE ---
    public function tambahService($nama, $harga, $estimasi) {
        return $this->db->prepare("INSERT INTO services (nama_layanan, harga_dasar, estimasi_hari) VALUES (?, ?, ?)")
                        ->execute([$nama, $harga, $estimasi]);
    }
    public function tambahLvlKotor($tingkat, $biaya, $deskripsi) {
        return $this->db->prepare("INSERT INTO lvl_kotor (nama_tingkat, biaya_tambahan, deskripsi) VALUES (?, ?, ?)")
                        ->execute([$tingkat, $biaya, $deskripsi]);
    }
    public function tambahMaterial($nama, $kategori, $stok, $satuan, $min) {
        return $this->db->prepare("INSERT INTO material (nama_bahan, kategori, stok_saat_ini, satuan, stok_minimum) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$nama, $kategori, $stok, $satuan, $min]);
    }
    public function tambahFormula($serviceId, $lvlId, $materialId, $takaran) {
        return $this->db->prepare("INSERT INTO formula (service_id, lvl_kotor_id, material_id, jumlah_takaran) VALUES (?, ?, ?, ?)")
                        ->execute([$serviceId, $lvlId, $materialId, $takaran]);
    }

    // --- UPDATE ---
    public function updateService($id, $nama, $harga, $estimasi) {
        return $this->db->prepare("UPDATE services SET nama_layanan = ?, harga_dasar = ?, estimasi_hari = ? WHERE id = ?")
                        ->execute([$nama, $harga, $estimasi, $id]);
    }
    public function updateLvlKotor($id, $tingkat, $biaya, $deskripsi) {
        return $this->db->prepare("UPDATE lvl_kotor SET nama_tingkat = ?, biaya_tambahan = ?, deskripsi = ? WHERE id = ?")
                        ->execute([$tingkat, $biaya, $deskripsi, $id]);
    }
    public function updateMaterial($id, $nama, $kategori, $stok, $satuan, $min) {
        return $this->db->prepare("UPDATE material SET nama_bahan = ?, kategori = ?, stok_saat_ini = ?, satuan = ?, stok_minimum = ? WHERE id = ?")
                        ->execute([$nama, $kategori, $stok, $satuan, $min, $id]);
    }
    public function updateFormula($id, $serviceId, $lvlId, $materialId, $takaran) {
        return $this->db->prepare("UPDATE formula SET service_id = ?, lvl_kotor_id = ?, material_id = ?, jumlah_takaran = ? WHERE id = ?")
                        ->execute([$serviceId, $lvlId, $materialId, $takaran, $id]);
    }

    // --- DELETE (AMAN DARI FOREIGN KEY ERROR) ---
    public function hapusData($tabel, $id) {
        $allowed = ['services', 'lvl_kotor', 'material', 'formula', 'users'];
        if (!in_array($tabel, $allowed)) return false;

        try {
            $stmt = $this->db->prepare("DELETE FROM {$tabel} WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false; // Gagal jika data masih terikat dengan transaksi/formula lain
        }
    }

    // --- MANAJEMEN USERS ---
    public function getUsers() {
        return $this->db->query("SELECT id, nama, username, role, created_at FROM users ORDER BY FIELD(role, 'owner', 'staff', 'customer'), id ASC")->fetchAll();
    }

    public function tambahUser($nama, $username, $password, $role) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)");
            return $stmt->execute([$nama, $username, $hash, $role]);
        } catch (PDOException $e) {
            return false; // Gagal jika username sudah terpakai
        }
    }

    public function updateUser($id, $nama, $username, $role, $passwordBaru = '') {
        try {
            if (!empty($passwordBaru)) {
                $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
                $stmt = $this->db->prepare("UPDATE users SET nama = ?, username = ?, role = ?, password = ? WHERE id = ?");
                return $stmt->execute([$nama, $username, $role, $hash, $id]);
            } else {
                $stmt = $this->db->prepare("UPDATE users SET nama = ?, username = ?, role = ? WHERE id = ?");
                return $stmt->execute([$nama, $username, $role, $id]);
            }
        } catch (PDOException $e) {
            return false;
        }
    }
}