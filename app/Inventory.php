<?php
declare(strict_types=1);

/**
 * مخزون واحد بالوزن لكل منتج/متغير:
 * شكاير مقفولة + جرامات سايبة، والحجز ٢٤ ساعة بيتم على الجرامات.
 * الجرامات دايمًا INT — مفيش كسور عشريّة.
 */
final class Inventory
{
    public const RESERVE_HOURS = 24;

    /** وزن الشيكارة الواحدة بالجرامات. المنتجات القديمة (مش بالوزن) = ١ جرام = وحدة واحدة. */
    public static function unitWeight(array $inv): int
    {
        $w = (int)($inv['unit_weight_grams'] ?? 0);
        return $w > 0 ? $w : 1;
    }

    public static function row(PDO $pdo, int $productId, ?int $variantId): array
    {
        $variantId = $variantId ?: 0;
        $st = $pdo->prepare('SELECT * FROM inventory WHERE product_id = ? AND variant_id = ?');
        $st->execute([$productId, $variantId]);
        $row = $st->fetch();
        if ($row) {
            // لو وزن الشيكارة اتحدد بعد إنشاء الصف، نزامنه
            if ((int)$row['unit_weight_grams'] === 0) {
                $w = 0;
                if ($variantId > 0) {
                    $q = $pdo->prepare('SELECT unit_weight_grams FROM product_variants WHERE id = ?');
                    $q->execute([$variantId]);
                    $w = (int)($q->fetchColumn() ?: 0);
                }
                if ($w === 0) {
                    $q = $pdo->prepare('SELECT unit_weight_grams FROM products WHERE id = ?');
                    $q->execute([$productId]);
                    $w = (int)($q->fetchColumn() ?: 0);
                }
                if ($w > 0) {
                    $pdo->prepare('UPDATE inventory SET unit_weight_grams = ?, updated_at = ? WHERE id = ?')
                        ->execute([$w, date('Y-m-d H:i:s'), (int)$row['id']]);
                    $row['unit_weight_grams'] = $w;
                }
            }
            return $row;
        }
        // أول مرة: نبني الصف من المخزون القديم
        $units = 0;
        $weight = 0;
        if ($variantId > 0) {
            $q = $pdo->prepare('SELECT stock, unit_weight_grams FROM product_variants WHERE id = ?');
            $q->execute([$variantId]);
            $v = $q->fetch() ?: ['stock' => 0, 'unit_weight_grams' => 0];
            $units = (int)$v['stock'];
            $weight = (int)($v['unit_weight_grams'] ?? 0);
        } else {
            $q = $pdo->prepare('SELECT stock, unit_weight_grams FROM products WHERE id = ?');
            $q->execute([$productId]);
            $p = $q->fetch() ?: ['stock' => 0, 'unit_weight_grams' => 0];
            $units = (int)$p['stock'];
            $weight = (int)($p['unit_weight_grams'] ?? 0);
        }
        $pdo->prepare('INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at) VALUES (?,?,?,?,0,0,?)')
            ->execute([$productId, $variantId, max(0, $units), max(0, $weight), date('Y-m-d H:i:s')]);
        $st->execute([$productId, $variantId]);
        return $st->fetch();
    }

    public static function totalGrams(array $inv): int
    {
        return (int)$inv['sealed_units'] * self::unitWeight($inv) + (int)$inv['loose_grams'];
    }

    public static function availableGrams(array $inv): int
    {
        return max(0, self::totalGrams($inv) - (int)$inv['reserved_grams']);
    }

    /** الشكاير المقفولة اللي ينفع تتباع دلوقتي (بعد خصم المحجوز). */
    public static function sealedAvailable(array $inv): int
    {
        $unit = self::unitWeight($inv);
        $sealedGrams = (int)$inv['sealed_units'] * $unit;
        $free = $sealedGrams - min((int)$inv['reserved_grams'], $sealedGrams);
        return max(0, intdiv(max(0, $free), $unit));
    }

    public static function looseAvailable(array $inv): int
    {
        return self::availableGrams($inv);
    }

    public static function gramsToMoney(int $grams, float $pricePerKg): float
    {
        return round($grams / 1000 * $pricePerKg, 2);
    }

    private static function save(PDO $pdo, int $productId, int $variantId, array $inv): void
    {
        $pdo->prepare('UPDATE inventory SET sealed_units = ?, unit_weight_grams = ?, loose_grams = ?, reserved_grams = ?, updated_at = ? WHERE id = ?')
            ->execute([max(0, (int)$inv['sealed_units']), max(0, (int)$inv['unit_weight_grams']), max(0, (int)$inv['loose_grams']), max(0, (int)$inv['reserved_grams']), date('Y-m-d H:i:s'), (int)$inv['id']]);
    }

