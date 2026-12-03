<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Middleware\AuthGuard;
use App\Repositories\StockRepository;
use App\Services\StockEngine;

$admin = AuthGuard::requireAdmin('stock.manage');
admin_verify_post_csrf();

$pdo = Database::connection();
$stockRepo = new StockRepository();
$stockEngine = new StockEngine();

$flash = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0);

    try {
        if ($action === 'update_stock') {
            $newQty = (int) ($_POST['stock_qty'] ?? -1);
            $movementType = (string) ($_POST['movement_type'] ?? 'manual_adjustment');
            if (!in_array($movementType, ['restock', 'manual_adjustment'], true)) {
                $movementType = 'manual_adjustment';
            }
            $note = trim((string) ($_POST['note'] ?? ''));
            $stockEngine->adjustManual($productId, $newQty, $movementType, (int) $admin['id'], $note);
            $flash = 'Stock updated and movement recorded.';
        } elseif ($action === 'mark_out_of_stock') {
            $stockEngine->adjustManual($productId, 0, 'out_of_stock_mark', (int) $admin['id'], 'Marked out of stock by admin');
            $flash = 'Product marked out of stock (0).';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$filterLow = isset($_GET['low']);
$sql = 'SELECT p.id, p.sku, p.name, p.stock_qty, p.low_stock_threshold, p.is_active, c.name AS category_name
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id';
if ($filterLow) {
    $sql .= ' WHERE p.stock_qty <= p.low_stock_threshold';
}
$sql .= ' ORDER BY p.stock_qty ASC, p.name ASC LIMIT 250';
$products = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$lowStockCount = count($stockRepo->getLowStockProducts());
$movements = $stockRepo->getRecentMovements(100);

admin_render_header('Stock Management & Alerts', 'stock', $admin);
?>
<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<div class="ad-card p-3 p-lg-4 mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h2 class="h6 fw-semibold mb-0">Inventory Levels</h2>
      <div class="small text-secondary">Low-stock alerts: <strong><?= e($lowStockCount) ?></strong></div>
    </div>
    <div class="d-flex gap-2">
      <a href="/admin/stock.php" class="btn btn-sm <?= !$filterLow ? 'btn-ad-primary' : 'btn-outline-secondary' ?>">All Products</a>
      <a href="/admin/stock.php?low=1" class="btn btn-sm <?= $filterLow ? 'btn-danger' : 'btn-outline-danger' ?>">Low Stock Only (<?= e($lowStockCount) ?>)</a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>SKU</th>
          <th>Product</th>
          <th class="text-end">Current Qty</th>
          <th class="text-end">Threshold</th>
          <th>Update Quantity</th>
          <th class="text-end">Quick Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($products === []): ?>
          <tr><td colspan="6" class="text-center text-secondary py-3">No products match this view.</td></tr>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <?php $isLow = (int) $p['stock_qty'] <= (int) $p['low_stock_threshold']; ?>
            <tr>
              <td class="ad-tabular small"><?= e($p['sku']) ?></td>
              <td>
                <div class="fw-medium"><?= e($p['name']) ?></div>
                <div class="small text-secondary"><?= e($p['category_name']) ?></div>
              </td>
              <td class="text-end ad-tabular fw-bold <?= $isLow ? 'text-danger' : '' ?>">
                <?= e($p['stock_qty']) ?>
                <?php if ((int) $p['stock_qty'] === 0): ?>
                  <span class="badge text-bg-danger ms-1">Out</span>
                <?php elseif ($isLow): ?>
                  <span class="badge text-bg-warning ms-1">Low</span>
                <?php endif; ?>
              </td>
              <td class="text-end ad-tabular text-secondary"><?= e($p['low_stock_threshold']) ?></td>
              <td>
                <form method="post" action="/admin/stock.php<?= $filterLow ? '?low=1' : '' ?>" class="ad-stock-form d-flex flex-wrap gap-1 align-items-center">
                  <?= admin_csrf_field() ?>
                  <input type="hidden" name="action" value="update_stock">
                  <input type="hidden" name="product_id" value="<?= e($p['id']) ?>">
                  <input type="number" min="0" class="form-control form-control-sm ad-tabular ad-stock-qty" name="stock_qty" value="<?= e($p['stock_qty']) ?>" required>
                  <select class="form-select form-select-sm ad-stock-type" name="movement_type">
                    <option value="restock">Restock</option>
                    <option value="manual_adjustment">Adjustment</option>
                  </select>
                  <input type="text" class="form-control form-control-sm ad-stock-note" name="note" placeholder="Note">
                  <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                </form>
              </td>
              <td class="text-end">
                <form method="post" action="/admin/stock.php<?= $filterLow ? '?low=1' : '' ?>" class="d-inline">
                  <?= admin_csrf_field() ?>
                  <input type="hidden" name="action" value="mark_out_of_stock">
                  <input type="hidden" name="product_id" value="<?= e($p['id']) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" <?= (int) $p['stock_qty'] === 0 ? 'disabled' : '' ?>>Mark Out of Stock</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="ad-card p-3 p-lg-4">
  <h2 class="h6 fw-semibold mb-3">Stock Movement History</h2>
  <div class="table-responsive">
    <table class="table table-sm small align-middle mb-0">
      <thead>
        <tr>
          <th>Date / Time</th>
          <th>SKU &amp; Product</th>
          <th>Type</th>
          <th class="text-end">Change</th>
          <th class="text-end">Balance</th>
          <th>Reference / Note</th>
          <th>Admin</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($movements === []): ?>
          <tr><td colspan="7" class="text-center text-secondary py-3">No stock movements recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td class="ad-tabular text-nowrap"><?= e($m['created_at']) ?></td>
              <td><span class="ad-tabular"><?= e($m['sku']) ?></span> · <?= e($m['product_name']) ?></td>
              <td><?= e($m['movement_type']) ?></td>
              <td class="text-end ad-tabular <?= (int) $m['change_qty'] < 0 ? 'text-danger' : 'text-success' ?>">
                <?= (int) $m['change_qty'] > 0 ? '+' . e($m['change_qty']) : e($m['change_qty']) ?>
              </td>
              <td class="text-end ad-tabular fw-semibold"><?= e($m['balance_after']) ?></td>
              <td><?= e(trim(($m['reference_id'] ? $m['reference_id'] . ' — ' : '') . ($m['note'] ?? ''))) ?></td>
              <td><?= e($m['admin_name'] ?? 'Checkout') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render_footer();
