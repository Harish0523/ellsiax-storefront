<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Middleware\AuthGuard;
use App\Repositories\BusinessRepository;
use App\Repositories\PricingRepository;
use App\Services\BusinessService;

$admin = AuthGuard::requireAdmin('business.manage');
admin_verify_post_csrf();

$pdo = Database::connection();
$bizRepo = new BusinessRepository();
$bizService = new BusinessService($bizRepo);
$pricingRepo = new PricingRepository();

$flash = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $customerId = (int) ($_POST['customer_id'] ?? 0);

    try {
        if ($action === 'update_status') {
            $newStatus = (string) ($_POST['status'] ?? '');
            $priceGroupId = (int) ($_POST['price_group_id'] ?? 0);
            $country = trim((string) ($_POST['country'] ?? ''));
            $notes = trim((string) ($_POST['notes'] ?? ''));

            $bizService->adminChangeStatus(
                $customerId,
                $newStatus,
                $priceGroupId > 0 ? $priceGroupId : null,
                $country,
                $notes,
                (int) $admin['id']
            );
            $flash = 'Business customer status and price group updated.';
        } elseif ($action === 'save_custom_price') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $minQty = max(1, (int) ($_POST['min_qty'] ?? 1));
            $priceRaw = trim((string) ($_POST['price_chf'] ?? ''));
            $note = trim((string) ($_POST['note'] ?? 'Customer-specific rate'));

            if ($productId <= 0 || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
                throw new RuntimeException('Select a valid product and a non-negative CHF price.');
            }
            $pricingRepo->upsertCustomerSpecificPrice(
                $customerId,
                $productId,
                $minQty,
                (float) $priceRaw,
                (int) $admin['id'],
                $note
            );
            $flash = 'Customer-specific price saved.';
        } elseif ($action === 'delete_custom_price') {
            $overrideId = (int) ($_POST['override_id'] ?? 0);
            $del = $pdo->prepare('DELETE FROM customer_specific_prices WHERE id = ? AND business_customer_id = ?');
            $del->execute([$overrideId, $customerId]);
            $flash = 'Customer-specific price override removed.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$allowedFilter = in_array($statusFilter, ['Pending', 'Approved', 'Rejected', 'Suspended'], true) ? $statusFilter : null;
$customers = $bizRepo->listAllForAdmin($allowedFilter);
$priceGroups = $pricingRepo->getAllPriceGroups();

$selectedId = (int) ($_GET['id'] ?? $_POST['customer_id'] ?? 0);
$selectedCustomer = $selectedId > 0 ? $bizRepo->findByIdWithGroup($selectedId) : null;
$docs = [];
$approvals = [];
$customPrices = [];
$allProducts = [];

if ($selectedCustomer) {
    $docs = $bizRepo->getDocuments($selectedId);
    $appStmt = $pdo->prepare(
        'SELECT ba.*, a.full_name AS admin_name
         FROM business_approvals ba
         LEFT JOIN admins a ON a.id = ba.admin_id
         WHERE ba.business_customer_id = ?
         ORDER BY ba.created_at DESC'
    );
    $appStmt->execute([$selectedId]);
    $approvals = $appStmt->fetchAll(PDO::FETCH_ASSOC);
    $customPrices = $pricingRepo->getCustomerSpecificPrices($selectedId);
    $allProducts = $pdo->query('SELECT id, sku, name FROM products WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
}

admin_render_header('Business Customers & Approvals', 'business', $admin);
?>
<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($selectedCustomer): ?>
  <div class="mb-3">
    <a href="/admin/business-customers.php<?= $allowedFilter ? '?status=' . e($allowedFilter) : '' ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to All Customers</a>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
      <div class="ad-card p-3 p-lg-4 mb-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <h2 class="h6 fw-semibold mb-0"><?= e($selectedCustomer['business_name']) ?></h2>
            <div class="small text-secondary ad-tabular">Reg #: <?= e($selectedCustomer['registration_number']) ?></div>
          </div>
          <span class="badge <?= $selectedCustomer['status'] === 'Approved' ? 'text-bg-success' : ($selectedCustomer['status'] === 'Pending' ? 'text-bg-warning' : 'text-bg-danger') ?>">
            <?= e($selectedCustomer['status']) ?>
          </span>
        </div>

        <dl class="row small mb-3">
          <dt class="col-4 text-secondary">Contact Person</dt>
          <dd class="col-8"><?= e($selectedCustomer['contact_person']) ?></dd>
          <dt class="col-4 text-secondary">Email</dt>
          <dd class="col-8"><?= e($selectedCustomer['email']) ?></dd>
          <dt class="col-4 text-secondary">Phone</dt>
          <dd class="col-8"><?= e($selectedCustomer['phone']) ?></dd>
          <dt class="col-4 text-secondary">Business Type</dt>
          <dd class="col-8"><?= e($selectedCustomer['business_type']) ?></dd>
          <dt class="col-4 text-secondary">Address</dt>
          <dd class="col-8"><?= e($selectedCustomer['address_line']) ?>, <?= e($selectedCustomer['postal_code']) ?> <?= e($selectedCustomer['city']) ?>, <?= e($selectedCustomer['country']) ?></dd>
        </dl>

        <h3 class="h6 fw-semibold mb-2">Uploaded Verification Documents</h3>
        <?php if ($docs === []): ?>
          <div class="small text-secondary">No verification document uploaded.</div>
        <?php else: ?>
          <ul class="list-group list-group-flush small">
            <?php foreach ($docs as $d): ?>
              <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-medium"><?= e($d['original_name']) ?></div>
                  <div class="text-secondary ad-tabular"><?= e($d['mime_type']) ?> · <?= e(number_format((float) $d['file_size'] / 1024, 1)) ?> KB</div>
                </div>
                <a href="/admin/document-download.php?id=<?= e($d['id']) ?>" class="btn btn-sm btn-outline-primary">Download</a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="ad-card p-3 p-lg-4">
        <h3 class="h6 fw-semibold mb-3">Approval Audit History</h3>
        <?php if ($approvals === []): ?>
          <div class="small text-secondary">No approval actions recorded yet.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm small mb-0">
              <thead><tr><th>Date</th><th>Change</th><th>Admin</th><th>Notes</th></tr></thead>
              <tbody>
                <?php foreach ($approvals as $ap): ?>
                  <tr>
                    <td class="ad-tabular text-nowrap"><?= e($ap['created_at']) ?></td>
                    <td><?= e($ap['previous_status'] ?? '—') ?> &rarr; <strong><?= e($ap['new_status']) ?></strong></td>
                    <td><?= e($ap['admin_name'] ?? 'System') ?></td>
                    <td><?= e($ap['notes'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="ad-card p-3 p-lg-4 mb-4">
        <h3 class="h6 fw-semibold mb-3">Status, Country &amp; Price Group Assignment</h3>
        <form method="post" action="/admin/business-customers.php?id=<?= e($selectedCustomer['id']) ?>">
          <?= admin_csrf_field() ?>
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" name="customer_id" value="<?= e($selectedCustomer['id']) ?>">

          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label small fw-medium">Account Status</label>
              <select class="form-select form-select-sm" name="status">
                <?php foreach (['Pending', 'Approved', 'Rejected', 'Suspended'] as $st): ?>
                  <option value="<?= e($st) ?>" <?= $selectedCustomer['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Assigned Price Group</label>
              <select class="form-select form-select-sm" name="price_group_id">
                <option value="0">-- Keep Unassigned / Retail --</option>
                <?php foreach ($priceGroups as $pg): ?>
                  <option value="<?= e($pg['id']) ?>" <?= ((int) ($selectedCustomer['price_group_id'] ?? 0) === (int) $pg['id']) ? 'selected' : '' ?>>
                    <?= e($pg['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-medium">Country</label>
            <input type="text" class="form-control form-control-sm" name="country" value="<?= e($selectedCustomer['country']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-medium">Status Reason / Internal Notes</label>
            <textarea class="form-control form-control-sm" name="notes" rows="2" placeholder="Optional reason sent to customer on approval/rejection"><?= e($selectedCustomer['status_reason'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn-ad-primary btn-sm">Update Customer Status &amp; Group</button>
        </form>
      </div>

      <div class="ad-card p-3 p-lg-4">
        <h3 class="h6 fw-semibold mb-3">Customer-Specific Product Price Overrides (CHF)</h3>
        <form method="post" action="/admin/business-customers.php?id=<?= e($selectedCustomer['id']) ?>" class="row g-2 align-items-end mb-3">
          <?= admin_csrf_field() ?>
          <input type="hidden" name="action" value="save_custom_price">
          <input type="hidden" name="customer_id" value="<?= e($selectedCustomer['id']) ?>">
          <div class="col-12 col-md-5">
            <label class="form-label small mb-1">Product</label>
            <select class="form-select form-select-sm" name="product_id" required>
              <option value="">Select product...</option>
              <?php foreach ($allProducts as $prod): ?>
                <option value="<?= e($prod['id']) ?>"><?= e($prod['sku']) ?> — <?= e($prod['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-4 col-md-2">
            <label class="form-label small mb-1">Min Qty</label>
            <input type="number" class="form-control form-control-sm ad-tabular" name="min_qty" min="1" value="1" required>
          </div>
          <div class="col-4 col-md-3">
            <label class="form-label small mb-1">Price (CHF)</label>
            <input type="number" step="0.01" min="0" data-non-negative class="form-control form-control-sm ad-tabular" name="price_chf" required placeholder="0.00">
          </div>
          <div class="col-4 col-md-2">
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Set</button>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-sm small align-middle mb-0">
            <thead>
              <tr><th>SKU</th><th>Product</th><th class="text-end">Min Qty</th><th class="text-end">Price (CHF)</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
              <?php if ($customPrices === []): ?>
                <tr><td colspan="5" class="text-secondary text-center py-2">No customer-specific overrides configured.</td></tr>
              <?php else: ?>
                <?php foreach ($customPrices as $cp): ?>
                  <tr>
                    <td class="ad-tabular"><?= e($cp['sku']) ?></td>
                    <td><?= e($cp['name']) ?></td>
                    <td class="text-end ad-tabular"><?= e($cp['min_qty']) ?>+</td>
                    <td class="text-end ad-tabular fw-semibold"><?= e(number_format((float) $cp['price_chf'], 2, '.', '')) ?></td>
                    <td class="text-end">
                      <form method="post" action="/admin/business-customers.php?id=<?= e($selectedCustomer['id']) ?>" class="d-inline">
                        <?= admin_csrf_field() ?>
                        <input type="hidden" name="action" value="delete_custom_price">
                        <input type="hidden" name="customer_id" value="<?= e($selectedCustomer['id']) ?>">
                        <input type="hidden" name="override_id" value="<?= e($cp['id']) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" data-confirm="Remove custom price override?">Remove</button>
                      </form>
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
<?php endif; ?>

<div class="ad-card p-3 p-lg-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h6 fw-semibold mb-0">Registered Business Accounts</h2>
    <div class="d-flex flex-wrap gap-1">
      <a href="/admin/business-customers.php" class="btn btn-sm <?= $allowedFilter === null ? 'btn-ad-primary' : 'btn-outline-secondary' ?>">All</a>
      <?php foreach (['Pending', 'Approved', 'Rejected', 'Suspended'] as $st): ?>
        <a href="/admin/business-customers.php?status=<?= e($st) ?>" class="btn btn-sm <?= $allowedFilter === $st ? 'btn-ad-primary' : 'btn-outline-secondary' ?>"><?= e($st) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Business &amp; Reg #</th>
          <th>Contact &amp; Email</th>
          <th>Country</th>
          <th>Price Group</th>
          <th>Docs</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($customers === []): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">No business customers found.</td></tr>
        <?php else: ?>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td>
                <div class="fw-medium"><?= e($c['business_name']) ?></div>
                <div class="small text-secondary ad-tabular"><?= e($c['registration_number']) ?></div>
              </td>
              <td>
                <div><?= e($c['contact_person']) ?></div>
                <div class="small text-secondary"><?= e($c['email']) ?></div>
              </td>
              <td><?= e($c['country']) ?></td>
              <td><?= e($c['price_group_name'] ?? 'Unassigned') ?></td>
              <td class="ad-tabular"><?= e($c['doc_count']) ?></td>
              <td>
                <span class="badge <?= $c['status'] === 'Approved' ? 'text-bg-success' : ($c['status'] === 'Pending' ? 'text-bg-warning' : 'text-bg-danger') ?>">
                  <?= e($c['status']) ?>
                </span>
              </td>
              <td class="text-end">
                <a href="/admin/business-customers.php?id=<?= e($c['id']) ?>" class="btn btn-sm btn-outline-secondary">Review / Manage</a>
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
