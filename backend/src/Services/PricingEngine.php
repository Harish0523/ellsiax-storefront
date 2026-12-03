<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

final class PricingEngine
{
    /**
     * Resolves authoritative CHF unit price on the server for a given product and quantity.
     * Public visitors always resolve strictly against 'retail'.
     * Approved business customers resolve customer-specific override first, then their assigned group,
     * and fall back to 'retail' only if no tier is defined.
     */
    public function resolveUnitPrice(int $productId, int $quantity, string $priceGroupCode = 'retail', ?int $businessCustomerId = null): float
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        $pdo = Database::connection();

        if ($businessCustomerId !== null && $businessCustomerId > 0) {
            $custStmt = $pdo->prepare(
                'SELECT price_chf FROM customer_specific_prices
                 WHERE business_customer_id = ? AND product_id = ? AND min_qty <= ?
                 ORDER BY min_qty DESC LIMIT 1'
            );
            $custStmt->execute([$businessCustomerId, $productId, $quantity]);
            $custPrice = $custStmt->fetchColumn();
            if ($custPrice !== false) {
                return round((float) $custPrice, 2);
            }
        }

        $safeGroup = $businessCustomerId !== null ? $priceGroupCode : 'retail';
        $groupStmt = $pdo->prepare(
            'SELECT pp.price_chf
             FROM product_prices pp
             INNER JOIN price_groups pg ON pg.id = pp.price_group_id
             WHERE pp.product_id = ? AND pg.code = ? AND pp.min_qty <= ?
             ORDER BY pp.min_qty DESC LIMIT 1'
        );
        $groupStmt->execute([$productId, $safeGroup, $quantity]);
        $groupPrice = $groupStmt->fetchColumn();
        if ($groupPrice !== false) {
            return round((float) $groupPrice, 2);
        }

        if ($safeGroup !== 'retail') {
            $retailStmt = $pdo->prepare(
                'SELECT pp.price_chf
                 FROM product_prices pp
                 INNER JOIN price_groups pg ON pg.id = pp.price_group_id
                 WHERE pp.product_id = ? AND pg.code = "retail" AND pp.min_qty <= ?
                 ORDER BY pp.min_qty DESC LIMIT 1'
            );
            $retailStmt->execute([$productId, $quantity]);
            $retailPrice = $retailStmt->fetchColumn();
            if ($retailPrice !== false) {
                return round((float) $retailPrice, 2);
            }
        }

        return 0.00;
    }

    public static function assertNonNegative(float $price): float
    {
        if ($price < 0) {
            throw new InvalidArgumentException('Price cannot be negative.');
        }
        return round($price, 2);
    }
}
