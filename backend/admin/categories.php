<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Core\Uploader;
use App\Core\Validator;
use App\Middleware\AuthGuard;
use App\Repositories\CatalogRepository;

$admin = AuthGuard::requireAdmin('categories.manage');
admin_verify_post_csrf();

$pdo = Database::connection();
$repo = new CatalogRepository();
$flash = null;
$error = null;

function slugify_category(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-') ?: ('cat-' . bin2hex(random_bytes(3)));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $slugInput = trim((string) ($_POST['slug'] ?? ''));
            $slug = $slugInput !== '' ? slugify_category($slugInput) : slugify_category($name);
            $description = trim((string) ($_POST['description'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            $v = (new Validator())->required('name', $name, 'Category name');
            if ($v->fails()) {
                throw new RuntimeException(implode(' ', $v->errors()));
            }

            $imagePath = null;
            if (isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $imagePath = Uploader::storePublicImage($_FILES['image'], 'categories');
            }

            // Ensure unique slug
            $dup = $pdo->prepare('SELECT id FROM categories WHERE slug = ? AND id <> ? LIMIT 1');
            $dup->execute([$slug, $id]);
            if ($dup->fetchColumn()) {
                throw new RuntimeException('Category slug "' . $slug . '" is already in use.');
            }

            if ($id > 0) {
                if ($imagePath !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE categories SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ?, image_path = ? WHERE id = ?'
                    );
                    $stmt->execute([$name, $slug, $description !== '' ? $description : null, $sortOrder, $isActive, $imagePath, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE categories SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?'
                    );
                    $stmt->execute([$name, $slug, $description !== '' ? $description : null, $sortOrder, $isActive, $id]);
                }
                $flash = 'Category updated successfully.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO categories (slug, name, description, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$slug, $name, $description !== '' ? $description : null, $imagePath, $sortOrder, $isActive]);
                $flash = 'Category created successfully.';
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('UPDATE categories SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
            $stmt->execute([$id]);
            $flash = 'Category visibility updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $cntStmt->execute([$id]);
            if ((int) $cntStmt->fetchColumn() > 0) {
                throw new RuntimeException('Cannot delete category while products are assigned to it. Deactivate it or reassign products first.');
            }
            $del = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $del->execute([$id]);
            $flash = 'Category deleted.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editCategory = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c
     ORDER BY c.sort_order ASC, c.name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Categories', 'categories', $admin);
?>
<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-lg-4">
    <div class="ad-card p-3 p-lg-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-semibold mb-0"><?= $editCategory ? 'Edit Category' : 'Add Category' ?></h2>
        <?php if ($editCategory): ?>
          <a href="/admin/categories.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
        <?php endif; ?>
      </div>
      <form method="post" action="/admin/categories.php" enctype="multipart/form-data">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($editCategory['id'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Category Name *</label>
          <input type="text" class="form-control form-control-sm" name="name" required value="<?= e($editCategory['name'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Slug (optional)</label>
          <input type="text" class="form-control form-control-sm" name="slug" value="<?= e($editCategory['slug'] ?? '') ?>" placeholder="auto-generated-from-name">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Description</label>
          <textarea class="form-control form-control-sm" name="description" rows="3"><?= e($editCategory['description'] ?? '') ?></textarea>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Sort Order</label>
            <input type="number" class="form-control form-control-sm" name="sort_order" value="<?= e($editCategory['sort_order'] ?? 0) ?>">
          </div>
          <div class="col-6 d-flex align-items-end pb-1">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_active" id="catActive" <?= (!isset($editCategory['is_active']) || (int) $editCategory['is_active'] === 1) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="catActive">Active</label>
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Category Image (JPG/PNG/WebP, max 4MB)</label>
          <input type="file" class="form-control form-control-sm" name="image" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($editCategory['image_path'])): ?>
            <div class="mt-2 small text-secondary">Current: <span class="ad-tabular"><?= e($editCategory['image_path']) ?></span></div>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-ad-primary btn-sm w-100">
          <?= $editCategory ? 'Update Category' : 'Create Category' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <div class="ad-card p-3 p-lg-4">
      <h2 class="h6 fw-semibold mb-3">All Categories (<?= e(count($categories)) ?>)</h2>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>Sort</th>
              <th>Name & Slug</th>
              <th class="text-end">Products</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($categories === []): ?>
              <tr><td colspan="5" class="text-center text-secondary py-3">No categories found.</td></tr>
            <?php else: ?>
              <?php foreach ($categories as $cat): ?>
                <tr>
                  <td class="ad-tabular"><?= e($cat['sort_order']) ?></td>
                  <td>
                    <div class="fw-medium"><?= e($cat['name']) ?></div>
                    <div class="small text-secondary ad-tabular"><?= e($cat['slug']) ?></div>
                  </td>
                  <td class="text-end ad-tabular"><?= e($cat['product_count']) ?></td>
                  <td>
                    <?php if ((int) $cat['is_active'] === 1): ?>
                      <span class="badge text-bg-success">Active</span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="/admin/categories.php?edit=<?= e($cat['id']) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                      <form method="post" action="/admin/categories.php" class="d-inline">
                        <?= admin_csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= e($cat['id']) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                          <?= (int) $cat['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                        </button>
                      </form>
                      <?php if ((int) $cat['product_count'] === 0): ?>
                        <form method="post" action="/admin/categories.php" class="d-inline">
                          <?= admin_csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= e($cat['id']) ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete category <?= e($cat['name']) ?>?">Delete</button>
                        </form>
                      <?php endif; ?>
                    </div>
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
