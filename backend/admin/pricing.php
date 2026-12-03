<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Middleware\AuthGuard;
use App\Repositories\CatalogRepository;
use App\Repositories\PricingRepository;

$admin = AuthGuard::requireAdmin();
$perms = json_decode((string) $admin['permissions_json'], true) ?: [];
$canView = in_array('*', $perms, true) || in_array('pricing.manage', $perms, true) || in_array('pricing.view', $perms, true);
$canEdit = in_array('*', $perms, true) || in_array('pricing.manage', $perms, true);
if (!$canView) {
    http_response_code(403);
    exit('<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Access Restricted — Ellsiax Admin</title><link rel="stylesheet" href="/admin/assets/vendor/bootstrap.min.css"><link rel="stylesheet" href="/admin/assets/admin.css"></head><body class="ad-auth-page"><main class="ad-auth-shell" style="max-width: 620px;"><section class="ad-auth-main"><div class="ad-auth-card text-center"><span class="ad-empty-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span><p class="ad-kicker">403 · Access restricted</p><h1 class="h3 fw-bold">Pricing permission required.</h1><p>Your admin role does not have access to daily pricing.</p><a href="/admin/index.php" class="btn btn-ad-primary">Back to dashboard</a></div></section></main></body></html>');
}

admin_verify_post_csrf();

$pdo = Database::connection();
$pricingRepo = new PricingRepository();
$catalogRepo = new CatalogRepository();

$priceGroups = $pricingRepo->getAllPriceGroups();
$categories = $catalogRepo->getAllCategories();

$flash = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    AuthGuard::requireAdmin('pricing.manage');
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'bulk_save') {
            $matrix = $_POST['matrix'] ?? [];
            $note = trim((string) ($_POST['change_note'] ?? 'Daily bulk price update'));

            $pdo->beginTransaction();
            try {
                $updatedCount = 0;
                foreach ($matrix as $productId => $groupPrices) {
                    $pid = (int) $productId;
                    if ($pid <= 0 || !is_array($groupPrices)) {
                        continue;
                    }
                    foreach ($groupPrices as $groupId => $rawValue) {
                        $gid = (int) $groupId;
                        $valStr = trim((string) $rawValue);
                        if ($valStr === '') {
                            continue;
                        }
                        if (!is_numeric($valStr) || (float) $valStr < 0) {
                            throw new RuntimeException('Negative or non-numeric prices are not allowed (Product #' . $pid . ').');
                        }
                        $pricingRepo->upsertProductGroupPrice($pid, $gid, 1, (float) $valStr, (int) $admin['id'], $note);
                        $updatedCount++;
                    }
                }
                $pdo->commit();
                $flash = 'Daily price table saved (' . $updatedCount . ' price cell(s) processed).';
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }
        } elseif ($action === 'save_tier') {
            $pid = (int) ($_POST['product_id'] ?? 0);
            $gid = (int) ($_POST['price_group_id'] ?? 0);
            $minQty = (int) ($_POST['min_qty'] ?? 0);
            $priceRaw = trim((string) ($_POST['price_chf'] ?? ''));
            $note = trim((string) ($_POST['note'] ?? 'Quantity tier price'));

            if ($pid <= 0 || $gid <= 0 || $minQty < 1) {
                throw new RuntimeException('Select a valid product, price group, and minimum quantity (>= 1).');
            }
            if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
                throw new RuntimeException('Tier price must be a non-negative CHF amount.');
            }
            $pricingRepo->upsertProductGroupPrice($pid, $gid, $minQty, (float) $priceRaw, (int) $admin['id'], $note);
            $flash = 'Quantity tier price saved.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$catFilter = (int) ($_GET['category_id'] ?? 0);
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($catFilter > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $catFilter;
}

$prodStmt = $pdo->prepare(
    'SELECT p.id, p.sku, p.name, p.unit_label, p.is_active, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.name ASC
     LIMIT 200'
);
$prodStmt->execute($params);
$products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch base min_qty=1 prices map
$priceMap = [];
$rows = $pdo->query('SELECT product_id, price_group_id, price_chf FROM product_prices WHERE min_qty = 1')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    $priceMap[(int) $r['product_id']][(int) $r['price_group_id']] = $r['price_chf'];
}

