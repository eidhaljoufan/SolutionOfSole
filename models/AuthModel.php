<?php
class AuthModel {
    private $db;
    public function __construct($pdo) { $this->db = $pdo; }

    public function login($username) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function registerCustomer($nama, $username, $password, $no_hp, $alamat) {
        $this->db->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'customer')");
            $stmt->execute([$nama, $username, $hash]);
            $userId = $this->db->lastInsertId(); // Ambil ID user yang baru masuk

            $stmtCust = $this->db->prepare("INSERT INTO customers (user_id, nama_pelanggan, no_hp, alamat) VALUES (?, ?, ?, ?)");
            $stmtCust->execute([$userId, $nama, $no_hp, $alamat]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}