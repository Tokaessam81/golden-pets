<?php
declare(strict_types=1);

/** حساب العميل: الهوية رقم الموبايل المتطبع + كلمة سر. */
final class Customer
{
    public static function current(): ?array
    {
        $id = (int)($_SESSION['cid'] ?? 0);
        return $id > 0 ? self::byId($id) : null;
    }

    public static function login(array $c): void
    {
        $_SESSION['cid'] = (int)$c['id'];
        session_regenerate_id(true);
    }

    public static function logout(): void
    {
        unset($_SESSION['cid']);
    }

    public static function byId(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM customers WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function byPhone(string $phone): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM customers WHERE phone = ?');
        $st->execute([normalize_phone($phone)]);
        return $st->fetch() ?: null;
    }

    public static function create(string $phone, string $name, string $password): int
    {
        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO customers (phone, name, password_hash, created_at, updated_at) VALUES (?,?,?,?,?)')
            ->execute([normalize_phone($phone), $name, password_hash($password, PASSWORD_DEFAULT), $now, $now]);
        return (int)$pdo->lastInsertId();
    }

    public static function markVerified(int $id): void
    {
        Database::pdo()->prepare('UPDATE customers SET verified_at = ?, updated_at = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $id]);
    }

    public static function setPassword(int $id, string $password): void
    {
        Database::pdo()->prepare('UPDATE customers SET password_hash = ?, updated_at = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), $id]);
    }

    public static function addresses(int $customerId): array
    {
        $st = Database::pdo()->prepare('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
        $st->execute([$customerId]);
        return $st->fetchAll();
    }

    public static function address(int $id, int $customerId): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM customer_addresses WHERE id = ? AND customer_id = ?');
        $st->execute([$id, $customerId]);
        return $st->fetch() ?: null;
    }

    public static function saveAddress(int $customerId, array $in, int $id = 0): int
    {
        $pdo = Database::pdo();
        $fields = [
            'label'       => mb_substr(trim((string)($in['label'] ?? '')), 0, 40),
            'receiver'    => mb_substr(trim((string)($in['receiver'] ?? '')), 0, 120),
            'phone'       => normalize_phone((string)($in['phone'] ?? '')),
            'governorate' => (string)($in['governorate'] ?? ''),
            'city'        => mb_substr(trim((string)($in['city'] ?? '')), 0, 80),
            'address'     => mb_substr(trim((string)($in['address'] ?? '')), 0, 300),
            'notes'       => mb_substr(trim((string)($in['notes'] ?? '')), 0, 300),
        ];
        if ($id > 0 && self::address($id, $customerId)) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
            $pdo->prepare("UPDATE customer_addresses SET $set WHERE id = ? AND customer_id = ?")
                ->execute([...array_values($fields), $id, $customerId]);
            return $id;
        }
        $now = date('Y-m-d H:i:s');
        $cols = implode(', ', array_keys($fields));
        $ph = implode(', ', array_fill(0, count($fields), '?'));
        $pdo->prepare("INSERT INTO customer_addresses (customer_id, $cols, is_default, created_at) VALUES (?, $ph, 0, ?)")
            ->execute([$customerId, ...array_values($fields), $now]);
        $newId = (int)$pdo->lastInsertId();
        $chk = $pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ? AND is_default = 1');
        $chk->execute([$customerId]);
        if ((int)$chk->fetchColumn() === 0) {
            $pdo->prepare('UPDATE customer_addresses SET is_default = 1 WHERE id = ?')->execute([$newId]);
        }
        return $newId;
    }

    public static function deleteAddress(int $id, int $customerId): void
    {
        Database::pdo()->prepare('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?')->execute([$id, $customerId]);
    }

    public static function setDefaultAddress(int $id, int $customerId): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?')->execute([$customerId]);
        $pdo->prepare('UPDATE customer_addresses SET is_default = 1 WHERE id = ? AND customer_id = ?')->execute([$id, $customerId]);
    }

    public static function orders(int $customerId, int $limit = 50): array
    {
        $st = Database::pdo()->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT ' . (int)$limit);
        $st->execute([$customerId]);
        return $st->fetchAll();
    }

    /** طلب بتاع العميل ده بس. */
    public static function order(int $orderId, int $customerId): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
        $st->execute([$orderId, $customerId]);
        return $st->fetch() ?: null;
    }
}
