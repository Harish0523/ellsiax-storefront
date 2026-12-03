<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PricingRepository
{
    public function getAllPriceGroups(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM price_groups ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroupByCode(string $code): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM price_groups WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getProductGroupPrices(int $productId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT pp.*, pg.code AS group_code, pg.name AS group_name
             FROM product_prices pp
             INNER JOIN price_groups pg ON pg.id = pp.price_group_id
             WHERE pp.product_id = ?
             ORDER BY pg.id ASC, pp.min_qty ASC'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCustomerSpecificPrices(int $businessCustomerId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT csp.*, p.sku, p.name, p.unit_label, p.stock_qty, p.low_stock_threshold
             FROM customer_specific_prices csp
             INNER JOIN products p ON p.id = csp.product_id
             WHERE csp.business_customer_id = ? AND p.is_active = 1
             ORDER BY p.name ASC, csp.min_qty ASC'
        );
        $stmt->execute([$businessCustomerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upsertProductGroupPrice(int $productId, int $priceGroupId, int $minQty, float $newPriceChf, ?int $adminId, string $note = ''): void
    {
        $pdo = Database::connection();
        $find = $pdo->prepare(
            'SELECT id, price_chf FROM product_prices WHERE product_id = ? AND price_group_id = ? AND min_qty = ? LIMIT 1'
        );
        $find->execute([$productId, $priceGroupId, $minQty]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        $oldPrice = $existing ? (float) $existing['price_chf'] : null;

        if ($existing) {
            $upd = $pdo->prepare('UPDATE product_prices SET price_chf = ?, currency = "CHF" WHERE id = ?');
            $upd->execute([number_format($newPriceChf, 2, '.', ''), $existing['id']]);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO product_prices (product_id, price_group_id, min_qty, price_chf, currency) VALUES (?, ?, ?, ?, "CHF")'
            );
            $ins->execute([$productId, $priceGroupId, $minQty, number_format($newPriceChf, 2, '.', '')]);
        }

        if ($oldPrice === null || abs($oldPrice - $newPriceChf) > 0.0001) {
            $hist = $pdo->prepare(
                'INSERT INTO price_history (product_id, price_group_id, business_customer_id, min_qty, old_price_chf, new_price_chf, changed_by_admin_id, change_note)
                 VALUES (?, ?, NULL, ?, ?, ?, ?, ?)'
            );
            $hist->execute([
                $productId,
                $priceGroupId,
                $minQty,
                $oldPrice !== null ? number_format($oldPrice, 2, '.', '') : null,
                number_format($newPriceChf, 2, '.', ''),
                $adminId,
                $note !== '' ? $note : 'Price update',
            ]);
        }
    }

    public function upsertCustomerSpecificPrice(int $customerId, int $productId, int $minQty, float $newPriceChf, ?int $adminId, string $note = ''): void
    {
        $pdo = Database::connection();
        $find = $pdo->prepare(
            'SELECT id, price_chf FROM customer_specific_prices WHERE business_customer_id = ? AND product_id = ? AND min_qty = ? LIMIT 1'
        );
        $find->execute([$customerId, $productId, $minQty]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        $oldPrice = $existing ? (float) $existing['price_chf'] : null;

        if ($existing) {
            $upd = $pdo->prepare('UPDATE customer_specific_prices SET price_chf = ?, updated_by_admin_id = ? WHERE id = ?');
            $upd->execute([number_format($newPriceChf, 2, '.', ''), $adminId, $existing['id']]);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO customer_specific_prices (business_customer_id, product_id, min_qty, price_chf, currency, updated_by_admin_id)
                 VALUES (?, ?, ?, ?, "CHF", ?)'
            );
            $ins->execute([$customerId, $productId, $minQty, number_format($newPriceChf, 2, '.', ''), $adminId]);
        }

        $hist = $pdo->prepare(
            'INSERT INTO price_history (product_id, price_group_id, business_customer_id, min_qty, old_price_chf, new_price_chf, changed_by_admin_id, change_note)
             VALUES (?, NULL, ?, ?, ?, ?, ?, ?)'
        );
        $hist->execute([
            $productId,
            $customerId,
            $minQty,
            $oldPrice !== null ? number_format($oldPrice, 2, '.', '') : null,
            number_format($newPriceChf, 2, '.', ''),
            $adminId,
            $note !== '' ? $note : 'Customer-specific price',
        ]);
    }

    public function getRecentPriceHistory(int $limit = 100): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT ph.*, p.sku, p.name AS product_name, pg.name AS group_name,
                    bc.business_name, a.full_name AS admin_name
             FROM price_history ph
             INNER JOIN products p ON p.id = ph.product_id
             LEFT JOIN price_groups pg ON pg.id = ph.price_group_id
             LEFT JOIN business_customers bc ON bc.id = ph.business_customer_id
             LEFT JOIN admins a ON a.id = ph.changed_by_admin_id
             ORDER BY ph.changed_at DESC, ph.id DESC
             LIMIT ?'
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
