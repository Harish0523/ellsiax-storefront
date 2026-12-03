<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class StockRepository
{
    public function getLowStockProducts(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT p.id, p.sku, p.name, p.stock_qty, p.low_stock_threshold, p.is_active, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.stock_qty <= p.low_stock_threshold
             ORDER BY p.stock_qty ASC, p.name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentMovements(int $limit = 100): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT sm.*, p.sku, p.name AS product_name, a.full_name AS admin_name
             FROM stock_movements sm
             INNER JOIN products p ON p.id = sm.product_id
             LEFT JOIN admins a ON a.id = sm.created_by_admin_id
             ORDER BY sm.created_at DESC, sm.id DESC
             LIMIT ?'
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
