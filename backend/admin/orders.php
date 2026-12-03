<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Middleware\AuthGuard;
use App\Repositories\OrderRepository;

$admin = AuthGuard::requireAdmin('orders.manage');

$filters = [
    'order_number' => trim((string) ($_GET['order_number'] ?? '')),
    'order_type' => trim((string) ($_GET['order_type'] ?? '')),
    'order_status' => trim((string) ($_GET['order_status'] ?? '')),
    'payment_status' => trim((string) ($_GET['payment_status'] ?? '')),
    'customer' => trim((string) ($_GET['customer'] ?? '')),
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to' => trim((string) ($_GET['date_to'] ?? '')),
];

$orders = (new OrderRepository())->findAdminOrders($filters);

admin_render_header('Orders (Public & Business)', 'orders', $admin);
?>
<div class="ad-card ad-filter-bar p-3 p-lg-4 mb-4">
  <form method="get" action="/admin/orders.php" class="row g-2 align-items-end">
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Order #</label>
      <input type="text" class="form-control form-control-sm" name="order_number" value="<?= e($filters['order_number']) ?>" placeholder="ELX-...">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Customer / Business</label>
      <input type="text" class="form-control form-control-sm" name="customer" value="<?= e($filters['customer']) ?>" placeholder="Name or email">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Type</label>
      <select class="form-select form-select-sm" name="order_type">
        <option value="">All</option>
        <option value="public" <?= $filters['order_type'] === 'public' ? 'selected' : '' ?>>Public</option>
        <option value="business" <?= $filters['order_type'] === 'business' ? 'selected' : '' ?>>Business</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Order Status</label>
      <select class="form-select form-select-sm" name="order_status">
        <option value="">All</option>
        <?php foreach (['Pending','Confirmed','Processing','Dispatched','Delivered','Cancelled'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filters['order_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Payment Status</label>
      <select class="form-select form-select-sm" name="payment_status">
        <option value="">All</option>
        <?php foreach (['Pending','Paid','Failed','Refunded'] as $ps): ?>
          <option value="<?= e($ps) ?>" <?= $filters['payment_status'] === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <div class="d-flex gap-1">
        <button type="submit" class="btn btn-ad-primary btn-sm flex-grow-1">Filter</button>
        <a href="/admin/orders.php" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Date From</label>
      <input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($filters['date_from']) ?>">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small mb-1">Date To</label>
      <input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($filters['date_to']) ?>">
    </div>
  </form>
</div>

<div class="ad-card p-3 p-lg-4">
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Order #</th>
          <th>Date</th>
          <th>Type / Tier</th>
          <th>Customer</th>
          <th>Order Status</th>
          <th>Payment Status</th>
          <th class="text-end">Total (CHF)</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($orders === []): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">No orders found matching filters.</td></tr>
        <?php else: ?>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td class="ad-tabular fw-semibold"><?= e($o['order_number']) ?></td>
              <td class="ad-tabular small text-nowrap"><?= e($o['created_at']) ?></td>
              <td>
                <span class="badge <?= $o['order_type'] === 'business' ? 'text-bg-primary' : 'text-bg-secondary' ?>">
                  <?= e(ucfirst((string) $o['order_type'])) ?>
                </span>
                <div class="small text-secondary ad-tabular"><?= e($o['price_group_code']) ?></div>
              </td>
              <td>
                <div><?= e($o['business_name'] ?: ($o['customer_name'] ?: '—')) ?></div>
                <div class="small text-secondary"><?= e($o['customer_email'] ?? '') ?></div>
              </td>
              <td><?= e($o['order_status']) ?></td>
              <td><?= e($o['payment_status']) ?></td>
              <td class="text-end ad-tabular fw-semibold"><?= e(number_format((float) $o['total_chf'], 2, '.', '')) ?></td>
              <td class="text-end">
                <a href="/admin/order-detail.php?id=<?= e($o['id']) ?>" class="btn btn-sm btn-outline-secondary">Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render_footer();
