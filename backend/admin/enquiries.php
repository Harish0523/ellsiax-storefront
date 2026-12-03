<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Middleware\AuthGuard;

$admin = AuthGuard::requireAdmin('enquiries.manage');
admin_verify_post_csrf();

$pdo = Database::connection();
$flash = null;
$error = null;
$statuses = ['New', 'In Progress', 'Resolved', 'Archived'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'update_status') {
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, $statuses, true)) {
                throw new RuntimeException('Invalid enquiry status.');
            }
            $upd = $pdo->prepare('UPDATE enquiries SET status = ? WHERE id = ?');
            $upd->execute([$status, $id]);
            $flash = 'Enquiry status updated.';
        } elseif ($action === 'delete') {
            $del = $pdo->prepare('DELETE FROM enquiries WHERE id = ?');
            $del->execute([$id]);
            $flash = 'Enquiry deleted.';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$typeFilter = trim((string) ($_GET['type'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$where = ['1=1'];
$params = [];
if (in_array($typeFilter, ['contact', 'wholesale'], true)) {
    $where[] = 'enquiry_type = ?';
    $params[] = $typeFilter;
}
if (in_array($statusFilter, $statuses, true)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare('SELECT * FROM enquiries WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 200');
$stmt->execute($params);
$enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Contact & Wholesale Enquiries', 'enquiries', $admin);
?>
<?php if ($flash !== null): ?>
  <div class="alert alert-success py-2 small"><?= e($flash) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
<?php endif; ?>

<div class="ad-card p-3 p-lg-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h6 fw-semibold mb-0">Submitted Enquiries (<?= e(count($enquiries)) ?>)</h2>
    <form method="get" action="/admin/enquiries.php" class="d-flex flex-wrap gap-2">
      <select class="form-select form-select-sm" name="type">
        <option value="">All Types</option>
        <option value="contact" <?= $typeFilter === 'contact' ? 'selected' : '' ?>>Contact</option>
        <option value="wholesale" <?= $typeFilter === 'wholesale' ? 'selected' : '' ?>>Wholesale</option>
      </select>
      <select class="form-select form-select-sm" name="status">
        <option value="">All Statuses</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
  </div>

  <?php if ($enquiries === []): ?>
    <div class="text-center text-secondary py-4 small">No enquiries found.</div>
  <?php else: ?>
    <div class="d-flex flex-column gap-3">
      <?php foreach ($enquiries as $enq): ?>
        <div class="ad-enquiry-card">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
              <span class="badge <?= $enq['enquiry_type'] === 'wholesale' ? 'text-bg-primary' : 'text-bg-secondary' ?> me-1">
                <?= e(ucfirst((string) $enq['enquiry_type'])) ?>
              </span>
              <strong><?= e($enq['business_name'] ?: $enq['contact_name']) ?></strong>
              <?php if ($enq['business_name']): ?>
                <span class="small text-secondary">· Contact: <?= e($enq['contact_name']) ?></span>
              <?php endif; ?>
              <div class="small text-secondary mt-1">
                <?= e($enq['email']) ?>
                <?= $enq['phone'] ? ' · ' . e($enq['phone']) : '' ?>
                <?= $enq['country'] ? ' · ' . e($enq['country']) : '' ?>
                · <span class="ad-tabular"><?= e($enq['created_at']) ?></span>
              </div>
            </div>
            <div class="d-flex gap-2 align-items-center">
              <form method="post" action="/admin/enquiries.php" class="d-flex gap-1">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" value="<?= e($enq['id']) ?>">
                <select class="form-select form-select-sm ad-filter-select" name="status">
                  <?php foreach ($statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $enq['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
              </form>
              <form method="post" action="/admin/enquiries.php">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= e($enq['id']) ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete this enquiry?">Delete</button>
              </form>
            </div>
          </div>

          <?php if ($enq['subject']): ?>
            <div class="small fw-semibold mb-1">Subject: <?= e($enq['subject']) ?></div>
          <?php endif; ?>
          <?php if ($enq['required_products'] || $enq['estimated_quantity']): ?>
            <div class="small mb-1">
              <strong>Products:</strong> <?= e($enq['required_products'] ?: '—') ?>
              · <strong>Est. Qty:</strong> <?= e($enq['estimated_quantity'] ?: '—') ?>
            </div>
          <?php endif; ?>
          <div class="ad-enquiry-message"><?= e($enq['message']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php
admin_render_footer();