    private static function move(PDO $pdo, int $productId, int $variantId, string $kind, int $unitsDelta, int $gramsDelta, array $after, string $note, ?int $orderId = null): void
    {
        $pdo->prepare('INSERT INTO stock_movements (product_id, variant_id, order_id, kind, units_delta, grams_delta, sealed_after, loose_after, note, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$productId, $variantId, $orderId, $kind, $unitsDelta, $gramsDelta, (int)$after['sealed_units'], (int)$after['loose_grams'], mb_substr($note, 0, 200), date('Y-m-d H:i:s')]);
    }

    /** بيع شيكارة مقفولة أو وزن سايب — مع فتح شكاير لو السايب مش كفاية. */
    public static function sell(PDO $pdo, int $productId, ?int $variantId, string $mode, int $qty, int $grams, string $note = '', ?int $orderId = null): void
    {
        $inv = self::row($pdo, $productId, $variantId);
        $unit = self::unitWeight($inv);
        if ($mode === 'loose') {
            $need = max(0, $grams);
            $opened = 0;
            while ((int)$inv['loose_grams'] < $need && (int)$inv['sealed_units'] > 0) {
                $inv['sealed_units'] = (int)$inv['sealed_units'] - 1;
                $inv['loose_grams'] = (int)$inv['loose_grams'] + $unit;
                $opened++;
            }
            $take = min($need, (int)$inv['loose_grams']);
            $inv['loose_grams'] = (int)$inv['loose_grams'] - $take;
            self::save($pdo, $productId, (int)$inv['variant_id'], $inv);
            self::move($pdo, $productId, (int)$inv['variant_id'], 'sale_loose', -$opened, -$take, $inv, $note ?: 'بيع بالوزن', $orderId);
            self::syncProductStock($pdo, $productId);
            return;
        }
        $units = max(0, $qty);
        $takeUnits = min($units, (int)$inv['sealed_units']);
        $inv['sealed_units'] = (int)$inv['sealed_units'] - $takeUnits;
        self::save($pdo, $productId, (int)$inv['variant_id'], $inv);
        self::move($pdo, $productId, (int)$inv['variant_id'], 'sale_sealed', -$takeUnits, 0, $inv, $note ?: 'بيع شيكارة مقفولة', $orderId);
        self::syncProductStock($pdo, $productId);
    }

    /** تعديل يدوي من اللوحة: sealed/loose بيتزوّدوا أو يتنقصوا. */
    public static function adjust(PDO $pdo, int $productId, ?int $variantId, int $sealedDelta, int $looseDelta, ?int $unitWeightGrams, string $note): array
    {
        $inv = self::row($pdo, $productId, $variantId);
        if ($unitWeightGrams !== null && $unitWeightGrams > 0) {
            $inv['unit_weight_grams'] = $unitWeightGrams;
        }
        $inv['sealed_units'] = max(0, (int)$inv['sealed_units'] + $sealedDelta);
        $inv['loose_grams']  = max(0, (int)$inv['loose_grams'] + $looseDelta);
        self::save($pdo, $productId, (int)$inv['variant_id'], $inv);
        self::move($pdo, $productId, (int)$inv['variant_id'], 'adjust', $sealedDelta, $looseDelta, $inv, $note ?: 'تعديل يدوي');
        self::syncProductStock($pdo, $productId);
        return $inv;
    }

    /** يحجز جرامات الطلب ٢٤ ساعة. */
    public static function reserveOrder(PDO $pdo, int $orderId): void
    {
        $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? AND reservation_state = 'none'");
        $st->execute([$orderId]);
        $items = $st->fetchAll();
        $now = date('Y-m-d H:i:s');
        foreach ($items as $it) {
            $inv = self::row($pdo, (int)$it['product_id'], $it['variant_id'] ? (int)$it['variant_id'] : null);
            $grams = $it['sell_mode'] === 'loose'
                ? (int)$it['weight_grams']
                : (int)$it['qty'] * self::unitWeight($inv);
            if ($grams <= 0) {
                continue;
            }
            $inv['reserved_grams'] = (int)$inv['reserved_grams'] + $grams;
            self::save($pdo, (int)$it['product_id'], (int)$inv['variant_id'], $inv);
            self::move($pdo, (int)$it['product_id'], (int)$inv['variant_id'], 'reserve', 0, $grams, $inv, 'حجز طلب ' . $orderId, $orderId);
            $pdo->prepare("UPDATE order_items SET reserved_grams = ?, reservation_state = 'held', reserved_at = ? WHERE id = ?")
                ->execute([$grams, $now, (int)$it['id']]);
        }
    }

    /** عند التأكيد: الحجز يتحول لخصم فعلي. */
    public static function commitOrder(PDO $pdo, int $orderId): void
    {
        $st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $st->execute([$orderId]);
        foreach ($st->fetchAll() as $it) {
            $pid = (int)$it['product_id'];
            $vid = $it['variant_id'] ? (int)$it['variant_id'] : null;
            $inv = self::row($pdo, $pid, $vid);
            if ($it['reservation_state'] === 'held') {
                $inv['reserved_grams'] = max(0, (int)$inv['reserved_grams'] - (int)$it['reserved_grams']);
                self::save($pdo, $pid, (int)$inv['variant_id'], $inv);
            }
            if ($it['reservation_state'] === 'consumed') {
                continue;
            }
            self::sell($pdo, $pid, $vid, (string)$it['sell_mode'], (int)$it['qty'], (int)$it['weight_grams'], 'تأكيد طلب ' . $orderId, $orderId);
            $pdo->prepare("UPDATE order_items SET reservation_state = 'consumed' WHERE id = ?")->execute([(int)$it['id']]);
        }
    }

    /** عند الإلغاء: الحجز يرجع للمخزون. */
    public static function releaseOrder(PDO $pdo, int $orderId, string $note = 'إلغاء الطلب'): void
    {
        $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? AND reservation_state = 'held'");
        $st->execute([$orderId]);
        foreach ($st->fetchAll() as $it) {
            $pid = (int)$it['product_id'];
            $vid = $it['variant_id'] ? (int)$it['variant_id'] : null;
            $inv = self::row($pdo, $pid, $vid);
            $inv['reserved_grams'] = max(0, (int)$inv['reserved_grams'] - (int)$it['reserved_grams']);
            self::save($pdo, $pid, (int)$inv['variant_id'], $inv);
            self::move($pdo, $pid, (int)$inv['variant_id'], 'release', 0, -(int)$it['reserved_grams'], $inv, $note, $orderId);
            $pdo->prepare("UPDATE order_items SET reservation_state = 'released' WHERE id = ?")->execute([(int)$it['id']]);
        }
    }

    /** عند إلغاء طلب اتأكد قبل كده: الكميات اللي اتباعت فعلاً بترجع للمخزون. */
    public static function returnOrder(PDO $pdo, int $orderId): void
    {
        $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? AND reservation_state = 'consumed'");
        $st->execute([$orderId]);
        foreach ($st->fetchAll() as $it) {
            $pid = (int)$it['product_id'];
            $vid = $it['variant_id'] ? (int)$it['variant_id'] : null;
            $inv = self::row($pdo, $pid, $vid);
            if ($it['sell_mode'] === 'loose') {
                $grams = max(0, (int)$it['weight_grams']);
                $inv['loose_grams'] = (int)$inv['loose_grams'] + $grams;
                self::save($pdo, $pid, (int)$inv['variant_id'], $inv);
                self::move($pdo, $pid, (int)$inv['variant_id'], 'return', 0, $grams, $inv, 'إلغاء طلب ' . $orderId, $orderId);
            } else {
                $units = max(0, (int)$it['qty']);
                $inv['sealed_units'] = (int)$inv['sealed_units'] + $units;
                self::save($pdo, $pid, (int)$inv['variant_id'], $inv);
                self::move($pdo, $pid, (int)$inv['variant_id'], 'return', $units, 0, $inv, 'إلغاء طلب ' . $orderId, $orderId);
            }
            self::syncProductStock($pdo, $pid);
            $pdo->prepare("UPDATE order_items SET reservation_state = 'returned' WHERE id = ?")->execute([(int)$it['id']]);
        }
    }

    /** حجوزات عدّت ٢٤ ساعة على طلبات لسه ما اتأكدتش بترجع للمخزون. */
    public static function expireReservations(PDO $pdo): int
    {
        $limit = date('Y-m-d H:i:s', time() - self::RESERVE_HOURS * 3600);
        $st = $pdo->prepare("SELECT DISTINCT order_id FROM order_items WHERE reservation_state = 'held' AND reserved_at IS NOT NULL AND reserved_at < ?");
        $st->execute([$limit]);
        $n = 0;
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $orderId) {
            $q = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
            $q->execute([(int)$orderId]);
            $status = (string)$q->fetchColumn();
            if (in_array($status, ['pending'], true)) {
                self::releaseOrder($pdo, (int)$orderId, 'انتهت مدة الحجز (٢٤ ساعة)');
                $n++;
            }
        }
        return $n;
    }

