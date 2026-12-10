<?php
declare(strict_types=1);

/** نقاط الولاء: رصيد + سجل + استبدال مكافآت (كله داخل ترانزاكشن، والرصيد ما ينزلش تحت الصفر). */
final class Points
{
    public static function perEgp(): float
    {
        // عدد النقاط لكل ١٠ جنيه — الافتراضي ١
        return max(0.0, (float)setting('points_per_10_egp', '1'));
    }

    public static function expiryMonths(): int
    {
        return max(0, (int)setting('points_expiry_months', '6'));
    }

    public static function balance(int $customerId): int
    {
        $st = Database::pdo()->prepare('SELECT points_balance FROM customers WHERE id = ?');
        $st->execute([$customerId]);
        $v = $st->fetchColumn();
        return $v === false ? 0 : (int)$v;
    }

    /** نقاط الطلب: نقاط المنتج لو متظبطة، وإلا ١ نقطة لكل ١٠ جنيه من سطره. */
    public static function pointsForOrder(int $orderId): int
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT oi.qty, oi.line_total, oi.weight_grams, oi.sell_mode, p.points_per_product
            FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
        $st->execute([$orderId]);
        $total = 0;
        foreach ($st->fetchAll() as $r) {
            $perProduct = (int)($r['points_per_product'] ?? 0);
            if ($perProduct > 0) {
                $total += $perProduct * max(1, (int)$r['qty']);
            } else {
                $total += (int)floor(((float)$r['line_total']) / 10 * self::perEgp());
            }
        }
        return max(0, $total);
    }

    /** إضافة نقاط (بحاجة ترانزاكشن من برة أو بتفتح واحدة لو مفيش). */
    public static function earn(int $customerId, int $points, string $reason, ?int $orderId = null): int
    {
        if ($points <= 0) {
            return self::balance($customerId);
        }
        $pdo = Database::pdo();
        $own = !$pdo->inTransaction();
        if ($own) {
            $pdo->beginTransaction();
        }
        try {
            $pdo->prepare('UPDATE customers SET points_balance = points_balance + ? WHERE id = ?')->execute([$points, $customerId]);
            $balance = self::balance($customerId);
            $pdo->prepare('INSERT INTO points_ledger (customer_id, order_id, delta, balance_after, reason, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$customerId, $orderId, $points, $balance, mb_substr($reason, 0, 120), date('Y-m-d H:i:s')]);
            if ($own) {
                $pdo->commit();
            }
            return $balance;
        } catch (Throwable $e) {
            if ($own) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** خصم نقاط بشكل ذري: يرجّع false لو الرصيد مش كفاية (الرصيد ما ينزلش تحت الصفر). */
    public static function spend(int $customerId, int $points, string $reason, ?int $orderId = null): bool
    {
        if ($points <= 0) {
            return false;
        }
        $pdo = Database::pdo();
        $own = !$pdo->inTransaction();
        if ($own) {
            $pdo->beginTransaction();
        }
        try {
            $upd = $pdo->prepare('UPDATE customers SET points_balance = points_balance - ? WHERE id = ? AND points_balance >= ?');
            $upd->execute([$points, $customerId, $points]);
            if ($upd->rowCount() < 1) {
                if ($own) {
                    $pdo->rollBack();
                }
                return false;
            }
            $balance = self::balance($customerId);
            $pdo->prepare('INSERT INTO points_ledger (customer_id, order_id, delta, balance_after, reason, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$customerId, $orderId, -$points, $balance, mb_substr($reason, 0, 120), date('Y-m-d H:i:s')]);
            if ($own) {
                $pdo->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($own) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function ledger(int $customerId, int $limit = 50): array
    {
        $st = Database::pdo()->prepare('SELECT * FROM points_ledger WHERE customer_id = ? ORDER BY id DESC LIMIT ' . (int)$limit);
        $st->execute([$customerId]);
        return $st->fetchAll();
    }

    public static function rewards(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM rewards' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY points_cost ASC, id DESC';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function reward(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM rewards WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function redemptions(int $customerId): array
    {
        $st = Database::pdo()->prepare('SELECT r.*, w.title, w.type, w.value, w.product_id FROM reward_redemptions r
            JOIN rewards w ON w.id = r.reward_id WHERE r.customer_id = ? ORDER BY r.id DESC');
        $st->execute([$customerId]);
        return $st->fetchAll();
    }

    /** استبدال مكافأة: خصم النقاط + إصدار استحقاق، في ترانزاكشن واحدة. */
    public static function redeem(int $customerId, int $rewardId): array
    {
        $pdo = Database::pdo();
        $reward = self::reward($rewardId);
        if (!$reward || (int)$reward['active'] !== 1) {
            return ['ok' => false, 'error' => 'المكافأة مش متاحة.'];
        }
        $pdo->beginTransaction();
        try {
            if (!self::spend($customerId, (int)$reward['points_cost'], 'استبدال: ' . $reward['title'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'نقاطك مش كفاية للمكافأة دي.'];
            }
            $pdo->prepare('INSERT INTO reward_redemptions (reward_id, customer_id, points_spent, status, created_at) VALUES (?,?,?,?,?)')
                ->execute([$rewardId, $customerId, (int)$reward['points_cost'], 'issued', date('Y-m-d H:i:s')]);
            $pdo->commit();
            return ['ok' => true, 'error' => '', 'redemption_id' => (int)$pdo->lastInsertId()];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'حصلت مشكلة، جرب تاني.'];
        }
    }

    /** أفضل استحقاق شغال على سلة العميل، وقيمته بالجنيه. */
    public static function applicable(int $customerId, array $items, float $subtotal): ?array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT r.id AS redemption_id, w.* FROM reward_redemptions r JOIN rewards w ON w.id = r.reward_id
            WHERE r.customer_id = ? AND r.status = 'issued' ORDER BY r.id ASC");
        $st->execute([$customerId]);
        $best = null;
        foreach ($st->fetchAll() as $row) {
            $amount = 0.0;
            if ($row['type'] === 'percent') {
                $amount = round($subtotal * ((float)$row['value'] / 100), 2);
            } elseif ($row['type'] === 'fixed') {
                $amount = min((float)$row['value'], $subtotal);
            } elseif ($row['type'] === 'free_product') {
                $pid = (int)$row['product_id'];
                foreach ($items as $it) {
                    if ((int)$it['id'] === $pid) {
                        $amount = max($amount, (float)$it['total']);
                    }
                }
            }
            if ($amount > 0 && ($best === null || $amount > $best['amount'])) {
                $best = ['redemption_id' => (int)$row['redemption_id'], 'amount' => round($amount, 2), 'title' => (string)$row['title'], 'type' => (string)$row['type']];
            }
        }
        return $best;
    }

    /** إلغاء طلب: نسحب النقاط اللي اتكسبت منه (والرصيد ما ينزلش تحت الصفر). */
    public static function reverseOrder(int $customerId, int $orderId): int
    {
        if ($customerId <= 0) {
            return 0;
        }
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT COALESCE(SUM(delta),0) FROM points_ledger WHERE order_id = ? AND delta > 0');
        $st->execute([$orderId]);
        $earned = (int)$st->fetchColumn();
        if ($earned <= 0) {
            return 0;
        }
        $take = min($earned, self::balance($customerId));
        if ($take <= 0) {
            return 0;
        }
        $pdo->prepare('UPDATE customers SET points_balance = points_balance - ? WHERE id = ?')->execute([$take, $customerId]);
        $balance = self::balance($customerId);
        $pdo->prepare('INSERT INTO points_ledger (customer_id, order_id, delta, balance_after, reason, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$customerId, $orderId, -$take, $balance, mb_substr('إلغاء طلب رقم ' . $orderId, 0, 120), date('Y-m-d H:i:s')]);
        return $take;
    }

    public static function markUsed(int $redemptionId, int $orderId): void
    {
        Database::pdo()->prepare("UPDATE reward_redemptions SET status = 'used', order_id = ?, used_at = ? WHERE id = ? AND status = 'issued'")
            ->execute([$orderId, date('Y-m-d H:i:s'), $redemptionId]);
    }
}
