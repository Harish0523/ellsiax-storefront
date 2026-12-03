<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Core\Uploader;
use App\Core\Validator;
use App\Middleware\AuthGuard;
use App\Repositories\CatalogRepository;
use App\Repositories\PricingRepository;
use App\Services\StockEngine;

$admin = AuthGuard::requireAdmin('products.manage');
admin_verify_post_csrf();

$pdo = Database::connection();
$catalogRepo = new CatalogRepository();
$pricingRepo = new PricingRepository();
$stockEngine = new StockEngine();

$priceGroups = $pricingRepo->getAllPriceGroups();
$categories = $catalogRepo->getAllCategories();

$flash = null;
$error = null;

function slugify_product(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-') ?: ('prod-' . bin2hex(random_bytes(3)));
}

function normalize_multi_files(array $filesInput): array
{
    $normalized = [];
    if (!isset($filesInput['name']) || !is_array($filesInput['name'])) {
        return $normalized;
    }
    foreach ($filesInput['name'] as $idx => $name) {
        $err = (int) ($filesInput['error'][$idx] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $normalized[] = [
            'name' => $name,
            'type' => $filesInput['type'][$idx] ?? '',
            'tmp_name' => $filesInput['tmp_name'][$idx] ?? '',
            'error' => $err,
            'size' => $filesInput['size'][$idx] ?? 0,
        ];
    }
    return $normalized;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $sku = trim((string) ($_POST['sku'] ?? ''));
            $name = trim((string) ($_POST['name'] ?? ''));
            $slugInput = trim((string) ($_POST['slug'] ?? ''));
            $slug = $slugInput !== '' ? slugify_product($slugInput) : slugify_product($name);
            $shortDesc = trim((string) ($_POST['short_description'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $unitLabel = trim((string) ($_POST['unit_label'] ?? ''));
            $lowStockThreshold = max(0, (int) ($_POST['low_stock_threshold'] ?? 10));
            $minOrderQty = max(1, (int) ($_POST['min_order_qty'] ?? 1));
            $initialStockQty = max(0, (int) ($_POST['stock_qty'] ?? 0));
            $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
            $isNewArrival = isset($_POST['is_new_arrival']) ? 1 : 0;
            $isPopular = isset($_POST['is_popular']) ? 1 : 0;
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            $v = (new Validator())
                ->positiveInt('category_id', $categoryId, 'Category')
                ->required('sku', $sku, 'SKU')
                ->required('name', $name, 'Product name');

            $postedPrices = $_POST['prices'] ?? [];
            foreach ($priceGroups as $pg) {
                $pgId = (int) $pg['id'];
                $rawPrice = $postedPrices[$pgId] ?? '';
                if ($rawPrice !== '' && (!is_numeric($rawPrice) || (float) $rawPrice < 0)) {
                    $v->addError('price_' . $pgId, $pg['name'] . ' price must be a non-negative CHF amount.');
                }
            }

            if ($v->fails()) {
                throw new RuntimeException(implode(' ', $v->errors()));
            }

            $dupSku = $pdo->prepare('SELECT id FROM products WHERE sku = ? AND id <> ? LIMIT 1');
            $dupSku->execute([$sku, $id]);
            if ($dupSku->fetchColumn()) {
                throw new RuntimeException('SKU "' . $sku . '" already exists.');
            }

            $dupSlug = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id <> ? LIMIT 1');
            $dupSlug->execute([$slug, $id]);
            if ($dupSlug->fetchColumn()) {
                throw new RuntimeException('Product slug "' . $slug . '" already exists.');
            }

            $mainUploadPath = null;
            if (isset($_FILES['main_image']) && (int) ($_FILES['main_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $mainUploadPath = Uploader::storePublicImage($_FILES['main_image'], 'products');
            }
            $extraUploads = [];
            if (isset($_FILES['extra_images'])) {
                foreach (normalize_multi_files($_FILES['extra_images']) as $extraFile) {
                    $extraUploads[] = Uploader::storePublicImage($extraFile, 'products');
                }
            }

            $pdo->beginTransaction();
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE products
                         SET category_id = ?, sku = ?, slug = ?, name = ?, short_description = ?, description = ?,
                             unit_label = ?, low_stock_threshold = ?, min_order_qty = ?,
                             is_featured = ?, is_new_arrival = ?, is_popular = ?, is_active = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([
                        $categoryId,
                        $sku,
                        $slug,
                        $name,
                        $shortDesc !== '' ? $shortDesc : null,
                        $description !== '' ? $description : null,
                        $unitLabel !== '' ? $unitLabel : null,
                        $lowStockThreshold,
                        $minOrderQty,
                        $isFeatured,
                        $isNewArrival,
                        $isPopular,
                        $isActive,
                        $id,
                    ]);
                    $productId = $id;
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO products
                         (category_id, sku, slug, name, short_description, description, unit_label,
                          stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $categoryId,
                        $sku,
                        $slug,
                        $name,
                        $shortDesc !== '' ? $shortDesc : null,
                        $description !== '' ? $description : null,
                        $unitLabel !== '' ? $unitLabel : null,
                        $lowStockThreshold,
                        $minOrderQty,
                        $isFeatured,
                        $isNewArrival,
                        $isPopular,
                        $isActive,
                    ]);
                    $productId = (int) $pdo->lastInsertId();
                }

                // Save 4 group prices for min_qty = 1
                foreach ($priceGroups as $pg) {
                    $pgId = (int) $pg['id'];
                    $raw = $postedPrices[$pgId] ?? '';
                    if ($raw !== '' && is_numeric($raw)) {
                        $pricingRepo->upsertProductGroupPrice(
                            $productId,
                            $pgId,
                            1,
                            (float) $raw,
                            (int) $admin['id'],
                            'Product editor update'
                        );
                    }
                }

                if ($mainUploadPath !== null) {
                    $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
                    $insImg = $pdo->prepare(
                        'INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 0)'
                    );
                    $insImg->execute([$productId, $mainUploadPath, $name]);
                }

                $sortNext = 10;
                foreach ($extraUploads as $extraPath) {
                    $insExtra = $pdo->prepare(
                        'INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 0, ?)'
                    );
                    $insExtra->execute([$productId, $extraPath, $name, $sortNext]);
                    $sortNext += 10;
                }

                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }

            // Record initial stock movement for new product if > 0
            if ($id === 0 && $initialStockQty > 0) {
                $stockEngine->adjustManual($productId, $initialStockQty, 'restock', (int) $admin['id'], 'Initial product stock');
            }

            $flash = $id > 0 ? 'Product updated successfully.' : 'Product created successfully.';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE products SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]);
            $flash = 'Product status updated.';
        } elseif ($action === 'set_primary_image') {
            $imgId = (int) ($_POST['image_id'] ?? 0);
            $productId = (int) ($_POST['product_id'] ?? 0);
            $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
            $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?')->execute([$imgId, $productId]);
            $flash = 'Primary product image updated.';
        } elseif ($action === 'delete_image') {
            $imgId = (int) ($_POST['image_id'] ?? 0);
            $productId = (int) ($_POST['product_id'] ?? 0);
            $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$imgId, $productId]);
            $flash = 'Image removed.';
        } elseif ($action === 'delete_product') {
            $id = (int) ($_POST['id'] ?? 0);
            $ordCheck = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
            $ordCheck->execute([$id]);
            if ((int) $ordCheck->fetchColumn() > 0) {
                throw new RuntimeException('Product has historical order records and cannot be deleted. Disable it instead.');
            }
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            $flash = 'Product deleted.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$showNew = isset($_GET['new']);
$editProduct = null;
$editPricesMap = [];
$editImages = [];

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($editProduct) {
        foreach ($pricingRepo->getProductGroupPrices($editId) as $pr) {
            if ((int) $pr['min_qty'] === 1) {
                $editPricesMap[(int) $pr['price_group_id']] = $pr['price_chf'];
            }
        }
        $editImages = $catalogRepo->getProductImages($editId);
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

$listStmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name,
            (SELECT pp.price_chf FROM product_prices pp INNER JOIN price_groups pg ON pg.id = pp.price_group_id
             WHERE pp.product_id = p.id AND pg.code = 'retail' AND pp.min_qty = 1 LIMIT 1) AS retail_price_chf
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY p.updated_at DESC, p.id DESC
     LIMIT 200"
);
$listStmt->execute($params);
$products = $listStmt->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Products', 'products', $admin);
?>
<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($editProduct || $showNew): ?>
  <div class="ad-card p-3 p-lg-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h6 fw-semibold mb-0"><?= $editProduct ? 'Edit Product: ' . e($editProduct['name']) : 'Create New Product' ?></h2>
      <a href="/admin/products.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>

    <form method="post" action="/admin/products.php<?= $editProduct ? '?edit=' . e($editProduct['id']) : '' ?>" enctype="multipart/form-data">
      <?= admin_csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= e($editProduct['id'] ?? 0) ?>">

      <div class="row g-3">
        <div class="col-12 col-md-4">
          <label class="form-label small fw-medium">Category *</label>
          <select class="form-select form-select-sm" name="category_id" required>
            <option value="">Select category...</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['id']) ?>" <?= ((int) ($editProduct['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-4">
          <label class="form-label small fw-medium">SKU *</label>
          <input type="text" class="form-control form-control-sm" name="sku" required value="<?= e($editProduct['sku'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-4">
          <label class="form-label small fw-medium">Unit Label</label>
          <input type="text" class="form-control form-control-sm" name="unit_label" placeholder="e.g. 25 kg bag / 1 L carton" value="<?= e($editProduct['unit_label'] ?? '') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="form-label small fw-medium">Product Name *</label>
          <input type="text" class="form-control form-control-sm" name="name" required value="<?= e($editProduct['name'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label small fw-medium">Slug (optional)</label>
          <input type="text" class="form-control form-control-sm" name="slug" value="<?= e($editProduct['slug'] ?? '') ?>" placeholder="auto-generated-from-name">
        </div>

        <div class="col-12">
          <label class="form-label small fw-medium">Short Description</label>
          <input type="text" class="form-control form-control-sm" name="short_description" maxlength="320" value="<?= e($editProduct['short_description'] ?? '') ?>">
        </div>

        <div class="col-12">
          <label class="form-label small fw-medium">Full Description</label>
          <textarea class="form-control form-control-sm" name="description" rows="4"><?= e($editProduct['description'] ?? '') ?></textarea>
        </div>

        <div class="col-4 col-md-3">
          <label class="form-label small fw-medium">Min Order Qty</label>
          <input type="number" class="form-control form-control-sm" name="min_order_qty" min="1" value="<?= e($editProduct['min_order_qty'] ?? 1) ?>">
        </div>
        <div class="col-4 col-md-3">
          <label class="form-label small fw-medium">Low-Stock Alert</label>
          <input type="number" class="form-control form-control-sm" name="low_stock_threshold" min="0" value="<?= e($editProduct['low_stock_threshold'] ?? 10) ?>">
        </div>
        <?php if (!$editProduct): ?>
          <div class="col-4 col-md-3">
            <label class="form-label small fw-medium">Initial Stock Qty</label>
            <input type="number" class="form-control form-control-sm" name="stock_qty" min="0" value="0">
          </div>
        <?php else: ?>
          <div class="col-4 col-md-3">
            <label class="form-label small fw-medium">Current Stock</label>
            <div class="form-control form-control-sm bg-light ad-tabular ad-static-field">
              <?= e($editProduct['stock_qty']) ?> <a href="/admin/stock.php" class="ms-2 small">Adjust</a>
            </div>
          </div>
        <?php endif; ?>

        <div class="col-12">
          <div class="d-flex flex-wrap gap-3 pt-1">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_active" id="pActive" <?= (!isset($editProduct['is_active']) || (int) $editProduct['is_active'] === 1) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="pActive">Active</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_featured" id="pFeat" <?= !empty($editProduct['is_featured']) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="pFeat">Featured</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_new_arrival" id="pNew" <?= !empty($editProduct['is_new_arrival']) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="pNew">New Arrival</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_popular" id="pPop" <?= !empty($editProduct['is_popular']) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="pPop">Popular</label>
            </div>
          </div>
        </div>

        <div class="col-12 border-top pt-3 mt-3">
          <h3 class="h6 fw-semibold mb-2">4-Tier Product Pricing (CHF, Min Qty 1)</h3>
          <div class="row g-3">
            <?php foreach ($priceGroups as $pg): ?>
              <?php $pgId = (int) $pg['id']; ?>
              <div class="col-6 col-md-3">
                <label class="form-label small fw-medium"><?= e($pg['name']) ?> (CHF)</label>
                <input type="number" step="0.01" min="0" data-non-negative class="form-control form-control-sm ad-tabular"
                       name="prices[<?= e($pgId) ?>]"
                       value="<?= e($editPricesMap[$pgId] ?? '') ?>"
                       placeholder="0.00">
              </div>
            <?php endforeach; ?>
          </div>
          <div class="form-text small">Negative prices are blocked. All changes are logged in price history.</div>
        </div>

        <div class="col-12 border-top pt-3 mt-3">
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label class="form-label small fw-medium">Main Product Image</label>
              <input type="file" class="form-control form-control-sm" name="main_image" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label small fw-medium">Additional Gallery Images</label>
              <input type="file" class="form-control form-control-sm" name="extra_images[]" multiple accept="image/jpeg,image/png,image/webp">
            </div>
          </div>
        </div>

        <div class="col-12 pt-2">
          <button type="submit" class="btn btn-ad-primary btn-sm px-4">
            <?= $editProduct ? 'Save Product Changes' : 'Create Product' ?>
          </button>
        </div>
      </div>
    </form>

    <?php if ($editProduct && $editImages !== []): ?>
      <div class="border-top pt-3 mt-4">
        <h3 class="h6 fw-semibold mb-2">Uploaded Images</h3>
        <div class="d-flex flex-wrap gap-3">
          <?php foreach ($editImages as $img): ?>
            <div class="ad-image-card">
              <div class="ad-tabular text-truncate mb-1" title="<?= e($img['image_path']) ?>"><?= e(basename((string) $img['image_path'])) ?></div>
              <div class="mb-2">
                <?= (int) $img['is_primary'] === 1 ? '<span class="badge text-bg-success">Primary</span>' : '<span class="badge text-bg-secondary">Gallery</span>' ?>
              </div>
              <div class="d-flex gap-1">
                <?php if ((int) $img['is_primary'] !== 1): ?>
                  <form method="post" action="/admin/products.php?edit=<?= e($editProduct['id']) ?>">
                    <?= admin_csrf_field() ?>
                    <input type="hidden" name="action" value="set_primary_image">
                    <input type="hidden" name="product_id" value="<?= e($editProduct['id']) ?>">
                    <input type="hidden" name="image_id" value="<?= e($img['id']) ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Primary</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="/admin/products.php?edit=<?= e($editProduct['id']) ?>">
                  <?= admin_csrf_field() ?>
                  <input type="hidden" name="action" value="delete_image">
                  <input type="hidden" name="product_id" value="<?= e($editProduct['id']) ?>">
                  <input type="hidden" name="image_id" value="<?= e($img['id']) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" data-confirm="Remove this image?">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="ad-card p-3 p-lg-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="/admin/products.php" class="d-flex flex-wrap gap-2">
      <input type="search" class="form-control form-control-sm ad-filter-search" name="q" value="<?= e($search) ?>" placeholder="Search name or SKU">
      <select class="form-select form-select-sm ad-filter-select" name="category_id">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['id']) ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
    <a href="/admin/products.php?new=1" class="btn btn-ad-primary btn-sm">+ Add Product</a>
  </div>

  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>SKU</th>
          <th>Product</th>
          <th>Category</th>
          <th class="text-end">Retail (CHF)</th>
          <th class="text-end">Stock</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($products === []): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">No products found.</td></tr>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <tr>
              <td class="ad-tabular small"><?= e($p['sku']) ?></td>
              <td>
                <div class="fw-medium"><?= e($p['name']) ?></div>
                <div class="small text-secondary"><?= e($p['unit_label'] ?: $p['slug']) ?></div>
              </td>
              <td class="small"><?= e($p['category_name']) ?></td>
              <td class="text-end ad-tabular"><?= $p['retail_price_chf'] !== null ? e(number_format((float) $p['retail_price_chf'], 2, '.', '')) : '—' ?></td>
              <td class="text-end ad-tabular <?= (int) $p['stock_qty'] <= (int) $p['low_stock_threshold'] ? 'text-danger fw-bold' : '' ?>">
                <?= e($p['stock_qty']) ?>
              </td>
              <td>
                <?= (int) $p['is_active'] === 1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="/admin/products.php?edit=<?= e($p['id']) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                  <form method="post" action="/admin/products.php" class="d-inline">
                    <?= admin_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><?= (int) $p['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
                  </form>
                  <form method="post" action="/admin/products.php" class="d-inline">
                    <?= admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete product <?= e($p['sku']) ?>?">Delete</button>
                  </form>
                </div>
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
