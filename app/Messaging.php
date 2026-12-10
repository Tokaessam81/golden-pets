<?php
declare(strict_types=1);

/** رسائل الطلبات: قوالب قصيرة + سجل + طابور المانوال. */
final class Messaging
{
    /** ٧٠ حرف للجزء الواحد (SMS لاتيني/عربي مختلط). */
    public const CHARS_PER_PART = 70;

    public static function templates(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM sms_templates' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY id ASC';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function template(string $key): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM sms_templates WHERE tkey = ? AND active = 1');
        $st->execute([$key]);
        return $st->fetch() ?: null;
    }

    public static function saveTemplate(string $key, string $body, int $active = 1): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM sms_templates WHERE tkey = ?');
        $st->execute([$key]);
        if ((int)$st->fetchColumn() > 0) {
            $pdo->prepare('UPDATE sms_templates SET body = ?, active = ?, updated_at = ? WHERE tkey = ?')
                ->execute([mb_substr($body, 0, 300), $active, date('Y-m-d H:i:s'), $key]);
        } else {
            $pdo->prepare('INSERT INTO sms_templates (tkey, body, active, updated_at) VALUES (?,?,?,?)')
                ->execute([$key, mb_substr($body, 0, 300), $active, date('Y-m-d H:i:s')]);
        }
    }

    /** استبدال المتغيرات {name} {code} {total} {shop}. */
    public static function render(string $body, array $vars): string
    {
        $map = [
            '{name}'  => (string)($vars['name'] ?? ''),
            '{code}'  => (string)($vars['code'] ?? ''),
            '{total}' => (string)($vars['total'] ?? ''),
            '{shop}'  => (string)($vars['shop'] ?? setting('shop_name', 'جولدن بيتس')),
        ];
        $out = strtr($body, $map);
        // أي متغير مش معروف يتشال بدل ما يتبعت للعميل زي ما هو
        $out = (string)preg_replace('/\{[a-z_]+\}/u', '', $out);
        $out = (string)preg_replace('/[ \t]{2,}/u', ' ', $out);
        return trim($out);
    }

    /** عدد الأجزاء المفوترة: كل ٧٠ حرف جزء. */
    public static function parts(string $text): int
    {
        $len = mb_strlen($text);
        return $len <= 0 ? 0 : (int)ceil($len / self::CHARS_PER_PART);
    }

    /** يسجل رسالة ويبعتها عبر البوابة الحالية (مانوال = طابور في اللوحة). */
    public static function queue(string $phone, string $key, string $body, array $meta = []): int
    {
        $pdo = Database::pdo();
        $kind = ($meta['kind'] ?? 'transactional') === 'marketing' ? 'marketing' : 'transactional';
        $pdo->prepare('INSERT INTO sms_log (phone, tkey, body, parts, status, kind, order_id, customer_id, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([
                $phone, $key, mb_substr($body, 0, 400), self::parts($body), 'pending', $kind,
                $meta['order_id'] ?? null, $meta['customer_id'] ?? null, date('Y-m-d H:i:s'),
            ]);
        return (int)$pdo->lastInsertId();
    }

    public static function markSent(int $id): void
    {
        Database::pdo()->prepare("UPDATE sms_log SET status = 'sent', sent_at = ? WHERE id = ? AND status = 'pending'")
            ->execute([date('Y-m-d H:i:s'), $id]);
    }

    public static function log(int $limit = 100, ?string $status = null): array
    {
        $pdo = Database::pdo();
        if ($status !== null) {
            $st = $pdo->prepare('SELECT * FROM sms_log WHERE status = ? ORDER BY id DESC LIMIT ' . (int)$limit);
            $st->execute([$status]);
            return $st->fetchAll();
        }
        return $pdo->query('SELECT * FROM sms_log ORDER BY id DESC LIMIT ' . (int)$limit)->fetchAll();
    }

    /** رسالة حالة الطلب: بتتسجل دايمًا (معاملات مش تسويق). */
    public static function orderStatus(int $orderId, string $status): ?int
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $st->execute([$orderId]);
        $o = $st->fetch();
        if (!$o) {
            return null;
        }
        $key = 'order_' . $status;
        $tpl = self::template($key);
        if (!$tpl) {
            return null;
        }
        $body = self::render((string)$tpl['body'], [
            'name'  => (string)$o['customer_name'],
            'code'  => (string)$o['code'],
            'total' => money($o['total']),
        ]);
        return self::queue((string)$o['phone'], $key, $body, [
            'kind' => 'transactional',
            'order_id' => $orderId,
            'customer_id' => $o['customer_id'] ? (int)$o['customer_id'] : null,
        ]);
    }

    /** رسالة تسويقية: بترفض أي عميل من غير موافقة سارية. */
    public static function marketing(string $body, array $customers): array
    {
        $sent = 0;
        $skipped = 0;
        foreach ($customers as $c) {
            if (!Consent::canSendMarketing((int)$c['id'])) {
                $skipped++;
                continue;
            }
            $text = self::render($body, ['name' => (string)($c['name'] ?? '')]);
            self::queue((string)$c['phone'], 'marketing', $text, ['kind' => 'marketing', 'customer_id' => (int)$c['id']]);
            $sent++;
        }
        return ['sent' => $sent, 'skipped' => $skipped];
    }
}

/** الموافقات: آخر صف لكل عميل هو اللي بيحدد. */
final class Consent
{
    public const SOURCES = ['checkout', 'account', 'unsubscribe', 'admin'];

    public static function grant(int $customerId, string $phone, string $source, int $granted = 1): void
    {
        Database::pdo()->prepare('INSERT INTO consents (customer_id, phone, channel, granted, source, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$customerId, $phone, 'sms', $granted ? 1 : 0, in_array($source, self::SOURCES, true) ? $source : 'checkout', date('Y-m-d H:i:s')]);
    }

    public static function state(int $customerId): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM consents WHERE customer_id = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$customerId]);
        $r = $st->fetch();
        return $r ?: null;
    }

    public static function canSendMarketing(int $customerId): bool
    {
        if ($customerId <= 0) {
            return false;
        }
        $s = self::state($customerId);
        return $s !== null && (int)$s['granted'] === 1;
    }

    public static function optedIn(int $customerId): bool
    {
        return self::canSendMarketing($customerId);
    }

    public static function token(int $customerId): string
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT marketing_token FROM customers WHERE id = ?');
        $st->execute([$customerId]);
        $t = (string)($st->fetchColumn() ?: '');
        if ($t === '') {
            $t = bin2hex(random_bytes(12));
            $pdo->prepare('UPDATE customers SET marketing_token = ? WHERE id = ?')->execute([$t, $customerId]);
        }
        return $t;
    }

    public static function byToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $st = Database::pdo()->prepare('SELECT * FROM customers WHERE marketing_token = ?');
        $st->execute([$token]);
        return $st->fetch() ?: null;
    }

    public static function optedOutCount(): int
    {
        return (int)Database::pdo()->query("SELECT COUNT(*) FROM customers c WHERE (SELECT granted FROM consents s WHERE s.customer_id = c.id ORDER BY s.id DESC LIMIT 1) = 0")->fetchColumn();
    }
}
