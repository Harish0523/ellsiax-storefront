<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Core\Uploader;
use App\Core\Validator;
use App\Middleware\AuthGuard;
use App\Repositories\ContentRepository;

$admin = AuthGuard::requireAdmin('content.manage');
admin_verify_post_csrf();

$pdo = Database::connection();
$contentRepo = new ContentRepository();

$flash = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save_banner') {
            $id = (int) ($_POST['id'] ?? 0);
            $placement = (string) ($_POST['placement'] ?? 'promo');
            if (!in_array($placement, ['hero', 'promo'], true)) {
                $placement = 'promo';
            }
            $title = trim((string) ($_POST['title'] ?? ''));
            $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
            $ctaLabel = trim((string) ($_POST['cta_label'] ?? ''));
            $ctaHref = trim((string) ($_POST['cta_href'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            $v = (new Validator())->required('title', $title, 'Banner title');
            if ($v->fails()) {
                throw new RuntimeException(implode(' ', $v->errors()));
            }

            $imagePath = null;
            if (isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $imagePath = Uploader::storePublicImage($_FILES['image'], 'banners');
            }

            if ($id > 0) {
                if ($imagePath !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE banners SET placement = ?, title = ?, subtitle = ?, cta_label = ?, cta_href = ?, image_path = ?, sort_order = ?, is_active = ? WHERE id = ?'
                    );
                    $stmt->execute([$placement, $title, $subtitle ?: null, $ctaLabel ?: null, $ctaHref ?: null, $imagePath, $sortOrder, $isActive, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE banners SET placement = ?, title = ?, subtitle = ?, cta_label = ?, cta_href = ?, sort_order = ?, is_active = ? WHERE id = ?'
                    );
                    $stmt->execute([$placement, $title, $subtitle ?: null, $ctaLabel ?: null, $ctaHref ?: null, $sortOrder, $isActive, $id]);
                }
                $flash = 'Banner updated.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO banners (placement, title, subtitle, cta_label, cta_href, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$placement, $title, $subtitle ?: null, $ctaLabel ?: null, $ctaHref ?: null, $imagePath, $sortOrder, $isActive]);
                $flash = 'Banner created.';
            }
        } elseif ($action === 'delete_banner') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([$id]);
            $flash = 'Banner deleted.';
        } elseif ($action === 'save_content_settings') {
            $keys = [
                'about_content',
                'import_export_content',
                'contact_address',
                'contact_email',
                'contact_phone',
                'footer_summary',
            ];
            foreach ($keys as $k) {
                $contentRepo->upsertSetting($k, trim((string) ($_POST[$k] ?? '')));
            }
            $flash = 'Company content settings saved.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$editBannerId = (int) ($_GET['edit_banner'] ?? 0);
$editBanner = null;
if ($editBannerId > 0) {
    $bStmt = $pdo->prepare('SELECT * FROM banners WHERE id = ? LIMIT 1');
    $bStmt->execute([$editBannerId]);
    $editBanner = $bStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$banners = $contentRepo->getAllBanners();
$settings = $contentRepo->getAllSettings();

admin_render_header('Content & Banners', 'content', $admin);
?>
<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-lg-5">
    <div class="ad-card p-3 p-lg-4 mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-semibold mb-0"><?= $editBanner ? 'Edit Banner' : 'Add Banner' ?></h2>
        <?php if ($editBanner): ?>
          <a href="/admin/content.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
        <?php endif; ?>
      </div>
      <form method="post" action="/admin/content.php" enctype="multipart/form-data">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="action" value="save_banner">
        <input type="hidden" name="id" value="<?= e($editBanner['id'] ?? 0) ?>">

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Placement</label>
            <select class="form-select form-select-sm" name="placement">
              <option value="hero" <?= ($editBanner['placement'] ?? '') === 'hero' ? 'selected' : '' ?>>Hero</option>
              <option value="promo" <?= ($editBanner['placement'] ?? 'promo') === 'promo' ? 'selected' : '' ?>>Promo</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Sort Order</label>
            <input type="number" class="form-control form-control-sm" name="sort_order" value="<?= e($editBanner['sort_order'] ?? 0) ?>">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Title *</label>
          <input type="text" class="form-control form-control-sm" name="title" required value="<?= e($editBanner['title'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Subtitle</label>
          <input type="text" class="form-control form-control-sm" name="subtitle" value="<?= e($editBanner['subtitle'] ?? '') ?>">
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">CTA Label</label>
            <input type="text" class="form-control form-control-sm" name="cta_label" value="<?= e($editBanner['cta_label'] ?? '') ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">CTA URL</label>
            <input type="text" class="form-control form-control-sm" name="cta_href" value="<?= e($editBanner['cta_href'] ?? '') ?>" placeholder="/pages/products.html">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Banner Image</label>
          <input type="file" class="form-control form-control-sm" name="image" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_active" id="bActive" <?= (!isset($editBanner['is_active']) || (int) $editBanner['is_active'] === 1) ? 'checked' : '' ?>>
          <label class="form-check-label small" for="bActive">Active</label>
        </div>

        <button type="submit" class="btn btn-ad-primary btn-sm w-100"><?= $editBanner ? 'Update Banner' : 'Add Banner' ?></button>
      </form>
    </div>

    <div class="ad-card p-3 p-lg-4">
      <h2 class="h6 fw-semibold mb-3">Existing Banners</h2>
      <?php if ($banners === []): ?>
        <div class="small text-secondary">No banners created yet.</div>
      <?php else: ?>
        <div class="list-group list-group-flush small">
          <?php foreach ($banners as $b): ?>
            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
              <div>
                <span class="badge text-bg-light border me-1"><?= e($b['placement']) ?></span>
                <strong><?= e($b['title']) ?></strong>
                <?= (int) $b['is_active'] === 1 ? '<span class="badge text-bg-success ms-1">Active</span>' : '<span class="badge text-bg-secondary ms-1">Off</span>' ?>
              </div>
              <div class="d-flex gap-1">
                <a href="/admin/content.php?edit_banner=<?= e($b['id']) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">Edit</a>
                <form method="post" action="/admin/content.php">
                  <?= admin_csrf_field() ?>
                  <input type="hidden" name="action" value="delete_banner">
                  <input type="hidden" name="id" value="<?= e($b['id']) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" data-confirm="Delete banner?">Del</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-lg-7">
    <div class="ad-card p-3 p-lg-4">
      <h2 class="h6 fw-semibold mb-3">Site Copy &amp; Contact Information</h2>
      <form method="post" action="/admin/content.php">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="action" value="save_content_settings">

        <div class="mb-3">
          <label class="form-label small fw-medium">About Us Content</label>
          <textarea class="form-control form-control-sm" name="about_content" rows="4"><?= e($settings['about_content'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Import &amp; Export Content</label>
          <textarea class="form-control form-control-sm" name="import_export_content" rows="4"><?= e($settings['import_export_content'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Contact Office Address</label>
          <input type="text" class="form-control form-control-sm" name="contact_address" value="<?= e($settings['contact_address'] ?? '') ?>">
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label class="form-label small fw-medium">Contact Email</label>
            <input type="text" class="form-control form-control-sm" name="contact_email" value="<?= e($settings['contact_email'] ?? '') ?>">
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label small fw-medium">Contact Phone</label>
            <input type="text" class="form-control form-control-sm" name="contact_phone" value="<?= e($settings['contact_phone'] ?? '') ?>">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Footer Company Summary</label>
          <textarea class="form-control form-control-sm" name="footer_summary" rows="2"><?= e($settings['footer_summary'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-ad-primary btn-sm px-4">Save Site Content</button>
      </form>
    </div>
  </div>
</div>
<?php
admin_render_footer();
