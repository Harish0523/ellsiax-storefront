<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CartRepository
{
    public function getOrCreateBusinessCartId(int $businessCustomerId): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM business_carts WHERE business_customer_id = ? LIMIT 1');
        $stmt->execute([$businessCustomerId]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $ins = $pdo->prepare('INSERT INTO business_carts (business_customer_id) VALUES (?)');
        $ins->execute([$businessCustomerId]);
        return (int) $pdo->lastInsertId();
    }

    public function getBusinessCartItems(int $businessCustomerId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT bci.id AS item_id, bci.product_id, bci.quantity,
                    p.sku, p.slug, p.name, p.stock_qty, p.low_stock_threshold, p.min_order_qty, p.is_active,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_path,
                    (SELECT pi.alt_text FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_alt
             FROM business_carts bc
             INNER JOIN business_cart_items bci ON bci.cart_id = bc.id
             INNER JOIN products p ON p.id = bci.product_id
             WHERE bc.business_customer_id = ?
             ORDER BY bci.id ASC'
        );
        $stmt->execute([$businessCustomerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upsertBusinessCartItem(int $businessCustomerId, int $productId, int $quantity): void
    {
        $pdo = Database::connection();
        $cartId = $this->getOrCreateBusinessCartId($businessCustomerId);
        $stmt = $pdo->prepare(
            'INSERT INTO business_cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
        );
        $stmt->execute([$cartId, $productId, $quantity]);
    }

    public function updateBusinessCartItemQty(int $businessCustomerId, int $itemId, int $quantity): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE business_cart_items bci
             INNER JOIN business_carts bc ON bc.id = bci.cart_id
             SET bci.quantity = ?
             WHERE bci.id = ? AND bc.business_customer_id = ?'
        );
        $stmt->execute([$quantity, $itemId, $businessCustomerId]);
    }

    public function removeBusinessCartItem(int $businessCustomerId, int $itemId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'DELETE bci FROM business_cart_items bci
             INNER JOIN business_carts bc ON bc.id = bci.cart_id
             WHERE bci.id = ? AND bc.business_customer_id = ?'
        );
        $stmt->execute([$itemId, $businessCustomerId]);
    }

    public function clearBusinessCart(int $businessCustomerId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'DELETE bci FROM business_cart_items bci
             INNER JOIN business_carts bc ON bc.id = bci.cart_id
             WHERE bc.business_customer_id = ?'
        );
        $stmt->execute([$businessCustomerId]);
    }
}
