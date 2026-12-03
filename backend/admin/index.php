<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Middleware\AuthGuard;
use App\Repositories\StockRepository;

$admin = AuthGuard::requireAdmin();
$pdo = Database::connection();

$stats = [
    'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'total_orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Pending','Confirmed','Processing')")->fetchColumn(),
    'completed_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Delivered'")->fetchColumn(),
    'public_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_type = 'public'")->fetchColumn(),
    'business_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_type = 'business'")->fetchColumn(),
    'business_customers' => (int) $pdo->query('SELECT COUNT(*) FROM business_customers')->fetchColumn(),
    'pending_approvals' => (int) $pdo->query("SELECT COUNT(*) FROM business_customers WHERE status = 'Pending'")->fetchColumn(),
    'sales_chf' => (float) $pdo->query("SELECT COALESCE(SUM(total_chf), 0) FROM orders WHERE order_status <> 'Cancelled'")->fetchColumn(),
];

$lowStock = (new StockRepository())->getLowStockProducts();
$recentOrders = $pdo->query(
    'SELECT o.id, o.order_number, o.order_type, o.order_status, o.payment_status, o.total_chf, o.created_at,
            COALESCE(bc.business_name, oa.full_name) AS customer_label
     FROM orders o
     LEFT JOIN business_customers bc ON bc.id = o.business_customer_id
     LEFT JOIN order_addresses oa ON oa.order_id = o.id
     ORDER BY o.created_at DESC LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Dashboard Overview', 'dashboard', $admin);
?>
<div class="ad-page-intro">
  <div>
    <p class="ad-kicker">Operations overview</p>
    <h2>Everything at a glance.</h2>
    <p>Live catalogue, order, customer, and inventory health across your trade operations.</p>
  </div>
  <a href="/index.html" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-shop me-1" aria-hidden="true"></i> View storefront
  </a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Products / Categories</span>
        <span class="ad-kpi-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value"><?= e($stats['products']) ?> / <?= e($stats['categories']) ?></div>
      <div class="ad-kpi-note">Active catalogue</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Total Orders</span>
        <span class="ad-kpi-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value"><?= e($stats['total_orders']) ?></div>
      <div class="ad-kpi-note"><?= e($stats['pending_orders']) ?> pending · <?= e($stats['completed_orders']) ?> delivered</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Public vs Business</span>
        <span class="ad-kpi-icon"><i class="bi bi-building" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value"><?= e($stats['public_orders']) ?> / <?= e($stats['business_orders']) ?></div>
      <div class="ad-kpi-note">Orders by channel</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Sales Summary</span>
        <span class="ad-kpi-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value">CHF <?= e(number_format($stats['sales_chf'], 2, '.', "'")) ?></div>
      <div class="ad-kpi-note">Excludes cancelled orders</div>
    </div>
  </div>
  <div class="col-6 col-md-4">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Business Customers</span>
        <span class="ad-kpi-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value"><?= e($stats['business_customers']) ?></div>
      <div class="ad-kpi-note">Registered trade accounts</div>
    </div>
  </div>
  <div class="col-6 col-md-4">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Pending Approvals</span>
        <span class="ad-kpi-icon"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value"><?= e($stats['pending_approvals']) ?></div>
      <div class="ad-kpi-note">Business accounts to review</div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="ad-card ad-kpi-card">
      <div class="ad-kpi-head">
        <span class="ad-kpi-label">Low-Stock Products</span>
        <span class="ad-kpi-icon"><i class="bi bi-layers" aria-hidden="true"></i></span>
      </div>
      <div class="ad-kpi-value"><?= e(count($lowStock)) ?></div>
      <div class="ad-kpi-note">At or below stock threshold</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-7">
    <div class="ad-card p-3 p-lg-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="ad-section-title">Recent Orders</h2>
        <a href="/admin/orders.php" class="btn btn-sm btn-outline-secondary">All Orders</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Type</th>
              <th>Customer</th>
              <th>Order / Payment</th>
              <th class="text-end">Total (CHF)</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($recentOrders === []): ?>
              <tr><td colspan="5" class="text-center text-secondary py-3">No orders recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($recentOrders as $ord): ?>
                <tr>
                  <td class="ad-tabular"><a href="/admin/order-detail.php?id=<?= e($ord['id']) ?>"><?= e($ord['order_number']) ?></a></td>
                  <td><?= e(ucfirst((string) $ord['order_type'])) ?></td>
                  <td><?= e($ord['customer_label'] ?? '—') ?></td>
                  <td><?= e($ord['order_status']) ?> / <?= e($ord['payment_status']) ?></td>
                  <td class="text-end ad-tabular fw-semibold"><?= e(number_format((float) $ord['total_chf'], 2, '.', '')) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="ad-card p-3 p-lg-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="ad-section-title">Low-Stock Products</h2>
        <a href="/admin/stock.php" class="btn btn-sm btn-outline-secondary">Manage Stock</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead>
            <tr>
              <th>SKU</th>
              <th>Product</th>
              <th class="text-end">Qty</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($lowStock === []): ?>
              <tr><td colspan="3" class="text-center text-secondary py-3">No low-stock products.</td></tr>
            <?php else: ?>
              <?php foreach (array_slice($lowStock, 0, 10) as $ls): ?>
                <tr>
                  <td class="ad-tabular small"><?= e($ls['sku']) ?></td>
                  <td><?= e($ls['name']) ?></td>
                  <td class="text-end ad-tabular fw-bold text-danger"><?= e($ls['stock_qty']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
admin_render_footer();
