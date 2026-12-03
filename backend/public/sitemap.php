<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Database;

header('Content-Type: application/xml; charset=utf-8');
$baseUrl = app_config('app')['base_url'] ?? 'https://example.ch';
$pdo = Database::connection();

$staticPages = [
    '/',
    '/pages/products.html',
    '/pages/import-export.html',
    '/pages/business-enquiry.html',
    '/pages/about.html',
    '/pages/contact.html',
    '/pages/privacy-policy.html',
    '/pages/terms.html',
    '/pages/refund-policy.html',
    '/pages/delivery-policy.html',
];

$categories = $pdo->query('SELECT slug, updated_at FROM categories WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query('SELECT slug, updated_at FROM products WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($staticPages as $path) {
    echo '  <url><loc>' . e($baseUrl . $path) . '</loc></url>' . "\n";
}
foreach ($categories as $cat) {
    echo '  <url><loc>' . e($baseUrl . '/pages/products.html?category=' . urlencode((string) $cat['slug'])) . '</loc></url>' . "\n";
}
foreach ($products as $prod) {
    echo '  <url><loc>' . e($baseUrl . '/pages/product-detail.html?id=' . urlencode((string) $prod['slug'])) . '</loc></url>' . "\n";
}
echo '</urlset>' . "\n";