    /** نخلي products.stock / product_variants.stock متزامنين مع الشكاير المقفولة (توافق مع الكود القديم). */
    public static function syncProductStock(PDO $pdo, int $productId): void
    {
        $pdo->prepare('UPDATE products SET stock = COALESCE((SELECT sealed_units FROM inventory WHERE product_id = ? AND variant_id = 0), stock) WHERE id = ?')
            ->execute([$productId, $productId]);
        $st = $pdo->prepare('SELECT id, sealed_units FROM inventory WHERE product_id = ? AND variant_id > 0');
        $st->execute([$productId]);
        $upd = $pdo->prepare('UPDATE product_variants SET stock = ? WHERE id = ?');
        foreach ($st->fetchAll() as $r) {
            $upd->execute([(int)$r['sealed_units'], (int)$r['id']]);
        }
    }

    public static function movements(PDO $pdo, int $productId, int $limit = 40): array
    {
        $st = $pdo->prepare('SELECT * FROM stock_movements WHERE product_id = ? ORDER BY id DESC LIMIT ' . (int)$limit);
        $st->execute([$productId]);
        return $st->fetchAll();
    }

    public static function kindLabel(string $kind): string
    {
        return [
            'sale_sealed' => 'بيع مقفول',
            'sale_loose'  => 'بيع بالوزن',
            'adjust'      => 'تعديل يدوي',
            'reserve'     => 'حجز طلب',
            'release'     => 'فك حجز',
            'return'      => 'مرتجع إلغاء',
        ][$kind] ?? $kind;
    }
}
