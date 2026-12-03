<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Middleware\AuthGuard;
use App\Repositories\OrderRepository;
use App\Services\MailService;

$admin = AuthGuard::requireAdmin('orders.manage');
admin_verify_post_csrf();

$repo = new OrderRepository();
$mail = new MailService();

$orderId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$order = $orderId > 0 ? $repo->findById($orderId) : null;

if (!$order) {
    http_response_code(404);
    admin_render_header('Order Not Found', 'orders', $admin);
    echo '<div class="alert alert-warning">Order not found. <a href="/admin/orders.php">Back to Orders</a></div>';
    admin_render_footer();
    exit;
}

$flash = null;
$error = null;
$orderStatuses = ['Pending', 'Confirmed', 'Processing', 'Dispatched', 'Delivered', 'Cancelled'];
$paymentStatuses = ['Pending', 'Paid', 'Failed', 'Refunded'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $newOrderStatus = (string) ($_POST['order_status'] ?? $order['order_status']);
    $newPaymentStatus = (string) ($_POST['payment_status'] ?? $order['payment_status']);
    $notifyCustomer = isset($_POST['notify_customer']);

    try {
        if (!in_array($newOrderStatus, $orderStatuses, true) || !in_array($newPaymentStatus, $paymentStatuses, true)) {
            throw new RuntimeException('Invalid order or payment status selection.');
        }

        $repo->updateStatuses($orderId, $newOrderStatus, $newPaymentStatus);
        if ($notifyCustomer && !empty($order['email'])) {
            $mail->sendTemplate((string) $order['email'], 'Order ' . $order['order_number'] . ' Status Update', 'order_status_updated', [
                'orderNumber' => $order['order_number'],
                'orderStatus' => $newOrderStatus,
                'paymentStatus' => $newPaymentStatus,
            ]);
        }

        $order = $repo->findById($orderId);
        $flash = 'Order and payment statuses updated.';
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

admin_render_header('Order Detail: ' . $order['order_number'], 'orders', $admin);
?>
<div class="mb-3">
  <a href="/admin/orders.php" class="btn btn-sm btn-outline-secondary">&larr; Back to Orders</a>
</div>

<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-lg-8">
    <div class="ad-card p-3 p-lg-4 mb-4">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <h2 class="h6 fw-semibold mb-1 ad-tabular"><?= e($order['order_number']) ?></h2>
          <div class="small text-secondary">
            Placed: <?= e($order['created_at']) ?> · Type: <?= e(ucfirst((string) $order['order_type'])) ?> · Tier: <?= e($order['price_group_code']) ?>
          </div>
        </div>
        <div class="text-end">
          <div>Order: <strong><?= e($order['order_status']) ?></strong></div>
          <div class="small">Payment: <strong><?= e($order['payment_status']) ?></strong></div>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>SKU Snapshot</th>
              <th>Product Snapshot</th>
              <th class="text-end">Unit Price (CHF)</th>
              <th class="text-end">Qty</th>
              <th class="text-end">Line Total (CHF)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td class="ad-tabular small"><?= e($item['sku_snapshot']) ?></td>
                <td><?= e($item['name_snapshot']) ?></td>
                <td class="text-end ad-tabular"><?= e(number_format((float) $item['unit_price_chf'], 2, '.', '')) ?></td>
                <td class="text-end ad-tabular"><?= e($item['quantity']) ?></td>
                <td class="text-end ad-tabular fw-semibold"><?= e(number_format((float) $item['line_total_chf'], 2, '.', '')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot class="border-top">
            <tr>
              <td colspan="4" class="text-end text-secondary">Subtotal</td>
              <td class="text-end ad-tabular"><?= e(number_format((float) $order['subtotal_chf'], 2, '.', '')) ?></td>
            </tr>
            <tr>
              <td colspan="4" class="text-end text-secondary">Delivery</td>
              <td class="text-end ad-tabular"><?= e(number_format((float) $order['delivery_chf'], 2, '.', '')) ?></td>
            </tr>
            <tr>
              <td colspan="4" class="text-end text-secondary">Tax (CHF)</td>
              <td class="text-end ad-tabular"><?= e(number_format((float) $order['tax_chf'], 2, '.', '')) ?></td>
            </tr>
            <tr>
              <td colspan="4" class="text-end fw-bold">Total (CHF)</td>
              <td class="text-end ad-tabular fw-bold">CHF <?= e(number_format((float) $order['total_chf'], 2, '.', '')) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <div class="ad-card p-3 p-lg-4">
      <h3 class="h6 fw-semibold mb-3">Payment Records</h3>
      <div class="table-responsive">
        <table class="table table-sm small mb-0">
          <thead>
            <tr><th>Gateway</th><th>Reference</th><th class="text-end">Amount (CHF)</th><th>Status</th><th>Verified At</th></tr>
          </thead>
          <tbody>
            <?php if ($order['payments'] === []): ?>
              <tr><td colspan="5" class="text-secondary text-center py-2">No gateway transactions recorded.</td></tr>
            <?php else: ?>
              <?php foreach ($order['payments'] as $pay): ?>
                <tr>
                  <td><?= e($pay['gateway_name']) ?></td>
                  <td class="ad-tabular"><?= e($pay['payment_reference']) ?></td>
                  <td class="text-end ad-tabular"><?= e(number_format((float) $pay['amount_chf'], 2, '.', '')) ?></td>
                  <td><?= e($pay['status']) ?></td>
                  <td class="ad-tabular"><?= e($pay['verified_at'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-4">
    <div class="ad-card p-3 p-lg-4 mb-4">
      <h3 class="h6 fw-semibold mb-3">Update Order &amp; Payment Status</h3>
      <form method="post" action="/admin/order-detail.php?id=<?= e($order['id']) ?>">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($order['id']) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Order Status</label>
          <select class="form-select form-select-sm" name="order_status">
            <?php foreach ($orderStatuses as $st): ?>
              <option value="<?= e($st) ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Payment Status</label>
          <select class="form-select form-select-sm" name="payment_status">
            <?php foreach ($paymentStatuses as $ps): ?>
              <option value="<?= e($ps) ?>" <?= $order['payment_status'] === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="notify_customer" id="notifyCust" checked>
          <label class="form-check-label small" for="notifyCust">Email status update to customer</label>
        </div>

        <button type="submit" class="btn btn-ad-primary btn-sm w-100">Save Status</button>
      </form>
    </div>

    <div class="ad-card p-3 p-lg-4">
      <h3 class="h6 fw-semibold mb-3">Customer &amp; Delivery Details</h3>
      <dl class="row small mb-0">
        <?php if (!empty($order['business_name'])): ?>
          <dt class="col-4 text-secondary">Business</dt>
          <dd class="col-8 fw-medium"><?= e($order['business_name']) ?></dd>
        <?php endif; ?>
        <?php if (!empty($order['po_number'])): ?>
          <dt class="col-4 text-secondary">PO Number</dt>
          <dd class="col-8 ad-tabular"><?= e($order['po_number']) ?></dd>
        <?php endif; ?>
        <dt class="col-4 text-secondary">Contact</dt>
        <dd class="col-8"><?= e($order['full_name'] ?? '—') ?></dd>
        <dt class="col-4 text-secondary">Email</dt>
        <dd class="col-8"><?= e($order['email'] ?? '—') ?></dd>
        <dt class="col-4 text-secondary">Phone</dt>
        <dd class="col-8"><?= e($order['phone'] ?? '—') ?></dd>
        <dt class="col-4 text-secondary">Address</dt>
        <dd class="col-8">
          <?= e($order['address_line'] ?? '') ?><br>
          <?= e($order['postal_code'] ?? '') ?> <?= e($order['city'] ?? '') ?><br>
          <?= e($order['country'] ?? '') ?>
        </dd>
        <dt class="col-4 text-secondary">Notes</dt>
        <dd class="col-8"><?= e($order['order_notes'] ?: '—') ?></dd>
      </dl>
    </div>
  </div>
</div>
<?php
admin_render_footer();
