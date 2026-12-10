<?php
declare(strict_types=1);

/** أكواد التحقق: ٦ أرقام، متخزنة hashed، بصلاحية وحدود محاولات وحدود إرسال. */
final class Otp
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const MAX_SENDS_PER_PHONE = 3;   // في ١٥ دقيقة
    public const SEND_WINDOW_MINUTES = 15;
    public const MAX_SENDS_PER_IP = 10;     // في الساعة

    public static function recentSends(string $phone): int
    {
        $pdo = Database::pdo();
        $limit = date('Y-m-d H:i:s', time() - self::SEND_WINDOW_MINUTES * 60);
        $st = $pdo->prepare('SELECT COUNT(*) FROM otp_codes WHERE phone = ? AND created_at >= ?');
        $st->execute([$phone, $limit]);
        return (int)$st->fetchColumn();
    }

    public static function ipBlocked(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }
        $pdo = Database::pdo();
        $limit = date('Y-m-d H:i:s', time() - 3600);
        $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND username LIKE 'otp:%' AND created_at >= ?");
        $st->execute([$ip, $limit]);
        return (int)$st->fetchColumn() >= self::MAX_SENDS_PER_IP;
    }

    /** يبعت كود جديد. يرجّع ['ok'=>bool,'error'=>string,'otp_id'=>int] */
    public static function request(string $phone, string $purpose): array
    {
        $pdo = Database::pdo();
        if (self::recentSends($phone) >= self::MAX_SENDS_PER_PHONE) {
            return ['ok' => false, 'error' => 'بعتنالك أكواد كتير. استنى ربع ساعة وجرب تاني.', 'otp_id' => 0];
        }
        $ip = client_ip();
        if (self::ipBlocked($ip)) {
            return ['ok' => false, 'error' => 'محاولات كتير من الشبكة دي. جرب بعد شوية.', 'otp_id' => 0];
        }

        // نلغي أي كود قديم لسه شغال لنفس الغرض
        $pdo->prepare("UPDATE otp_codes SET used_at = ? WHERE phone = ? AND purpose = ? AND used_at IS NULL")
            ->execute([date('Y-m-d H:i:s'), $phone, $purpose]);

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO otp_codes (phone, purpose, code_hash, attempts, max_attempts, expires_at, created_at) VALUES (?,?,?,0,?,?,?)')
            ->execute([$phone, $purpose, password_hash($code, PASSWORD_DEFAULT), self::MAX_ATTEMPTS, date('Y-m-d H:i:s', time() + self::TTL_MINUTES * 60), $now]);
        $otpId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO login_attempts (ip, username, success, created_at) VALUES (?,?,1,?)')
            ->execute([$ip, 'otp:' . $phone, $now]);

        sms_gateway()->sendOtp($phone, $code, $purpose, $otpId);
        return ['ok' => true, 'error' => '', 'otp_id' => $otpId];
    }

    /** يتحقق من الكود. يرجّع ['ok'=>bool,'error'=>string] */
    public static function verify(string $phone, string $purpose, string $code): array
    {
        $pdo = Database::pdo();
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return ['ok' => false, 'error' => 'الكود ٦ أرقام.'];
        }
        $st = $pdo->prepare('SELECT * FROM otp_codes WHERE phone = ? AND purpose = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
        $st->execute([$phone, $purpose]);
        $row = $st->fetch();
        if (!$row) {
            return ['ok' => false, 'error' => 'مفيش كود شغال. اطلب كود جديد.'];
        }
        if (strtotime((string)$row['expires_at']) < time()) {
            return ['ok' => false, 'error' => 'الكود انتهت صلاحيته. اطلب كود جديد.'];
        }
        if ((int)$row['attempts'] >= (int)$row['max_attempts']) {
            return ['ok' => false, 'error' => 'الكود اتقفل بعد محاولات كتير. اطلب كود جديد.'];
        }
        if (!password_verify($code, (string)$row['code_hash'])) {
            $pdo->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$row['id']]);
            $left = (int)$row['max_attempts'] - (int)$row['attempts'] - 1;
            return ['ok' => false, 'error' => $left > 0 ? 'الكود غلط. فاضل ' . $left . ' محاولة.' : 'الكود اتقفل بعد محاولات كتير. اطلب كود جديد.'];
        }
        $pdo->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int)$row['id']]);
        $pdo->prepare("UPDATE otp_outbox SET status = 'used', sent_at = COALESCE(sent_at, ?) WHERE otp_id = ?")->execute([date('Y-m-d H:i:s'), (int)$row['id']]);
        return ['ok' => true, 'error' => ''];
    }

    /** طابور الإرسال اليدوي (اللوحة). */
    public static function queue(int $limit = 40): array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT o.*, c.purpose, c.expires_at, c.attempts, c.max_attempts, c.used_at
            FROM otp_outbox o JOIN otp_codes c ON c.id = o.otp_id
            ORDER BY o.id DESC LIMIT " . (int)$limit);
        $st->execute();
        return $st->fetchAll();
    }

    /** إعادة توليد كود من اللوحة لنفس الرقم والغرض. */
    public static function regenerate(int $otpId): ?string
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT * FROM otp_codes WHERE id = ?');
        $st->execute([$otpId]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE otp_codes SET code_hash = ?, attempts = 0, expires_at = ?, used_at = NULL WHERE id = ?')
            ->execute([password_hash($code, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + self::TTL_MINUTES * 60), $otpId]);
        $pdo->prepare("UPDATE otp_outbox SET code_text = ?, status = 'pending', sent_at = NULL, created_at = ? WHERE otp_id = ?")
            ->execute([$code, date('Y-m-d H:i:s'), $otpId]);
        return $code;
    }

    public static function markSent(int $otpId): void
    {
        Database::pdo()->prepare("UPDATE otp_outbox SET status = 'sent', sent_at = ? WHERE otp_id = ? AND status = 'pending'")
            ->execute([date('Y-m-d H:i:s'), $otpId]);
    }
}
