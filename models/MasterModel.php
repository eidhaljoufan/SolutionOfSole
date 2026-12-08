<?php
class MasterModel {
    private $db;
    public function __construct($pdo) { $this->db = $pdo; }

    // 1. SERVICES 
    public function getServices() {
        return $this->db->query("SELECT * FROM services ORDER BY id ASC")->fetchAll();
    }
    public function tambahService($nama, $harga, $hari) {
        $stmt = $this->db->prepare("INSERT INTO services (nama_layanan, harga_dasar, estimasi_hari) VALUES (?, ?, ?)");
        return $stmt->execute([$nama, $harga, $hari]);
    }

    // 2. LVL KOTOR
    public function getLvlKotor() {
        return $this->db->query("SELECT * FROM lvl_kotor ORDER BY id ASC")->fetchAll();
    }
    public function tambahLvlKotor($tingkat, $biaya, $deskripsi) {
        $stmt = $this->db->prepare("INSERT INTO lvl_kotor (nama_tingkat, biaya_tambahan, deskripsi) VALUES (?, ?, ?)");
        return $stmt->execute([$tingkat, $biaya, $deskripsi]);
    }

    // 3. MATERIAL (Bahan & Alat)
    public function getMaterials() {
        return $this->db->query("SELECT * FROM material ORDER BY kategori ASC, nama_bahan ASC")->fetchAll();
    }
    public function tambahMaterial($nama, $kategori, $stok, $satuan, $min) {
        $stmt = $this->db->prepare("INSERT INTO material (nama_bahan, kategori, stok_saat_ini, satuan, stok_minimum) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$nama, $kategori, $stok, $satuan, $min]);
    }

    // 4. FORMULA (Resep Takaran ml/gram
    public function getFormulas() {
        $sql = "SELECT f.id, s.nama_layanan, l.nama_tingkat, m.nama_bahan, m.satuan, f.jumlah_takaran 
                FROM formula f
                JOIN services s ON f.service_id = s.id
                JOIN lvl_kotor l ON f.lvl_kotor_id = l.id
                JOIN material m ON f.material_id = m.id
                ORDER BY s.id ASC, l.id ASC";
        return $this->db->query($sql)->fetchAll();
    }
    public function tambahFormula($serviceId, $lvlId, $materialId, $takaran) {
        $stmt = $this->db->prepare("INSERT INTO formula (service_id, lvl_kotor_id, material_id, jumlah_takaran) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$serviceId, $lvlId, $materialId, $takaran]);
    }
}