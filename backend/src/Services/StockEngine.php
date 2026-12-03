<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

final class StockEngine
{
    /**
     * Must be called inside an active PDO transaction.
     * Acquires SELECT ... FOR UPDATE lock on the product row, validates min_order_qty and stock,
     * decrements stock_qty, and records a stock_movements row.
     */
    public function deductForOrder(PDO $pdo, int $productId, int $quantity, string $orderNumber): array
    {
        $stmt = $pdo->prepare(
            'SELECT id, sku, name, stock_qty, min_order_qty, is_active
             FROM products
             WHERE id = ?
             FOR UPDATE'
        );
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product || (int) $product['is_active'] !== 1) {
            throw new RuntimeException('Product #' . $productId . ' is unavailable.');
        }
        if ($quantity < (int) $product['min_order_qty']) {
            throw new RuntimeException(
                sprintf('Minimum order quantity for %s is %d.', $product['name'], (int) $product['min_order_qty'])
            );
        }
        $currentStock = (int) $product['stock_qty'];
        if ($currentStock < $quantity) {
            throw new RuntimeException(
                sprintf('Insufficient stock for %s (available: %d).', $product['name'], $currentStock)
            );
        }

        $nextBalance = $currentStock - $quantity;
        $upd = $pdo->prepare('UPDATE products SET stock_qty = ? WHERE id = ?');
        $upd->execute([$nextBalance, $productId]);

        $mov = $pdo->prepare(
            'INSERT INTO stock_movements (product_id, change_qty, balance_after, movement_type, reference_type, reference_id, note)
             VALUES (?, ?, ?, "order_deduction", "order", ?, ?)'
        );
        $mov->execute([
            $productId,
            -$quantity,
            $nextBalance,
            $orderNumber,
            'Order checkout deduction',
        ]);

        return $product;
    }

    public function adjustManual(int $productId, int $newStockQty, string $movementType, ?int $adminId, string $note = ''): void
    {
        if ($newStockQty < 0) {
            throw new RuntimeException('Stock quantity cannot be negative.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT stock_qty FROM products WHERE id = ? FOR UPDATE');
            $stmt->execute([$productId]);
            $current = $stmt->fetchColumn();
            if ($current === false) {
                throw new RuntimeException('Product not found.');
            }

            $delta = $newStockQty - (int) $current;
            $upd = $pdo->prepare('UPDATE products SET stock_qty = ? WHERE id = ?');
            $upd->execute([$newStockQty, $productId]);

            $mov = $pdo->prepare(
                'INSERT INTO stock_movements (product_id, change_qty, balance_after, movement_type, reference_type, note, created_by_admin_id)
                 VALUES (?, ?, ?, ?, "admin", ?, ?)'
            );
            $mov->execute([
                $productId,
                $delta,
                $newStockQty,
                $movementType,
                $note !== '' ? $note : 'Admin stock update',
                $adminId,
            ]);

            $pdo->commit();
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}
