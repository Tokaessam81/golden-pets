<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION['admin_id'])) {
            return null;
        }
        static $user = null;
        if ($user === null) {
            $st = Database::pdo()->prepare('SELECT id, username, display_name, last_login_at, role FROM admin_users WHERE id = ?');
            $st->execute([$_SESSION['admin_id']]);
            $user = $st->fetch() ?: null;
        }
        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public const ROLES = ['owner' => 'مالك', 'manager' => 'مدير', 'viewer' => 'مشاهدة فقط'];

    public static function role(): string
    {
        $u = self::user();
        $r = (string)($u['role'] ?? 'owner');
        return isset(self::ROLES[$r]) ? $r : 'viewer';
    }

    public static function isOwner(): bool
    {
        return self::role() === 'owner';
    }

    /** المشاهدة فقط ما بيعملش أي تعديل. */
    public static function canManage(): bool
    {
        return in_array(self::role(), ['owner', 'manager'], true);
    }

    /** الأدوار والإعدادات الحساسة للمالك بس. */
    public static function requireOwner(): void
    {
        self::require();
        if (!self::isOwner()) {
            flash('error', 'الإجراء ده للمالك بس.');
            redirect('/admin');
        }
    }

    public static function requireManage(): void
    {
        self::require();
        if (!self::canManage()) {
            flash('error', 'حسابك للعرض بس، مش مسموح تعدّل.');
            redirect('/admin');
        }
    }

    public static function require(): void
    {
        if (!self::check()) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '/admin';
            flash('error', 'لازم تسجل الدخول الأول.');
            redirect('/admin/login');
        }
    }

    /** عدد المحاولات الفاشلة في آخر ربع ساعة لنفس الـ IP. */
    public static function tooManyAttempts(): bool
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at >= ?');
        $st->execute([client_ip(), date('Y-m-d H:i:s', time() - 900)]);
        return (int)$st->fetchColumn() >= 8;
    }

    public static function attempt(string $username, string $password): bool
    {
        $pdo = Database::pdo();
        if (self::tooManyAttempts()) {
            return false;
        }
        $st = $pdo->prepare('SELECT * FROM admin_users WHERE username = ?');
        $st->execute([$username]);
        $user = $st->fetch();
        $ok = $user && password_verify($password, $user['password_hash']);
        $pdo->prepare('INSERT INTO login_attempts (ip, username, success, created_at) VALUES (?,?,?,?)')
            ->execute([client_ip(), mb_substr($username, 0, 60), $ok ? 1 : 0, date('Y-m-d H:i:s')]);
        if (!$ok) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$user['id'];
        $pdo->prepare('UPDATE admin_users SET last_login_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $user['id']]);
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id']);
        session_regenerate_id(true);
    }
}
