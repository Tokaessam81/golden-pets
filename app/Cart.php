<?php
declare(strict_types=1);

/** سلة المشتريات محفوظة في السيشن. */
final class Cart
{
    private static function bag(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    private static function save(array $bag): void
    {
        $_SESSION['cart'] = $bag;
    }

    public static function key(int $productId, ?int $variantId): string
    {
        return $productId . '-' . ($variantId ?? 0);
    }

    public static function add(int $productId, ?int $variantId, int $qty): void
    {
        $qty = max(1, min(20, $qty));
        $bag = self::bag();
        $key = self::key($productId, $variantId);
        $bag[$key] = min(20, ($bag[$key] ?? 0) + $qty);
        self::save($bag);
    }

    public static function setQty(string $key, int $qty): void
    {
        $bag = self::bag();
        if (!isset($bag[$key])) {
            return;
        }
        if ($qty <= 0) {
            unset($bag[$key]);
        } else {
            $bag[$key] = min(20, $qty);
        }
        self::save($bag);
    }

    public static function remove(string $key): void
    {
        $bag = self::bag();
        unset($bag[$key]);
        self::save($bag);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart'], $_SESSION['coupon']);
    }

    /** يرجّع العناصر مع بيانات المنتج من الداتابيز. */
    public static function items(): array
    {
        $bag = self::bag();
        if (!$bag) {
            return [];
        }
        $out = [];
        $pdo = Database::pdo();
        foreach ($bag as $key => $qty) {
            [$pid, $vid] = array_map('intval', explode('-', $key) + [0, 0]);
            $st = $pdo->prepare('SELECT p.id, p.name, p.slug, p.price, p.image, p.stock, p.active FROM products p WHERE p.id = ?');
            $st->execute([$pid]);
            $p = $st->fetch();
            if (!$p || (int)$p['active'] !== 1) {
                continue;
            }
            $price = (float)$p['price'];
            $label = '';
            $stock = (int)$p['stock'];
            if ($vid > 0) {
                $vs = $pdo->prepare('SELECT * FROM product_variants WHERE id = ? AND product_id = ?');
                $vs->execute([$vid, $pid]);
                $v = $vs->fetch();
                if (!$v) {
                    continue;
                }
                $price = (float)$v['price'];
                $label = (string)$v['label'];
                $stock = (int)$v['stock'];
            }
            $qty = min($qty, max(1, $stock));
            $out[] = [
                'key'     => $key,
                'id'      => (int)$p['id'],
                'name'    => $p['name'],
                'slug'    => $p['slug'],
                'image'   => $p['image'],
                'variant' => $label,
                'variant_id' => $vid ?: null,
                'price'   => $price,
                'qty'     => $qty,
                'stock'   => $stock,
                'total'   => $price * $qty,
            ];
        }
        return $out;
    }

    public static function subtotal(): float
    {
        $sum = 0.0;
        foreach (self::items() as $it) {
            $sum += $it['total'];
        }
        return $sum;
    }

    public static function count(): int
    {
        return array_sum(self::bag());
    }

    public static function coupon(): ?array
    {
        $code = $_SESSION['coupon'] ?? null;
        if (!$code) {
            return null;
        }
        $c = db_coupon((string)$code);
        return $c ?: null;
    }

    public static function discount(float $subtotal): float
    {
        $c = self::coupon();
        if (!$c) {
            return 0.0;
        }
        if ($subtotal < (float)$c['min_total']) {
            return 0.0;
        }
        $d = $c['type'] === 'percent' ? $subtotal * ((float)$c['value'] / 100) : (float)$c['value'];
        return round(min($d, $subtotal), 2);
    }
}
