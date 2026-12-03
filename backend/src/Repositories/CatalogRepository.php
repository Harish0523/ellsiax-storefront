<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CatalogRepository
{
    public function getActiveCategories(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT c.id, c.slug, c.name, c.description, c.image_path,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
             FROM categories c
             WHERE c.is_active = 1
             ORDER BY c.sort_order ASC, c.name ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllCategories(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findProducts(array $filters, string $priceGroupCode = 'retail', ?int $businessCustomerId = null): array
    {
        $pdo = Database::connection();

        $where = ['p.is_active = 1', 'c.is_active = 1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.sku LIKE ?)';
            $term = '%' . trim((string) $filters['search']) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($filters['category'])) {
            $where[] = 'c.slug = ?';
            $params[] = trim((string) $filters['category']);
        }

        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock_qty > 0';
        }

        $whereSql = implode(' AND ', $where);
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(48, max(1, (int) ($filters['per_page'] ?? 12)));
        $offset = ($page - 1) * $perPage;

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $totalItems = (int) $countStmt->fetchColumn();

        $sortSql = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'resolved_price_chf ASC, p.id DESC',
            'price_desc' => 'resolved_price_chf DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };

        $customerIdParam = $businessCustomerId ?? 0;

        $sql = "
            SELECT
                p.id, p.sku, p.slug, p.name, p.short_description, p.description, p.unit_label,
                p.stock_qty, p.low_stock_threshold, p.min_order_qty,
                p.is_featured, p.is_new_arrival, p.is_popular, p.created_at,
                c.slug AS category_slug, c.name AS category_name,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_path,
                (SELECT pi.alt_text FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_alt,
                COALESCE(
                    (SELECT csp.price_chf FROM customer_specific_prices csp
                     WHERE csp.business_customer_id = ? AND csp.product_id = p.id AND csp.min_qty <= 1
                     ORDER BY csp.min_qty DESC LIMIT 1),
                    (SELECT pp.price_chf FROM product_prices pp
                     INNER JOIN price_groups pg ON pg.id = pp.price_group_id
                     WHERE pp.product_id = p.id AND pg.code = ? AND pp.min_qty <= 1
                     ORDER BY pp.min_qty DESC LIMIT 1),
                    (SELECT pp2.price_chf FROM product_prices pp2
                     INNER JOIN price_groups pg2 ON pg2.id = pp2.price_group_id
                     WHERE pp2.product_id = p.id AND pg2.code = 'retail' AND pp2.min_qty <= 1
                     ORDER BY pp2.min_qty DESC LIMIT 1),
                    0.00
                ) AS resolved_price_chf
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE {$whereSql}
            ORDER BY {$sortSql}
            LIMIT ? OFFSET ?
        ";

        $execParams = array_merge([$customerIdParam, $priceGroupCode], $params, [$perPage, $offset]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($execParams);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $rows,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'totalItems' => $totalItems,
                'totalPages' => max(1, (int) ceil($totalItems / $perPage)),
            ],
        ];
    }

    public function findProductByIdOrSlug(string $idOrSlug): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT p.*, c.slug AS category_slug, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE (p.slug = ? OR p.id = ?) AND p.is_active = 1
             LIMIT 1'
        );
        $numericId = ctype_digit($idOrSlug) ? (int) $idOrSlug : 0;
        $stmt->execute([$idOrSlug, $numericId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getProductImages(int $productId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, image_path, alt_text, is_primary, sort_order FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRelatedProducts(int $productId, int $categoryId, string $priceGroupCode = 'retail', ?int $businessCustomerId = null, int $limit = 4): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT p.id, p.sku, p.slug, p.name, p.short_description, p.unit_label, p.stock_qty, p.low_stock_threshold, p.min_order_qty,
                    c.name AS category_name, c.slug AS category_slug,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_path,
                    (SELECT pi.alt_text FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_alt,
                    COALESCE(
                        (SELECT csp.price_chf FROM customer_specific_prices csp WHERE csp.business_customer_id = ? AND csp.product_id = p.id AND csp.min_qty <= 1 ORDER BY csp.min_qty DESC LIMIT 1),
                        (SELECT pp.price_chf FROM product_prices pp INNER JOIN price_groups pg ON pg.id = pp.price_group_id WHERE pp.product_id = p.id AND pg.code = ? AND pp.min_qty <= 1 ORDER BY pp.min_qty DESC LIMIT 1),
                        (SELECT pp2.price_chf FROM product_prices pp2 INNER JOIN price_groups pg2 ON pg2.id = pp2.price_group_id WHERE pp2.product_id = p.id AND pg2.code = 'retail' AND pp2.min_qty <= 1 ORDER BY pp2.min_qty DESC LIMIT 1),
                        0.00
                    ) AS resolved_price_chf
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1
             ORDER BY p.is_featured DESC, p.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$businessCustomerId ?? 0, $priceGroupCode, $categoryId, $productId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
