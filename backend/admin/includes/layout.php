<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;

Session::start('admin');
Response::sendSecurityHeaders();

function admin_verify_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $submitted = $_POST['_token'] ?? null;
        if (!Csrf::verify(is_string($submitted) ? $submitted : null)) {
            http_response_code(403);
            exit('Invalid CSRF token. Please refresh the page and try again.');
        }
    }
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function admin_render_header(string $pageTitle, string $activeNav, array $admin): void
{
    $navItems = [
        ['key' => 'dashboard', 'href' => '/admin/index.php', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
        ['key' => 'categories', 'href' => '/admin/categories.php', 'icon' => 'bi-folder2', 'label' => 'Categories'],
        ['key' => 'products', 'href' => '/admin/products.php', 'icon' => 'bi-box-seam', 'label' => 'Products'],
        ['key' => 'pricing', 'href' => '/admin/pricing.php', 'icon' => 'bi-currency-exchange', 'label' => 'Daily Pricing'],
        ['key' => 'stock', 'href' => '/admin/stock.php', 'icon' => 'bi-layers', 'label' => 'Stock & Alerts'],
        ['key' => 'orders', 'href' => '/admin/orders.php', 'icon' => 'bi-receipt', 'label' => 'Orders'],
        ['key' => 'business', 'href' => '/admin/business-customers.php', 'icon' => 'bi-building', 'label' => 'Business Customers'],
        ['key' => 'enquiries', 'href' => '/admin/enquiries.php', 'icon' => 'bi-envelope', 'label' => 'Enquiries'],
        ['key' => 'content', 'href' => '/admin/content.php', 'icon' => 'bi-layout-text-window', 'label' => 'Content & Banners'],
        ['key' => 'settings', 'href' => '/admin/settings.php', 'icon' => 'bi-gear', 'label' => 'Settings & Roles'],
    ];
    ?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Ellsiax Admin</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="stylesheet" href="/admin/assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/admin/assets/vendor/bootstrap-icons.css">
    <link rel="stylesheet" href="/admin/assets/admin.css">
  </head>
  <body>
    <div class="ad-shell">
      <aside class="ad-sidebar p-3 flex-column">
        <div class="mb-4">
          <a href="/admin/index.php" class="ad-brand" aria-label="Ellsiax admin dashboard">
            <img src="/assets/img/ellsiax-logo-light.svg" alt="Ellsiax Technologies" class="ad-logo" width="220" height="39">
          </a>
        </div>
        <nav class="nav flex-column gap-1 flex-grow-1">
          <?php foreach ($navItems as $item): ?>
            <a class="ad-nav-link <?= $activeNav === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
              <i class="bi <?= e($item['icon']) ?>"></i>
              <span><?= e($item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
        <div class="ad-sidebar-footer">
          <a href="/index.html" class="ad-storefront-link">
            <i class="bi bi-shop" aria-hidden="true"></i>
            View storefront
            <i class="bi bi-arrow-up-right ms-auto" aria-hidden="true"></i>
          </a>
          <a href="/admin/logout.php" class="btn btn-outline-light btn-sm w-100">Sign Out</a>
        </div>
      </aside>

      <div class="offcanvas offcanvas-start" tabindex="-1" id="adminMobileNav">
        <div class="offcanvas-header border-bottom">
          <img src="/assets/img/ellsiax-logo-light.svg" alt="Ellsiax Technologies" class="ad-logo ad-logo-mobile" width="190" height="34">
          <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-3" style="background-color: var(--ad-rail);">
          <nav class="nav flex-column gap-1">
            <?php foreach ($navItems as $item): ?>
              <a class="ad-nav-link <?= $activeNav === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                <i class="bi <?= e($item['icon']) ?>"></i>
                <span><?= e($item['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </nav>
          <a href="/index.html" class="ad-storefront-link mt-3">
            <i class="bi bi-shop" aria-hidden="true"></i>
            View storefront
            <i class="bi bi-arrow-up-right ms-auto" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <div class="ad-main">
        <header class="ad-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileNav" aria-label="Open admin navigation">
              <i class="bi bi-list"></i>
            </button>
            <h1 class="h5 mb-0 fw-semibold"><?= e($pageTitle) ?></h1>
          </div>
          <div class="ad-user">
            <span class="ad-user-avatar" aria-hidden="true"><?= e(strtoupper(substr((string) $admin['full_name'], 0, 1))) ?></span>
            <span class="text-secondary d-none d-sm-inline"><?= e($admin['full_name']) ?> · <?= e($admin['role_name']) ?></span>
            <a href="/admin/logout.php" class="btn btn-outline-secondary btn-sm">Sign Out</a>
          </div>
        </header>
        <main class="p-3 p-lg-4 flex-grow-1">
    <?php
}

function admin_render_footer(): void
{
    ?>
        </main>
      </div>
    </div>
    <script src="/admin/assets/vendor/bootstrap.bundle.min.js"></script>
    <script src="/admin/assets/admin.js"></script>
  </body>
</html>
    <?php
}
