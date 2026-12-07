<?php
namespace SiAkad\Core;
use PDO;

final class Auth
{
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return self::user() !== null; }
    public static function attempt(string $username, string $password): bool {
        $stmt = Database::connection()->prepare('SELECT id_user, username, password_hash, nama_tampil, role, nidn, is_active FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]); $user = $stmt->fetch();
        if (!$user || !(int)$user['is_active'] || !password_verify($password, $user['password_hash'])) return false;
        session_regenerate_id(true);
        unset($user['password_hash'], $user['is_active']);
        $_SESSION['user'] = $user;
        return true;
    }
    public static function logout(): void { unset($_SESSION['user']); session_regenerate_id(true); }
    public static function requireLogin(): void { if (!self::check()) redirect('login'); }
    public static function requireRole(array $roles): void {
        self::requireLogin();
        if (!in_array(self::user()['role'] ?? '', $roles, true)) { http_response_code(403); render('errors/403', ['title' => 'Akses ditolak']); exit; }
    }
}
