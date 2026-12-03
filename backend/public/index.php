<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
if ($requestPath === '/admin' || $requestPath === '/admin/') {
    header('Location: /admin/login.php');
    exit;
}

if (strpos($requestPath, '/admin/') === 0) {
    $adminRoot = realpath(dirname(__DIR__) . '/admin');
    $relativePath = rawurldecode(substr($requestPath, strlen('/admin/')));
    $candidate = realpath($adminRoot . DIRECTORY_SEPARATOR . $relativePath);
    $isInsideAdmin = $adminRoot !== false && $candidate !== false
        && strpos($candidate, $adminRoot . DIRECTORY_SEPARATOR) === 0;

    if (!$isInsideAdmin || !is_file($candidate)) {
        http_response_code(404);
        exit('Not Found');
    }

    $extension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
    if ($extension === 'php') {
        if (dirname($candidate) !== $adminRoot) {
            http_response_code(404);
            exit('Not Found');
        }
        require $candidate;
        exit;
    }

    $mimeTypes = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
    ];
    header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
    header('Content-Length: ' . (string) filesize($candidate));
    header('X-Content-Type-Options: nosniff');
    readfile($candidate);
    exit;
}

use App\Controllers\BusinessApiController;
use App\Controllers\PaymentWebhookController;
use App\Controllers\PublicApiController;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

Session::start('public');

$securityCfg = app_config('security');
$allowedOrigins = $securityCfg['cors_allowed_origins'] ?? [];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-Requested-With');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(static function (Throwable $ex): void {
    Logger::error('app', $ex->getMessage(), ['file' => $ex->getFile(), 'line' => $ex->getLine()]);
    Response::jsonError('SERVER_ERROR', 'An unexpected server error occurred.', 500);
});

$router = new Router();
$publicApi = new PublicApiController();
$businessApi = new BusinessApiController();
$webhookApi = new PaymentWebhookController();

// Public Endpoints
$router->add('GET', '/api/v1/csrf-token', [$publicApi, 'csrfToken']);
$router->add('GET', '/api/v1/home', [$publicApi, 'home']);
$router->add('GET', '/api/v1/content', [$publicApi, 'publicContent']);
$router->add('GET', '/api/v1/categories', [$publicApi, 'categories']);
$router->add('GET', '/api/v1/products', [$publicApi, 'products']);
$router->add('GET', '/api/v1/products/{idOrSlug}', [$publicApi, 'productDetail']);
$router->add('GET', '/api/v1/cart', [$publicApi, 'getCart']);
$router->add('POST', '/api/v1/cart/items', [$publicApi, 'addCartItem']);
$router->add('PATCH', '/api/v1/cart/items/{itemId}', [$publicApi, 'updateCartItem']);
$router->add('DELETE', '/api/v1/cart/items/{itemId}', [$publicApi, 'removeCartItem']);
$router->add('POST', '/api/v1/checkout/guest', [$publicApi, 'guestCheckout']);
$router->add('GET', '/api/v1/orders/confirmation/{orderRef}', [$publicApi, 'orderConfirmation']);
$router->add('POST', '/api/v1/enquiries/business', [$publicApi, 'submitBusinessEnquiry']);
$router->add('POST', '/api/v1/contact', [$publicApi, 'submitContact']);

// Business Auth & Dashboard Endpoints
$router->add('POST', '/api/v1/business/auth/register', [$businessApi, 'register']);
$router->add('POST', '/api/v1/business/auth/login', [$businessApi, 'login']);
$router->add('POST', '/api/v1/business/auth/logout', [$businessApi, 'logout']);
$router->add('POST', '/api/v1/business/auth/forgot-password', [$businessApi, 'forgotPassword']);
$router->add('POST', '/api/v1/business/auth/reset-password', [$businessApi, 'resetPassword']);
$router->add('GET', '/api/v1/business/auth/session', [$businessApi, 'authSession']);

$router->add('GET', '/api/v1/business/overview', [$businessApi, 'overview']);
$router->add('GET', '/api/v1/business/profile', [$businessApi, 'getProfile']);
$router->add('PUT', '/api/v1/business/profile', [$businessApi, 'updateProfile']);
$router->add('GET', '/api/v1/business/catalogue', [$businessApi, 'catalogue']);
$router->add('GET', '/api/v1/business/assigned-prices', [$businessApi, 'assignedPrices']);
$router->add('GET', '/api/v1/business/wholesale-products', [$businessApi, 'wholesaleProducts']);
$router->add('GET', '/api/v1/business/cart', [$businessApi, 'getCart']);
$router->add('POST', '/api/v1/business/cart/items', [$businessApi, 'addCartItem']);
$router->add('PATCH', '/api/v1/business/cart/items/{itemId}', [$businessApi, 'updateCartItem']);
$router->add('DELETE', '/api/v1/business/cart/items/{itemId}', [$businessApi, 'removeCartItem']);
$router->add('POST', '/api/v1/business/checkout', [$businessApi, 'checkout']);
$router->add('GET', '/api/v1/business/orders', [$businessApi, 'orders']);
$router->add('GET', '/api/v1/business/orders/{orderId}', [$businessApi, 'orderDetail']);
$router->add('PUT', '/api/v1/business/settings/password', [$businessApi, 'updatePassword']);
$router->add('PUT', '/api/v1/business/settings/preferences', [$businessApi, 'updatePreferences']);

// Server-side Payment Webhook
$router->add('POST', '/api/v1/payments/webhook/{gateway}', [$webhookApi, 'handle']);

$router->dispatch(new Request());
