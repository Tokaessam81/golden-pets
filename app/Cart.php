<?php
declare(strict_types=1);

/** سلة المشتريات محفوظة في السيشن — بتشيل شكاير مقفولة و/أو وزن سايب. */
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

    /** مفتاح السطر: مقفول = pid-vid ، سايب = pid-vid-wالجرامات */
    public static function key(int $productId, ?int $variantId, string $mode = 'sealed', int $grams = 0): string
    {
        $base = $productId . '-' . ($variantId ?? 0);
        return $mode === 'loose' ? $base . '-w' . max(0, $grams) : $base;
    }

    public static function add(int $productId, ?int $variantId, int $qty, string $mode = 'sealed', int $grams = 0): void
    {
        $bag = self::bag();
        $key = self::key($productId, $variantId, $mode, $grams);
        if ($mode === 'loose') {
            $bag[$key] = ['mode' => 'loose', 'qty' => 1, 'grams' => max(0, $grams)];
        } else {
            $prev = $bag[$key] ?? null;
            $was = is_array($prev) ? (int)$prev['qty'] : (int)$prev;
            $bag[$key] = ['mode' => 'sealed', 'qty' => min(20, max(0, $was) + max(1, min(20, $qty))), 'grams' => 0];
        }
        self::save($bag);
    }

    public static function setQty(string $key, int $qty): void
    {
        $bag = self::bag();
        if (!isset($bag[$key])) {
            return;
        }
        $line = is_array($bag[$key]) ? $bag[$key] : ['mode' => 'sealed', 'qty' => (int)$bag[$key], 'grams' => 0];
        if ($line['mode'] === 'loose') {
            if ($qty <= 0) {
                unset($bag[$key]);
            }
            self::save($bag);
            return;
        }
        if ($qty <= 0) {
            unset($bag[$key]);
        } else {
            $line['qty'] = min(20, $qty);
            $bag[$key] = $line;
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

    /** يرجّع العناصر مع بيانات المنتج والمتغير من الداتابيز. */
    public static function items(): array
    {
        $bag = self::bag();
        if (!$bag) {
            return [];
        }
        $out = [];
        $pdo = Database::pdo();
        foreach ($bag as $key => $line) {
            if (!is_array($line)) {
                $line = ['mode' => 'sealed', 'qty' => (int)$line, 'grams' => 0];
            }
            [$pid, $vid] = array_map('intval', explode('-', (string)$key) + [0, 0]);
            $st = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?');
            $st->execute([$pid]);
            $p = $st->fetch();
            if (!$p || (int)$p['active'] !== 1) {
                continue;
            }
            $price = (float)$p['price'];
            $label = '';
            $stock = (int)$p['stock'];
            $mode = $line['mode'] === 'loose' ? 'loose' : 'sealed';
            $grams = (int)$line['grams'];
            $unitWeight = (int)$p['unit_weight_grams'];
            $pricePerKg = (float)$p['price_per_kg'];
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
                if ((int)$v['unit_weight_grams'] > 0) {
                    $unitWeight = (int)$v['unit_weight_grams'];
                }
                if ((float)$v['price_per_kg'] > 0) {
                    $pricePerKg = (float)$v['price_per_kg'];
                }
            }
            $qty = 1;
            if ($mode === 'loose') {
                if ($grams <= 0 || $pricePerKg <= 0) {
                    continue;
                }
                $price = Inventory::gramsToMoney($grams, $pricePerKg);
                $label = trim($label . ' · سايب ' . format_grams($grams));
                $lineTotal = $price;
            } else {
                $qty = min(max(1, (int)$line['qty']), max(1, $stock));
                $lineTotal = $price * $qty;
            }
            $out[] = [
                'key'        => $key,
                'id'         => (int)$p['id'],
                'name'       => $p['name'],
                'slug'       => $p['slug'],
                'image'      => $p['image'],
                'variant'    => $label,
                'variant_id' => $vid ?: null,
                'mode'       => $mode,
                'weight_grams' => $mode === 'loose' ? $grams : 0,
                'price'      => $price,
                'qty'        => $qty,
                'stock'      => $stock,
                'total'      => round($lineTotal, 2),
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
        return round($sum, 2);
    }

    public static function count(): int
    {
        $n = 0;
        foreach (self::bag() as $line) {
            $n += is_array($line) ? max(1, (int)$line['qty']) : (int)$line;
        }
        return $n;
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

    /** كل الخصومات الفعلية على السلة (تلقائية + كوبون) من محرك العروض. */
    public static function offers(): array
    {
        $items = self::items();
        $subtotal = 0.0;
        foreach ($items as $it) {
            $subtotal += (float)$it['total'];
        }
        $code = isset($_SESSION['coupon']) ? (string)$_SESSION['coupon'] : null;
        $customer = class_exists('Customer') ? Customer::current() : null;
        return Offers::forCart($items, $subtotal, $customer, $code);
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
