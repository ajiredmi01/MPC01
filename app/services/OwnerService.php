<?php
// app/services/OwnerService.php

class OwnerService {
    private $pdo;

    public function __construct() {
        $dbPath = APP_PATH . '/storage/database/owners.db';
        $this->pdo = new PDO("sqlite:$dbPath");
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->initialize();
    }

    private function initialize() {
        $sql = "
        CREATE TABLE IF NOT EXISTS owners (
            idowner INTEGER PRIMARY KEY AUTOINCREMENT,
            iduser INTEGER NOT NULL,
            idarticle INTEGER NOT NULL,
            date_add DATETIME DEFAULT (datetime('now', 'localtime')),
            UNIQUE(iduser, idarticle)
        );
        CREATE INDEX IF NOT EXISTS idx_owners_iduser ON owners(iduser);
        CREATE INDEX IF NOT EXISTS idx_owners_idarticle_unique ON owners(idarticle);
        ";
        $this->pdo->exec($sql);
    }

    public function addOwner($iduser, $idarticle) {
        try {
            // 1. HAPUS SEMUA OWNER LAMA DARI ARTIKEL INI
            $this->pdo->prepare("DELETE FROM owners WHERE idarticle = ?")->execute([$idarticle]);

            // 2. TAMBAH OWNER BARU
            $stmt = $this->pdo->prepare("INSERT INTO owners (iduser, idarticle) VALUES (?, ?)");
            $stmt->execute([$iduser, $idarticle]);

            return ['success' => true];
        } catch (PDOException $e) {
            return ['error' => 'Gagal set owner: ' . $e->getMessage()];
        }
    }

    // Ambil semua relasi owner -> artikel (untuk agregasi statistik penulis)
    public function getAllOwners() {
        return $this->pdo->query("SELECT iduser, idarticle FROM owners")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Hapus kepemilikan
    public function removeOwner($iduser, $idarticle) {
        $stmt = $this->pdo->prepare("DELETE FROM owners WHERE iduser = ? AND idarticle = ?");
        return $stmt->execute([$iduser, $idarticle]);
    }

    // Cek apakah user punya artikel
    public function isOwner($iduser, $idarticle) {
        $stmt = $this->pdo->prepare("SELECT 1 FROM owners WHERE iduser = ? AND idarticle = ?");
        $stmt->execute([$iduser, $idarticle]);
        return $stmt->fetchColumn() !== false;
    }

    // Ambil semua artikel milik user
    public function getArticlesByUser($iduser) {
        $stmt = $this->pdo->prepare("SELECT idarticle FROM owners WHERE iduser = ?");
        $stmt->execute([$iduser]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Ambil pemilik artikel
    public function getOwnerOfArticle($idarticle) {
        $stmt = $this->pdo->prepare("SELECT iduser FROM owners WHERE idarticle = ? LIMIT 1");
        $stmt->execute([$idarticle]);
        return $stmt->fetchColumn();
    }

    public function removeAllOwnersOfArticle($idarticle) {
        $stmt = $this->pdo->prepare("DELETE FROM owners WHERE idarticle = ?");
        return $stmt->execute([$idarticle]);
    }
}