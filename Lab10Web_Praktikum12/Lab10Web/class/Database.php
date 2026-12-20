<?php
/**
 * Class Database (MySQLi). Semua operasi yang menerima input memakai prepared statement.
 */
class Database
{
    protected $conn;

    public function __construct()
    {
        $config = require __DIR__ . '/../config.php';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->conn = new mysqli(
                $config["host"], $config["username"],
                $config["password"], $config["db_name"]
            );
            $this->conn->set_charset("utf8mb4");
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            throw new RuntimeException("Koneksi database gagal.");
        }
    }

    /** Query mentah. HANYA untuk SQL tetap (tanpa input pengguna). */
    public function query($sql)
    {
        return $this->conn->query($sql);
    }

    // ---------- helper internal (prepared statement) ----------
    private function run($sql, $types = "", array $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== "") {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    private function fetchAll($sql, $types = "", array $params = [])
    {
        $stmt = $this->run($sql, $types, $params);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    private function fetchOne($sql, $types = "", array $params = [])
    {
        $rows = $this->fetchAll($sql, $types, $params);
        return $rows[0] ?? null;
    }

    private function exec($sql, $types = "", array $params = [])
    {
        $stmt = $this->run($sql, $types, $params);
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();
        return $ok;
    }

    // ---------- users (Latihan 3 & Bagian 6) ----------
    public function getAllUsers()
    {
        return $this->fetchAll("SELECT id, nama, email FROM users ORDER BY id DESC");
    }

    public function insertUser($nama, $email)
    {
        return $this->exec("INSERT INTO users (nama, email) VALUES (?, ?)", "ss", [$nama, $email]);
    }

    public function deleteUser($id)
    {
        return $this->exec("DELETE FROM users WHERE id = ?", "i", [$id]);
    }

    // ---------- artikel ----------
    public function getArtikel()
    {
        return $this->fetchAll(
            "SELECT a.id, a.judul, a.status, a.tag, a.created_at, k.nama AS kategori
             FROM artikel a LEFT JOIN kategori k ON k.id = a.kategori_id
             ORDER BY a.id DESC"
        );
    }

    public function getArtikelById($id)
    {
        return $this->fetchOne(
            "SELECT id, judul, kategori_id, status, tag, isi FROM artikel WHERE id = ?",
            "i", [$id]
        );
    }

    public function insertArtikel($judul, $kategoriId, $status, $tag, $isi)
    {
        return $this->exec(
            "INSERT INTO artikel (judul, kategori_id, status, tag, isi) VALUES (?, ?, ?, ?, ?)",
            "sisss", [$judul, $kategoriId, $status, $tag, $isi]
        );
    }

    public function updateArtikel($id, $judul, $kategoriId, $status, $tag, $isi)
    {
        return $this->exec(
            "UPDATE artikel SET judul = ?, kategori_id = ?, status = ?, tag = ?, isi = ? WHERE id = ?",
            "sisssi", [$judul, $kategoriId, $status, $tag, $isi, $id]
        );
    }

    public function deleteArtikel($id)
    {
        return $this->exec("DELETE FROM artikel WHERE id = ?", "i", [$id]);
    }

    // ---------- API Praktikum 12 ----------
    /** Data artikel untuk endpoint REST API. */
    public function getArtikelApi()
    {
        return $this->fetchAll(
            "SELECT id, judul, isi, status, tag, created_at
             FROM artikel ORDER BY id DESC"
        );
    }

    /** Mengambil satu artikel untuk operasi PUT/PATCH/DELETE. */
    public function getArtikelApiById($id)
    {
        return $this->fetchOne(
            "SELECT id, judul, isi, status, tag, created_at FROM artikel WHERE id = ?",
            "i", [$id]
        );
    }

    /** Membuat artikel dari API dan mengembalikan ID barunya. */
    public function insertArtikelApi($judul, $isi)
    {
        $stmt = $this->run(
            "INSERT INTO artikel (judul, kategori_id, status, tag, isi) VALUES (?, NULL, 'draft', '', ?)",
            "ss", [$judul, $isi]
        );
        $id = (int) $stmt->insert_id;
        $stmt->close();
        return $id;
    }

    /** Mengubah judul dan isi artikel dari API. */
    public function updateArtikelApi($id, $judul, $isi)
    {
        return $this->exec(
            "UPDATE artikel SET judul = ?, isi = ? WHERE id = ?",
            "ssi", [$judul, $isi, $id]
        );
    }

    /** Menghapus artikel dari API. */
    public function deleteArtikelApi($id)
    {
        return $this->exec("DELETE FROM artikel WHERE id = ?", "i", [$id]);
    }

    // ---------- akun aplikasi (Praktikum 11 & 12, tabel api_users) ----------
    /** Mengambil akun berdasarkan email (untuk login). */
    public function getApiUserByEmail($email)
    {
        return $this->fetchOne(
            "SELECT id, nama, email, password_hash, role FROM api_users WHERE email = ? LIMIT 1",
            "s", [$email]
        );
    }

    /** Mengambil akun berdasarkan ID (untuk memastikan role terbaru di sisi server). */
    public function getApiUserById($id)
    {
        return $this->fetchOne(
            "SELECT id, nama, email, role FROM api_users WHERE id = ? LIMIT 1",
            "i", [$id]
        );
    }

    public function apiUserEmailExists($email)
    {
        return $this->fetchOne("SELECT id FROM api_users WHERE email = ? LIMIT 1", "s", [$email]) !== null;
    }

    /** Registrasi akun baru. Role selalu 'user'; admin hanya bisa diangkat oleh admin. */
    public function registerApiUser($nama, $email, $passwordHash)
    {
        return $this->exec(
            "INSERT INTO api_users (nama, email, password_hash, role) VALUES (?, ?, ?, 'user')",
            "sss", [$nama, $email, $passwordHash]
        );
    }

    public function getAllApiUsers()
    {
        return $this->fetchAll("SELECT id, nama, email, role, created_at FROM api_users ORDER BY id");
    }

    public function updateApiUserRole($id, $role)
    {
        return $this->exec("UPDATE api_users SET role = ? WHERE id = ?", "si", [$role, $id]);
    }

    public function countArtikel()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM artikel");
        return (int) ($row['total'] ?? 0);
    }

    // ---------- kategori ----------
    public function getKategori()
    {
        return $this->fetchAll("SELECT id, nama FROM kategori ORDER BY nama");
    }

    public function getKategoriById($id)
    {
        return $this->fetchOne("SELECT id, nama FROM kategori WHERE id = ?", "i", [$id]);
    }

    public function insertKategori($nama)
    {
        return $this->exec("INSERT INTO kategori (nama) VALUES (?)", "s", [$nama]);
    }

    public function updateKategori($id, $nama)
    {
        return $this->exec("UPDATE kategori SET nama = ? WHERE id = ?", "si", [$nama, $id]);
    }

    public function deleteKategori($id)
    {
        return $this->exec("DELETE FROM kategori WHERE id = ?", "i", [$id]);
    }

    public function close()
    {
        $this->conn->close();
    }
}
