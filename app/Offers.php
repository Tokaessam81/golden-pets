<?php
declare(strict_types=1);

/**
 * محرك العروض: خصومات تلقائية (أول طلب / منتج / تصنيف / إجمالي السلة)
 * + الكوبونات (نفس الجدول، بكود). الحساب هنا مركزي عشان السلة والدفع والطلب يتفقوا.
 */
final class Offers
{
    public const TYPES = [
        'first_order' => 'أول طلب',
        'product'     => 'منتج',
        'category'    => 'تصنيف',
        'cart_total'  => 'إجمالي السلة',
    ];

    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM discounts' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY priority DESC, id DESC';
        $rows = Database::pdo()->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['targets'] = self::targets((int)$r['id']);
        }
        return $rows;
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM discounts WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        $r['targets'] = self::targets($id);
        return $r;
    }

    public static function targets(int $discountId): array
    {
        $st = Database::pdo()->prepare('SELECT target_type, target_id FROM discount_targets WHERE discount_id = ?');
        $st->execute([$discountId]);
        return $st->fetchAll();
    }

    /** ينشئ أو يعدّل عرض ويستبدل أهدافه. */
    public static function save(array $in): array
    {
        $pdo = Database::pdo();
        $id = (int)($in['id'] ?? 0);
        $title = trim((string)($in['title'] ?? ''));
        $type = isset(self::TYPES[$in['type'] ?? '']) ? (string)$in['type'] : 'cart_total';
        $valueType = ($in['value_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $value = max(0, (float)($in['value'] ?? 0));
        $minTotal = max(0, (float)($in['min_total'] ?? 0));
        $starts = trim((string)($in['starts_at'] ?? '')) ?: null;
        $ends = trim((string)($in['ends_at'] ?? '')) ?: null;
        $active = !empty($in['active']) ? 1 : 0;
        $stackable = !empty($in['stackable']) ? 1 : 0;
        $priority = (int)($in['priority'] ?? 0);
        $code = strtoupper(trim((string)($in['coupon_code'] ?? '')));
        $maxUses = max(0, (int)($in['max_uses'] ?? 0));

        if ($title === '') {
            return ['ok' => false, 'error' => 'اكتب اسم العرض.', 'id' => 0];
        }
        if ($value <= 0) {
            return ['ok' => false, 'error' => 'قيمة الخصم لازم تكون أكبر من صفر.', 'id' => 0];
        }
        if ($valueType === 'percent' && $value > 100) {
            return ['ok' => false, 'error' => 'النسبة لازم تكون ١٠٠ أو أقل.', 'id' => 0];
        }
        if ($code !== '' && !preg_match('/^[A-Z0-9\-_]{3,40}$/', $code)) {
            return ['ok' => false, 'error' => 'كود الكوبون حروف إنجليزي وأرقام بس.', 'id' => 0];
        }
        if ($code !== '') {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM discounts WHERE coupon_code = ? AND id <> ?');
            $chk->execute([$code, $id]);
            if ((int)$chk->fetchColumn() > 0) {
                return ['ok' => false, 'error' => 'الكود ده مستخدم في عرض تاني.', 'id' => 0];
            }
        }

        $fields = [
            'title' => $title, 'type' => $type, 'value_type' => $valueType, 'value' => $value,
            'min_total' => $minTotal, 'starts_at' => $starts, 'ends_at' => $ends, 'active' => $active,
            'stackable' => $stackable, 'priority' => $priority, 'coupon_code' => $code !== '' ? $code : null,
            'max_uses' => $maxUses,
        ];
        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
                $pdo->prepare("UPDATE discounts SET $set WHERE id = ?")->execute([...array_values($fields), $id]);
            } else {
                $fields['uses'] = 0;
                $fields['created_at'] = date('Y-m-d H:i:s');
                $cols = implode(', ', array_keys($fields));
                $ph = implode(', ', array_fill(0, count($fields), '?'));
                $pdo->prepare("INSERT INTO discounts ($cols) VALUES ($ph)")->execute(array_values($fields));
                $id = (int)$pdo->lastInsertId();
            }
            $pdo->prepare('DELETE FROM discount_targets WHERE discount_id = ?')->execute([$id]);
            if (in_array($type, ['product', 'category'], true)) {
                $ins = $pdo->prepare('INSERT INTO discount_targets (discount_id, target_type, target_id) VALUES (?,?,?)');
                foreach ((array)($in['targets'] ?? []) as $tid) {
                    $tid = (int)$tid;
                    if ($tid > 0) {
                        $ins->execute([$id, $type === 'product' ? 'product' : 'category', $tid]);
                    }
                }
            }
            $pdo->commit();
            return ['ok' => true, 'error' => '', 'id' => $id];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'حصلت مشكلة، جرب تاني.', 'id' => 0];
        }
    }

    public static function delete(int $id): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM discount_targets WHERE discount_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM discounts WHERE id = ?')->execute([$id]);
    }

    public static function useCoupon(int $id): void
    {
        Database::pdo()->prepare('UPDATE discounts SET uses = uses + 1 WHERE id = ?')->execute([$id]);
    }

    /** أول طلب = مفيش طلب مؤكد قبل كده. الضيوف ما بياخدوش العرض ده. */
    public static function isFirstOrder(?array $customer): bool
    {
        if (!$customer || empty($customer['id'])) {
            return false;
        }
        $st = Database::pdo()->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status IN ('confirmed','shipped','delivered')");
        $st->execute([(int)$customer['id']]);
        return (int)$st->fetchColumn() === 0;
    }

    /** كوبون بالكود: نفس محرك العروض، بشرط الكود والحد الأقصى للاستخدام. */
    public static function coupon(string $code): ?array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }
        $st = Database::pdo()->prepare('SELECT * FROM discounts WHERE coupon_code = ? AND active = 1');
        $st->execute([$code]);
        $d = $st->fetch();
        if (!$d) {
            return null;
        }
        $now = date('Y-m-d H:i:s');
        if (!empty($d['starts_at']) && $d['starts_at'] > $now) {
            return null;
        }
        if (!empty($d['ends_at']) && $d['ends_at'] < $now) {
            return null;
        }
        if ((int)$d['max_uses'] > 0 && (int)$d['uses'] >= (int)$d['max_uses']) {
            return null;
        }
        return $d;
    }

    private static function isLive(array $d): bool
    {
        if ((int)$d['active'] !== 1) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        if (!empty($d['starts_at']) && $d['starts_at'] > $now) {
            return false;
        }
        if (!empty($d['ends_at']) && $d['ends_at'] < $now) {
            return false;
        }
        if ((int)$d['max_uses'] > 0 && (int)$d['uses'] >= (int)$d['max_uses']) {
            return false;
        }
        return true;
    }

    /** المبلغ اللي الخصم بيمسّه: السلة كلها أو سطور المنتجات/التصنيف. */
    private static function baseFor(array $d, array $items, float $subtotal): float
    {
        if ($d['type'] === 'product' || $d['type'] === 'category') {
            $ids = array_map(fn($t) => (int)$t['target_id'], self::targets((int)$d['id']));
            if (!$ids) {
                return 0.0;
            }
            $sum = 0.0;
            foreach ($items as $it) {
                $hit = $d['type'] === 'product'
                    ? in_array((int)$it['id'], $ids, true)
                    : in_array((int)($it['category_id'] ?? 0), $ids, true);
                if ($hit) {
                    $sum += (float)$it['total'];
                }
            }
            return round($sum, 2);
        }
        return round($subtotal, 2);
    }

    private static function amountFor(array $d, float $base): float
    {
        if ($base <= 0) {
            return 0.0;
        }
        if ($d['value_type'] === 'percent') {
            return round($base * ((float)$d['value'] / 100), 2);
        }
        return round(min((float)$d['value'], $base), 2);
    }

    /**
     * الخصومات الفعلية على السلة.
     * القاعدة: خصم واحد غير قابل للتجميع (الأكبر) + كل الخصومات القابلة للتجميع فوقه،
     * والكوبون بيتحسب لوحده، والإجمالي ما يعديش إجمالي السلة.
     */
    public static function forCart(array $items, float $subtotal, ?array $customer, ?string $couponCode = null): array
    {
        $subtotal = round($subtotal, 2);
        $rows = Database::pdo()->query('SELECT * FROM discounts ORDER BY priority DESC, id ASC')->fetchAll();
        $lines = [];
        $best = null;
        $stack = [];
        foreach ($rows as $d) {
            if (!self::isLive($d)) {
                continue;
            }
            if ((string)($d['coupon_code'] ?? '') !== '') {
                continue; // الكوبونات بتتحسب لوحدها
            }
            if ($d['type'] === 'first_order' && !self::isFirstOrder($customer)) {
                continue;
            }
            if ($subtotal < (float)$d['min_total']) {
                continue;
            }
            $amount = self::amountFor($d, self::baseFor($d, $items, $subtotal));
            if ($amount <= 0) {
                continue;
            }
            $row = ['id' => (int)$d['id'], 'title' => (string)$d['title'], 'amount' => $amount, 'type' => (string)$d['type'], 'kind' => 'auto'];
            if ((int)$d['stackable'] === 1) {
                $stack[] = $row;
            } elseif ($best === null || $amount > $best['amount']) {
                $best = $row;
            }
        }
        $total = 0.0;
        if ($best !== null) {
            $lines[] = $best;
            $total += $best['amount'];
        }
        foreach ($stack as $row) {
            $lines[] = $row;
            $total += $row['amount'];
        }
        if ($couponCode) {
            $c = self::coupon($couponCode);
            if ($c && $subtotal >= (float)$c['min_total']) {
                $amount = self::amountFor($c, $subtotal);
                if ($amount > 0) {
                    $lines[] = ['id' => (int)$c['id'], 'title' => (string)$c['title'], 'amount' => $amount, 'type' => 'coupon', 'kind' => 'coupon', 'code' => (string)$c['coupon_code']];
                    $total += $amount;
                }
            }
        }
        $total = round(min($total, $subtotal), 2);
        return ['lines' => $lines, 'total' => $total, 'subtotal' => $subtotal];
    }

    /** شارات الخصم على المنتجات: رقم المنتج => نسبة أو مبلغ. */
    public static function badges(?array $customer): array
    {
        $out = [];
        foreach (Database::pdo()->query('SELECT * FROM discounts ORDER BY priority DESC')->fetchAll() as $d) {
            if (!self::isLive($d) || !in_array($d['type'], ['product', 'category'], true)) {
                continue;
            }
            if ((string)($d['coupon_code'] ?? '') !== '') {
                continue;
            }
            if ($d['type'] === 'first_order' && !self::isFirstOrder($customer)) {
                continue;
            }
            foreach (self::targets((int)$d['id']) as $t) {
                $key = $d['type'] === 'product' ? (int)$t['target_id'] : 0;
                if ($key > 0) {
                    $out[$key] = $d['value_type'] === 'percent' ? ['percent' => (float)$d['value']] : ['fixed' => (float)$d['value']];
                }
            }
            if ($d['type'] === 'category') {
                $ids = array_map(fn($t) => (int)$t['target_id'], self::targets((int)$d['id']));
                if ($ids) {
                    $in = implode(',', array_fill(0, count($ids), '?'));
                    $st = Database::pdo()->prepare("SELECT id FROM products WHERE category_id IN ($in)");
                    $st->execute($ids);
                    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                        $out[(int)$pid] = $d['value_type'] === 'percent' ? ['percent' => (float)$d['value']] : ['fixed' => (float)$d['value']];
                    }
                }
            }
        }
        return $out;
    }

    /** هل في عرض أول طلب شغال دلوقتي؟ */
    public static function hasFirstOrderOffer(): bool
    {
        $st = Database::pdo()->query("SELECT COUNT(*) FROM discounts WHERE type = 'first_order' AND active = 1");
        return (int)$st->fetchColumn() > 0;
    }
}
