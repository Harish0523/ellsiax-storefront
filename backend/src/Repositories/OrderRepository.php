<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class OrderRepository
{
    public function findByIdempotencyKey(string $key): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE idempotency_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByOrderNumber(string $orderNumber): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT o.*, oa.full_name, oa.email, oa.phone, oa.country, oa.city, oa.postal_code, oa.address_line
             FROM orders o
             LEFT JOIN order_addresses oa ON oa.order_id = o.id
             WHERE o.order_number = ?
             LIMIT 1'
        );
        $stmt->execute([$orderNumber]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }
        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $itemsStmt->execute([$order['id']]);
        $order['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        return $order;
    }

    public function getBusinessCustomerOrders(int $customerId, array $filters = []): array
    {
        $pdo = Database::connection();
        $where = ['business_customer_id = ?'];
        $params = [$customerId];

        if (!empty($filters['status'])) {
            $where[] = 'LOWER(order_status) = LOWER(?)';
            $params[] = trim((string) $filters['status']);
        }
        if (!empty($filters['search'])) {
            $where[] = 'order_number LIKE ?';
            $params[] = '%' . trim((string) $filters['search']) . '%';
        }

        $sql = 'SELECT id, order_number, order_status, payment_status, subtotal_chf, delivery_chf, tax_chf, total_chf, currency, created_at,
                       (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = orders.id) AS item_count
                FROM orders
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY created_at DESC LIMIT 50';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBusinessOrderDetail(int $customerId, string $orderNumberOrId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT o.*, oa.full_name, oa.email, oa.phone, oa.country, oa.city, oa.postal_code, oa.address_line
             FROM orders o
             LEFT JOIN order_addresses oa ON oa.order_id = o.id
             WHERE o.business_customer_id = ? AND (o.order_number = ? OR o.id = ?)
             LIMIT 1'
        );
        $numId = ctype_digit($orderNumberOrId) ? (int) $orderNumberOrId : 0;
        $stmt->execute([$customerId, $orderNumberOrId, $numId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }
        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $itemsStmt->execute([$order['id']]);
        $order['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        return $order;
    }

    public function findAdminOrders(array $filters = []): array
    {
        $pdo = Database::connection();
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['order_number'])) {
            $where[] = 'o.order_number LIKE ?';
            $params[] = '%' . trim((string) $filters['order_number']) . '%';
        }
        if (!empty($filters['order_type'])) {
            $where[] = 'o.order_type = ?';
            $params[] = $filters['order_type'];
        }
        if (!empty($filters['order_status'])) {
            $where[] = 'o.order_status = ?';
            $params[] = $filters['order_status'];
        }
        if (!empty($filters['payment_status'])) {
            $where[] = 'o.payment_status = ?';
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['customer'])) {
            $where[] = '(oa.full_name LIKE ? OR oa.email LIKE ? OR bc.business_name LIKE ?)';
            $term = '%' . trim((string) $filters['customer']) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(o.created_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(o.created_at) <= ?';
            $params[] = $filters['date_to'];
        }

        $sql = 'SELECT o.*, oa.full_name AS customer_name, oa.email AS customer_email, bc.business_name
                FROM orders o
                LEFT JOIN order_addresses oa ON oa.order_id = o.id
                LEFT JOIN business_customers bc ON bc.id = o.business_customer_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY o.created_at DESC
                LIMIT 200';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $orderId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT o.*, oa.full_name, oa.email, oa.phone, oa.country, oa.city, oa.postal_code, oa.address_line,
                    bc.business_name
             FROM orders o
             LEFT JOIN order_addresses oa ON oa.order_id = o.id
             LEFT JOIN business_customers bc ON bc.id = o.business_customer_id
             WHERE o.id = ? LIMIT 1'
        );
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }
        $items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $items->execute([$orderId]);
        $order['items'] = $items->fetchAll(PDO::FETCH_ASSOC);

        $pay = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC');
        $pay->execute([$orderId]);
        $order['payments'] = $pay->fetchAll(PDO::FETCH_ASSOC);

        return $order;
    }

    public function updateStatuses(int $orderId, string $orderStatus, string $paymentStatus): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?');
        $stmt->execute([$orderStatus, $paymentStatus, $orderId]);
    }
}
