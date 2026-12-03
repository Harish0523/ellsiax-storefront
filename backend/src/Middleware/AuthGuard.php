<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use PDO;

final class AuthGuard
{
    public static function requireCsrf(Request $request): void
    {
        if (!Csrf::verify($request->csrfToken())) {
            Logger::security('CSRF validation failed', ['path' => $request->path(), 'ip' => $request->ip()]);
            Response::jsonError('CSRF_INVALID', 'Invalid or missing CSRF token.', 403);
        }
    }

    public static function requireRateLimit(string $scope, string $ip, int $maxAttempts, int $windowSeconds): void
    {
        $key = $scope . ':' . sha1($ip);
        if (!RateLimiter::hit($key, $maxAttempts, $windowSeconds)) {
            Logger::security('Rate limit exceeded', ['scope' => $scope, 'ip' => $ip]);
            Response::jsonError('RATE_LIMITED', 'Too many requests. Please try again later.', 429);
        }
    }

    public static function currentBusinessCustomer(bool $requireApproved = true): array
    {
        Session::start('public');
        $customerId = (int) ($_SESSION['business_customer_id'] ?? 0);
        if ($customerId <= 0) {
            Response::jsonError('UNAUTHORIZED', 'Business authentication required.', 401);
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT bc.*, cpg.price_group_id, pg.code AS price_group_code, pg.name AS price_group_name
             FROM business_customers bc
             LEFT JOIN customer_price_groups cpg ON cpg.business_customer_id = bc.id
             LEFT JOIN price_groups pg ON pg.id = cpg.price_group_id
             WHERE bc.id = ? LIMIT 1'
        );
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$customer) {
            unset($_SESSION['business_customer_id']);
            Response::jsonError('UNAUTHORIZED', 'Account not found.', 401);
        }

        if ($requireApproved && $customer['status'] !== 'Approved') {
            Response::jsonError(
                'ACCOUNT_NOT_APPROVED',
                'Your business account status (' . $customer['status'] . ') does not permit this action.',
                403
            );
        }

        return $customer;
    }

    public static function requireAdmin(?string $permission = null): array
    {
        Session::start('admin');
        $adminId = (int) ($_SESSION['admin_id'] ?? 0);
        if ($adminId <= 0) {
            header('Location: /admin/login.php');
            exit;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT a.*, ar.slug AS role_slug, ar.name AS role_name, ar.permissions_json
             FROM admins a
             INNER JOIN admin_roles ar ON ar.id = a.role_id
             WHERE a.id = ? AND a.is_active = 1 LIMIT 1'
        );
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            Session::destroy();
            header('Location: /admin/login.php');
            exit;
        }

        if ($permission !== null) {
            $perms = json_decode((string) $admin['permissions_json'], true) ?: [];
            if (!in_array('*', $perms, true) && !in_array($permission, $perms, true)) {
                http_response_code(403);
                echo '<h1>403 Forbidden</h1><p>You do not have permission to access this resource.</p>';
                exit;
            }
        }

        return $admin;
    }
}
