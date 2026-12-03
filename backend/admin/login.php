<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

use App\Core\Database;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Session;

$pdo = Database::connection();
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_verify_post_csrf();
    $action = (string) ($_POST['action'] ?? 'login');

    // First-run Super Admin claim when admins table is empty
    if ($action === 'bootstrap_admin' && $adminCount === 0) {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if ($fullName === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($password) < 8) {
            $error = 'Provide a valid name, email, and password (minimum 8 characters).';
        } else {
            $roleId = (int) $pdo->query("SELECT id FROM admin_roles WHERE slug = 'super_admin' LIMIT 1")->fetchColumn();
            if ($roleId <= 0) {
                $pdo->exec("INSERT INTO admin_roles (slug, name, permissions_json) VALUES ('super_admin', 'Super Admin', '[\"*\"]')");
                $roleId = (int) $pdo->lastInsertId();
            }
            $stmt = $pdo->prepare('INSERT INTO admins (role_id, full_name, email, password_hash, is_active) VALUES (?, ?, ?, ?, 1)');
            $stmt->execute([$roleId, $fullName, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $adminCount = 1;
            $success = 'Super Admin account created. Please sign in below.';
        }
    } elseif ($action === 'login') {
        $ipKey = 'admin_login:' . sha1((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        if (!RateLimiter::hit($ipKey, 5, 900)) {
            $error = 'Too many login attempts. Please wait 15 minutes.';
        } else {
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $stmt = $pdo->prepare('SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && !empty($admin['locked_until']) && strtotime((string) $admin['locked_until']) > time()) {
                $error = 'Account temporarily locked due to failed logins.';
            } elseif (!$admin || !password_verify($password, (string) $admin['password_hash'])) {
                if ($admin) {
                    $attempts = (int) $admin['failed_attempts'] + 1;
                    $lockSql = $attempts >= 5 ? 'DATE_ADD(NOW(), INTERVAL 15 MINUTE)' : 'NULL';
                    $pdo->prepare("UPDATE admins SET failed_attempts = ?, locked_until = {$lockSql} WHERE id = ?")
                        ->execute([$attempts, $admin['id']]);
                }
                Logger::security('Admin login failed', ['email' => $email]);
                $error = 'Invalid credentials.';
            } else {
                $pdo->prepare('UPDATE admins SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?')
                    ->execute([$admin['id']]);
                RateLimiter::clear($ipKey);
                Session::regenerate();
                $_SESSION['admin_id'] = (int) $admin['id'];
                header('Location: /admin/index.php');
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Ellsiax Technologies (Pvt) Ltd</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="stylesheet" href="/admin/assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/admin/assets/vendor/bootstrap-icons.css">
    <link rel="stylesheet" href="/admin/assets/admin.css">
  </head>
  <body class="ad-auth-page">
  <main class="ad-auth-shell">
    <aside class="ad-auth-aside">
      <div>
        <a href="/index.html" class="ad-brand" aria-label="Ellsiax storefront">
          <img src="/assets/img/ellsiax-logo-light.svg" alt="Ellsiax Technologies" class="ad-logo" width="220" height="39">
        </a>
        <p class="ad-kicker mt-5 mb-0" style="color: var(--ad-gold-light);">Swiss trade · CHF</p>
        <h2>Your operations, beautifully organized.</h2>
        <p>Manage products, pricing, stock, orders, and business partners from one secure workspace.</p>
        <div class="ad-auth-points">
          <span><i class="bi bi-shield-check" aria-hidden="true"></i> Role-based secure access</span>
          <span><i class="bi bi-currency-exchange" aria-hidden="true"></i> Transparent CHF pricing controls</span>
          <span><i class="bi bi-box-seam" aria-hidden="true"></i> Stock and fulfillment oversight</span>
        </div>
      </div>
      <div class="ad-auth-aside-foot">Ellsiax Technologies (Pvt) Ltd · Zurich, Switzerland</div>
    </aside>

    <section class="ad-auth-main">
      <div class="ad-auth-card">
        <p class="ad-kicker">Secure admin access</p>
        <h1 class="h3 fw-bold"><?= $adminCount === 0 ? 'Create your admin account.' : 'Welcome back.' ?></h1>
        <p><?= $adminCount === 0 ? 'Set up the first Super Admin account to start managing your storefront.' : 'Sign in to continue to the operations and pricing console.' ?></p>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger small"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
          <div class="alert alert-success small"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($adminCount === 0): ?>
          <div class="alert alert-info small">First-time setup: create the initial Super Admin account.</div>
          <form method="post">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="bootstrap_admin">
            <div class="mb-3">
              <label class="form-label" for="adminFullName">Full Name</label>
              <input type="text" id="adminFullName" name="full_name" class="form-control" required autocomplete="name">
            </div>
            <div class="mb-3">
              <label class="form-label" for="adminEmail">Admin Email</label>
              <input type="email" id="adminEmail" name="email" class="form-control" required autocomplete="email">
            </div>
            <div class="mb-3">
              <label class="form-label" for="adminNewPassword">Password (min 8 chars)</label>
              <input type="password" id="adminNewPassword" name="password" class="form-control" required minlength="8" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-ad-primary w-100">Create Super Admin</button>
          </form>
        <?php else: ?>
          <form method="post">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <div class="mb-3">
              <label class="form-label" for="adminEmail">Email</label>
              <input type="email" id="adminEmail" name="email" class="form-control" required autocomplete="email">
            </div>
            <div class="mb-3">
              <label class="form-label" for="adminCurrentPassword">Password</label>
              <input type="password" id="adminCurrentPassword" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-ad-primary w-100">Sign In</button>
          </form>
        <?php endif; ?>

        <div class="ad-auth-security">
          <i class="bi bi-lock" aria-hidden="true"></i>
          Protected by encrypted session cookies and CSRF validation.
        </div>
      </div>
    </section>
  </main>
</body>
</html>
