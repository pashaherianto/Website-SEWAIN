<?php
namespace App;

/** Registrasi, login, logout, dan pembatasan akses berdasarkan peran. */
class Auth
{
    public static function register(array $d): string
    {
        if (!in_array($d['role'] ?? '', ['pelanggan', 'penyedia'], true)) {
            return 'Peran tidak valid.';
        }
        if (strlen($d['password']) < 8) {
            return 'Password minimal 8 karakter.';
        }
        if (Database::run('SELECT 1 FROM users WHERE email = ?', [$d['email']])->fetch()) {
            return 'Email sudah terdaftar.';
        }
        Database::run(
            'INSERT INTO users (nama, email, password, no_hp, role) VALUES (?, ?, ?, ?, ?)',
            [$d['nama'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $d['no_hp'], $d['role']]
        );
        Log::catat('register', 'users', (int) Database::get()->lastInsertId(), 'Akun ' . $d['role'] . ' baru', (int) Database::get()->lastInsertId());
        return '';
    }

    public static function login(string $email, string $password): bool
    {
        $u = Database::run('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if (!$u || !password_verify($password, $u['password'])) {
            return false;
        }
        session_regenerate_id(true);
        unset($u['password']);
        $_SESSION['user'] = $u;
        Log::catat('login', 'users', $u['id_user']);
        return true;
    }

    public static function logout(): void
    {
        Log::catat('logout', 'users', self::id());
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return self::user()['id_user'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    /** Hanya peran yang disebut yang boleh membuka halaman. */
    public static function wajib(string ...$peran): void
    {
        if (!self::user()) {
            Helper::flash('Silakan masuk terlebih dahulu.', 'warning');
            Helper::redirect('login.php?kembali=' . urlencode($_SERVER['REQUEST_URI']));
        }
        if ($peran && !in_array(self::role(), $peran, true)) {
            http_response_code(403);
            Helper::flash('Anda tidak punya akses ke halaman itu.', 'danger');
            Helper::redirect('index.php');
        }
    }
}
