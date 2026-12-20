<?php
/**
 * Autentikasi berbasis session (Praktikum 11) yang juga dipakai REST API (Praktikum 12).
 * Akun disimpan di tabel api_users, terpisah dari tabel users latihan Praktikum 10.
 */
class Auth
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** Verifikasi email + password. Jika benar, simpan identitas ke $_SESSION['user']. */
    public function login($email, $password)
    {
        $user = $this->db->getApiUserByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_regenerate_id(true);   // cegah session fixation
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'nama'  => $user['nama'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        // Token CSRF baru setelah login berhasil.
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return true;
    }

    public static function check()
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']);
    }

    public static function currentUser()
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    /** Alias agar kode modul Praktikum 11 tetap terbaca: Auth::user(). */
    public static function user()
    {
        return self::currentUser();
    }

    public static function hasRole($role)
    {
        $user = self::currentUser();
        return $user !== null && $user['role'] === $role;
    }

    public static function isAdmin()
    {
        return self::hasRole('admin');
    }

    public static function logout()
    {
        unset($_SESSION['user'], $_SESSION['csrf'], $_SESSION['intended']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
