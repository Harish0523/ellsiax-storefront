<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Core\Validator;
use App\Middleware\AuthGuard;
use App\Repositories\ContentRepository;

$admin = AuthGuard::requireAdmin('*');
admin_verify_post_csrf();

$pdo = Database::connection();
$contentRepo = new ContentRepository();

$flash = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save_settings') {
            $companyName = trim((string) ($_POST['company_name'] ?? 'Ellsiax Technologies (Pvt) Ltd'));
            $deliveryFlat = trim((string) ($_POST['delivery_flat_chf'] ?? '0.00'));
            $freeThreshold = trim((string) ($_POST['free_delivery_threshold_chf'] ?? '0.00'));
            $taxRate = trim((string) ($_POST['tax_rate_percent'] ?? '2.60'));
            $taxMode = (string) ($_POST['tax_mode'] ?? 'inclusive');
            $requireDoc = isset($_POST['require_business_document']) ? '1' : '0';

            if (!is_numeric($deliveryFlat) || (float) $deliveryFlat < 0) {
                throw new RuntimeException('Flat delivery fee must be a non-negative CHF amount.');
            }
            if (!is_numeric($freeThreshold) || (float) $freeThreshold < 0) {
                throw new RuntimeException('Free delivery threshold must be a non-negative CHF amount.');
            }
            if (!is_numeric($taxRate) || (float) $taxRate < 0 || (float) $taxRate > 100) {
                throw new RuntimeException('Tax rate percent must be between 0 and 100.');
            }
            if (!in_array($taxMode, ['inclusive', 'exclusive'], true)) {
                $taxMode = 'inclusive';
            }

            $contentRepo->upsertSetting('company_name', $companyName);
            $contentRepo->upsertSetting('delivery_flat_chf', number_format((float) $deliveryFlat, 2, '.', ''));
            $contentRepo->upsertSetting('free_delivery_threshold_chf', number_format((float) $freeThreshold, 2, '.', ''));
            $contentRepo->upsertSetting('tax_rate_percent', number_format((float) $taxRate, 2, '.', ''));
            $contentRepo->upsertSetting('tax_mode', $taxMode);
            $contentRepo->upsertSetting('require_business_document', $requireDoc);

            $flash = 'Store, delivery, tax, and onboarding settings saved.';
        } elseif ($action === 'create_admin') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $roleId = (int) ($_POST['role_id'] ?? 0);
            $password = (string) ($_POST['password'] ?? '');

            $v = (new Validator())
                ->required('full_name', $fullName, 'Full name')
                ->required('email', $email, 'Email')
                ->email('email', $email)
                ->positiveInt('role_id', $roleId, 'Role')
                ->minLen('password', $password, 10, 'Password');
            if ($v->fails()) {
                throw new RuntimeException(implode(' ', $v->errors()));
            }

            $dup = $pdo->prepare('SELECT id FROM admins WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetchColumn()) {
                throw new RuntimeException('An admin account with this email already exists.');
            }

            $ins = $pdo->prepare('INSERT INTO admins (role_id, full_name, email, password_hash, is_active) VALUES (?, ?, ?, ?, 1)');
            $ins->execute([$roleId, $fullName, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $flash = 'Admin user created.';
        } elseif ($action === 'toggle_admin') {
            $targetId = (int) ($_POST['admin_id'] ?? 0);
            if ($targetId === (int) $admin['id']) {
                throw new RuntimeException('You cannot deactivate your own active Super Admin session.');
            }
            $pdo->prepare('UPDATE admins SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$targetId]);
            $flash = 'Admin status updated.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$settings = $contentRepo->getAllSettings();
$roles = $pdo->query('SELECT * FROM admin_roles ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$admins = $pdo->query(
    'SELECT a.id, a.full_name, a.email, a.is_active, a.last_login_at, ar.name AS role_name
     FROM admins a
     INNER JOIN admin_roles ar ON ar.id = a.role_id
     ORDER BY a.id ASC'
)->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Settings, Delivery, Tax & Admin Roles', 'settings', $admin);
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
      <h2 class="h6 fw-semibold mb-3">Delivery, Swiss VAT &amp; Business Onboarding</h2>
      <form method="post" action="/admin/settings.php">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">

        <div class="mb-3">
          <label class="form-label small fw-medium">Company Display Name</label>
          <input type="text" class="form-control form-control-sm" name="company_name" value="<?= e($settings['company_name'] ?? 'Ellsiax Technologies (Pvt) Ltd') ?>" required>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Flat Delivery Fee (CHF)</label>
            <input type="number" step="0.01" min="0" data-non-negative class="form-control form-control-sm ad-tabular" name="delivery_flat_chf" value="<?= e($settings['delivery_flat_chf'] ?? '0.00') ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Free Delivery Over (CHF)</label>
            <input type="number" step="0.01" min="0" data-non-negative class="form-control form-control-sm ad-tabular" name="free_delivery_threshold_chf" value="<?= e($settings['free_delivery_threshold_chf'] ?? '0.00') ?>">
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Tax / VAT Rate (%)</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm ad-tabular" name="tax_rate_percent" value="<?= e($settings['tax_rate_percent'] ?? '2.60') ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Tax Mode</label>
            <select class="form-select form-select-sm" name="tax_mode">
              <option value="inclusive" <?= ($settings['tax_mode'] ?? 'inclusive') === 'inclusive' ? 'selected' : '' ?>>Inclusive</option>
              <option value="exclusive" <?= ($settings['tax_mode'] ?? '') === 'exclusive' ? 'selected' : '' ?>>Exclusive (Add at Checkout)</option>
            </select>
          </div>
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="require_business_document" id="reqDoc" <?= ($settings['require_business_document'] ?? '0') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label small" for="reqDoc">Require business registration document upload on signup</label>
        </div>

        <button type="submit" class="btn btn-ad-primary btn-sm px-4">Save Store Settings</button>
      </form>
    </div>

    <div class="ad-card p-3 p-lg-4">
      <h2 class="h6 fw-semibold mb-3">Create Admin User</h2>
      <form method="post" action="/admin/settings.php">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="action" value="create_admin">

        <div class="mb-2">
          <label class="form-label small fw-medium">Full Name</label>
          <input type="text" class="form-control form-control-sm" name="full_name" required>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-medium">Email</label>
          <input type="email" class="form-control form-control-sm" name="email" required>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-medium">Role</label>
          <select class="form-select form-select-sm" name="role_id" required>
            <?php foreach ($roles as $r): ?>
              <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Password (min 10 chars)</label>
          <input type="password" class="form-control form-control-sm" name="password" minlength="10" required>
        </div>

        <button type="submit" class="btn btn-outline-primary btn-sm">Add Admin User</button>
      </form>
    </div>
  </div>

  <div class="col-12 col-lg-7">
    <div class="ad-card p-3 p-lg-4 mb-4">
      <h2 class="h6 fw-semibold mb-3">Admin Accounts</h2>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr><th>Name &amp; Email</th><th>Role</th><th>Last Login</th><th>Status</th><th class="text-end">Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($admins as $a): ?>
              <tr>
                <td>
                  <div class="fw-medium"><?= e($a['full_name']) ?></div>
                  <div class="small text-secondary"><?= e($a['email']) ?></div>
                </td>
                <td class="small"><?= e($a['role_name']) ?></td>
                <td class="small ad-tabular"><?= e($a['last_login_at'] ?? 'Never') ?></td>
                <td><?= (int) $a['is_active'] === 1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Disabled</span>' ?></td>
                <td class="text-end">
                  <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
                    <form method="post" action="/admin/settings.php" class="d-inline">
                      <?= admin_csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_admin">
                      <input type="hidden" name="admin_id" value="<?= e($a['id']) ?>">
                      <button type="submit" class="btn btn-sm btn-outline-secondary">
                        <?= (int) $a['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="small text-secondary">Current</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="ad-card p-3 p-lg-4">
      <h2 class="h6 fw-semibold mb-3">Role Permissions Reference</h2>
      <div class="table-responsive">
        <table class="table table-sm small mb-0">
          <thead><tr><th>Role</th><th>Permissions</th></tr></thead>
          <tbody>
            <?php foreach ($roles as $r): ?>
              <tr>
                <td class="fw-medium"><?= e($r['name']) ?></td>
                <td class="ad-tabular ad-wrap-text"><?= e($r['permissions_json']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
admin_render_footer();