// Fetch quantity tier prices (> 1)
$tiers = $pdo->query(
    'SELECT pp.*, p.sku, p.name AS product_name, pg.name AS group_name
     FROM product_prices pp
     INNER JOIN products p ON p.id = pp.product_id
     INNER JOIN price_groups pg ON pg.id = pp.price_group_id
     WHERE pp.min_qty > 1
     ORDER BY p.name ASC, pg.id ASC, pp.min_qty ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$history = $pricingRepo->getRecentPriceHistory(100);

admin_render_header('Daily Pricing & History (CHF)', 'pricing', $admin);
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
      <h2 class="h6 fw-semibold mb-0">Daily Price Table (CHF, Min Qty 1)</h2>
      <div class="small text-secondary">Edit all 4 price tiers across products and save in one transaction.</div>
    </div>
    <form method="get" action="/admin/pricing.php" class="d-flex flex-wrap gap-2">
      <input type="search" class="form-control form-control-sm ad-filter-search" name="q" value="<?= e($search) ?>" placeholder="Search SKU / name">
      <select class="form-select form-select-sm ad-filter-select" name="category_id">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['id']) ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
  </div>

  <form method="post" action="/admin/pricing.php">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="action" value="bulk_save">

    <div class="table-responsive mb-3">
      <table class="table table-sm align-middle mb-0">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Product</th>
            <?php foreach ($priceGroups as $pg): ?>
              <th style="width: 145px;"><?= e($pg['name']) ?> (CHF)</th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php if ($products === []): ?>
            <tr><td colspan="<?= e(2 + count($priceGroups)) ?>" class="text-center text-secondary py-3">No products available. Add products first to configure prices.</td></tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <?php $pid = (int) $p['id']; ?>
              <tr>
                <td class="ad-tabular small"><?= e($p['sku']) ?></td>
                <td>
                  <div class="fw-medium"><?= e($p['name']) ?></div>
                  <div class="small text-secondary"><?= e($p['category_name']) ?><?= $p['unit_label'] ? ' · ' . e($p['unit_label']) : '' ?></div>
                </td>
                <?php foreach ($priceGroups as $pg): ?>
                  <?php $pgId = (int) $pg['id']; ?>
                  <td>
                    <input type="number" step="0.01" min="0" data-non-negative
                           class="form-control form-control-sm ad-tabular"
                           name="matrix[<?= e($pid) ?>][<?= e($pgId) ?>]"
                           value="<?= e($priceMap[$pid][$pgId] ?? '') ?>"
                           placeholder="0.00"
                           <?= $canEdit ? '' : 'disabled' ?>>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($canEdit && $products !== []): ?>
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-end border-top pt-3">
        <input type="text" class="form-control form-control-sm ad-note-control" name="change_note" placeholder="Optional price update note (e.g. Morning market rate)">
        <button type="submit" class="btn btn-ad-primary btn-sm px-4">Save Daily Prices</button>
      </div>
    <?php endif; ?>
  </form>
</div>

<div class="row g-4 mb-4">
  <?php if ($canEdit): ?>
    <div class="col-12 col-lg-5">
      <div class="ad-card p-3 p-lg-4">
        <h2 class="h6 fw-semibold mb-3">Quantity-Based Tier Pricing (Min Qty &gt; 1)</h2>
        <form method="post" action="/admin/pricing.php">
          <?= admin_csrf_field() ?>
          <input type="hidden" name="action" value="save_tier">
          <div class="mb-2">
            <label class="form-label small fw-medium">Product</label>
            <select class="form-select form-select-sm" name="product_id" required>
              <option value="">Select product...</option>
              <?php foreach ($products as $p): ?>
                <option value="<?= e($p['id']) ?>"><?= e($p['sku']) ?> — <?= e($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-medium">Price Group</label>
              <select class="form-select form-select-sm" name="price_group_id" required>
                <?php foreach ($priceGroups as $pg): ?>
                  <option value="<?= e($pg['id']) ?>"><?= e($pg['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-3">
              <label class="form-label small fw-medium">Min Qty</label>
              <input type="number" class="form-control form-control-sm ad-tabular" name="min_qty" min="2" value="10" required>
            </div>
            <div class="col-3">
              <label class="form-label small fw-medium">CHF</label>
              <input type="number" step="0.01" min="0" data-non-negative class="form-control form-control-sm ad-tabular" name="price_chf" required placeholder="0.00">
            </div>
          </div>
          <div class="mb-3">
            <input type="text" class="form-control form-control-sm" name="note" placeholder="Tier note">
          </div>
          <button type="submit" class="btn btn-outline-primary btn-sm">Save Quantity Tier</button>
        </form>

        <?php if ($tiers !== []): ?>
          <div class="table-responsive mt-3 pt-3 border-top">
            <table class="table table-sm small mb-0">
              <thead>
                <tr><th>SKU</th><th>Group</th><th class="text-end">Min Qty</th><th class="text-end">CHF</th></tr>
              </thead>
              <tbody>
                <?php foreach ($tiers as $t): ?>
                  <tr>
                    <td class="ad-tabular"><?= e($t['sku']) ?></td>
                    <td><?= e($t['group_name']) ?></td>
                    <td class="text-end ad-tabular"><?= e($t['min_qty']) ?>+</td>
                    <td class="text-end ad-tabular fw-semibold"><?= e(number_format((float) $t['price_chf'], 2, '.', '')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="col-12 <?= $canEdit ? 'col-lg-7' : '' ?>">
    <div class="ad-card p-3 p-lg-4">
      <h2 class="h6 fw-semibold mb-3">Price Change History (Date &amp; Time)</h2>
      <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
          <thead>
            <tr>
              <th>Date / Time</th>
              <th>Product</th>
              <th>Group / Customer</th>
              <th class="text-end">Qty</th>
              <th class="text-end">Old → New (CHF)</th>
              <th>By / Note</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($history === []): ?>
              <tr><td colspan="6" class="text-center text-secondary py-3">No price history recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($history as $h): ?>
                <tr>
                  <td class="ad-tabular text-nowrap"><?= e($h['changed_at']) ?></td>
                  <td><span class="ad-tabular"><?= e($h['sku']) ?></span> · <?= e($h['product_name']) ?></td>
                  <td><?= e($h['business_name'] ?: ($h['group_name'] ?: '—')) ?></td>
                  <td class="text-end ad-tabular"><?= e($h['min_qty']) ?>+</td>
                  <td class="text-end ad-tabular">
                    <?= $h['old_price_chf'] !== null ? e(number_format((float) $h['old_price_chf'], 2, '.', '')) : '—' ?>
                    → <strong><?= e(number_format((float) $h['new_price_chf'], 2, '.', '')) ?></strong>
                  </td>
                  <td>
                    <div><?= e($h['admin_name'] ?? 'System') ?></div>
                    <div class="text-secondary"><?= e($h['change_note'] ?? '') ?></div>
                  </td>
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
