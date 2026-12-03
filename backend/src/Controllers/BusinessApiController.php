<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\AuthGuard;
use App\Repositories\BusinessRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\ContentRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PricingRepository;
use App\Services\BusinessService;
use App\Services\CartService;
use App\Services\CheckoutService;
use Throwable;

final class BusinessApiController
{
    private BusinessService $businessService;
    private BusinessRepository $businessRepo;
    private CatalogRepository $catalog;
    private PricingRepository $pricingRepo;
    private CartService $cart;
    private CheckoutService $checkout;
    private OrderRepository $orders;
    private ContentRepository $content;

    public function __construct(
        ?BusinessService $businessService = null,
        ?BusinessRepository $businessRepo = null,
        ?CatalogRepository $catalog = null,
        ?PricingRepository $pricingRepo = null,
        ?CartService $cart = null,
        ?CheckoutService $checkout = null,
        ?OrderRepository $orders = null,
        ?ContentRepository $content = null
    ) {
        $this->businessService = $businessService ?? new BusinessService();
        $this->businessRepo = $businessRepo ?? new BusinessRepository();
        $this->catalog = $catalog ?? new CatalogRepository();
        $this->pricingRepo = $pricingRepo ?? new PricingRepository();
        $this->cart = $cart ?? new CartService();
        $this->checkout = $checkout ?? new CheckoutService();
        $this->orders = $orders ?? new OrderRepository();
        $this->content = $content ?? new ContentRepository();
    }

    public function register(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $sec = app_config('security')['rate_limits'];
        AuthGuard::requireRateLimit('business_register', $request->ip(), (int) $sec['form_max_attempts'], (int) $sec['form_window_seconds']);

        $d = $request->all();
        $v = (new Validator())
            ->required('businessName', $d['businessName'] ?? '', 'Business name')
            ->required('registrationNumber', $d['registrationNumber'] ?? '', 'Registration number')
            ->required('contactPerson', $d['contactPerson'] ?? '', 'Contact person')
            ->required('email', $d['email'] ?? '', 'Email')
            ->email('email', $d['email'] ?? '')
            ->required('phone', $d['phone'] ?? '', 'Phone')
            ->required('country', $d['country'] ?? '', 'Country')
            ->required('address', $d['address'] ?? '', 'Address')
            ->required('city', $d['city'] ?? '', 'City')
            ->required('postalCode', $d['postalCode'] ?? '', 'Postal code')
            ->required('businessType', $d['businessType'] ?? '', 'Business type')
            ->required('password', $d['password'] ?? '', 'Password')
            ->minLen('password', $d['password'] ?? '', 8, 'Password');

        if (($d['password'] ?? '') !== ($d['passwordConfirmation'] ?? '')) {
            $v->addError('passwordConfirmation', 'Passwords must match.');
        }

        $settings = $this->content->getAllSettings();
        $docFile = $request->file('document');
        if (($settings['require_business_document'] ?? '0') === '1' && (!$docFile || (int) ($docFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
            $v->addError('document', 'Trade registration document is required.');
        }

        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Please check all required registration fields.', 422, $v->errors());
        }

        try {
            $result = $this->businessService->register($d, $docFile);
            Response::jsonSuccess($result, 201);
        } catch (Throwable $ex) {
            Response::jsonError('REGISTRATION_ERROR', $ex->getMessage(), 422);
        }
    }

    public function login(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $sec = app_config('security')['rate_limits'];
        AuthGuard::requireRateLimit('business_login', $request->ip(), (int) $sec['login_max_attempts'], (int) $sec['login_window_seconds']);

        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');

        $v = (new Validator())
            ->required('email', $email, 'Email')
            ->email('email', $email)
            ->required('password', $password, 'Password');

        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Email and password are required.', 422, $v->errors());
        }

        try {
            $result = $this->businessService->login($email, $password);
            Response::jsonSuccess($result);
        } catch (Throwable $ex) {
            Response::jsonError('AUTH_FAILED', $ex->getMessage(), 401);
        }
    }

    public function logout(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        Session::start('public');
        unset($_SESSION['business_customer_id']);
        Session::regenerate();
        Response::jsonSuccess(['authenticated' => false]);
    }

    public function authSession(): void
    {
        Session::start('public');
        $customerId = (int) ($_SESSION['business_customer_id'] ?? 0);
        if ($customerId <= 0) {
            Response::jsonSuccess(['authenticated' => false], 200, ['Cache-Control' => 'no-store, private']);
        }

        $stmt = Database::connection()->prepare('SELECT id FROM business_customers WHERE id = ? LIMIT 1');
        $stmt->execute([$customerId]);
        if (!$stmt->fetchColumn()) {
            unset($_SESSION['business_customer_id']);
            Response::jsonSuccess(['authenticated' => false], 200, ['Cache-Control' => 'no-store, private']);
        }

        Response::jsonSuccess(['authenticated' => true], 200, ['Cache-Control' => 'no-store, private']);
    }

    public function forgotPassword(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $sec = app_config('security')['rate_limits'];
        AuthGuard::requireRateLimit('forgot_password', $request->ip(), (int) $sec['login_max_attempts'], (int) $sec['login_window_seconds']);

        $email = trim((string) $request->input('email', ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::jsonError('VALIDATION_ERROR', 'Valid email address is required.', 422);
        }

        $this->businessService->requestPasswordReset($email);
        Response::jsonSuccess(['message' => 'If an account matches this email, password reset instructions have been sent.']);
    }

    public function resetPassword(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $email = (string) $request->input('email', '');
        $token = (string) $request->input('token', '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('passwordConfirmation', '');

        $v = (new Validator())
            ->required('email', $email, 'Email')
            ->email('email', $email)
            ->required('token', $token, 'Reset token')
            ->required('password', $password, 'Password')
            ->minLen('password', $password, 8, 'Password');
        if ($password !== $confirm) {
            $v->addError('passwordConfirmation', 'Passwords must match.');
        }
        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Invalid password reset input.', 422, $v->errors());
        }

        try {
            $this->businessService->completePasswordReset($email, $token, $password);
            Response::jsonSuccess(['message' => 'Your password has been updated.']);
        } catch (Throwable $ex) {
            Response::jsonError('RESET_FAILED', $ex->getMessage(), 422);
        }
    }

    public function overview(): void
    {
        $customer = AuthGuard::currentBusinessCustomer(false);
        $orders = $this->orders->getBusinessCustomerOrders((int) $customer['id']);
        $assigned = $customer['status'] === 'Approved'
            ? $this->pricingRepo->getCustomerSpecificPrices((int) $customer['id'])
            : [];

        $activeCount = count(array_filter($orders, static fn (array $o) => !in_array($o['order_status'], ['Delivered', 'Cancelled'], true)));
        $cartCount = $customer['status'] === 'Approved'
            ? (int) ($this->cart->getBusinessCart($customer)['itemCount'] ?? 0)
            : 0;

        Response::jsonSuccess([
            'businessName' => $customer['business_name'],
            'accountStatus' => $customer['status'],
            'statusMessage' => $customer['status_reason'] ?: '',
            'priceGroup' => $customer['price_group_name'] ?: null,
            'metrics' => [
                'activeOrders' => $activeCount,
                'assignedSkus' => count($assigned),
                'cartItems' => $cartCount,
            ],
            'recentOrders' => array_slice(array_map([$this, 'formatOrderSummary'], $orders), 0, 5),
        ]);
    }

    public function getProfile(): void
    {
        $customer = AuthGuard::currentBusinessCustomer(false);
        Response::jsonSuccess([
            'businessName' => $customer['business_name'],
            'registrationNumber' => $customer['registration_number'],
            'contactPerson' => $customer['contact_person'],
            'email' => $customer['email'],
            'phone' => $customer['phone'],
            'country' => $customer['country'],
            'address' => $customer['address_line'],
            'city' => $customer['city'],
            'postalCode' => $customer['postal_code'],
            'businessType' => $customer['business_type'],
            'accountStatus' => $customer['status'],
        ]);
    }

    public function updateProfile(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $customer = AuthGuard::currentBusinessCustomer(false);
        $d = $request->all();

        $v = (new Validator())
            ->required('businessName', $d['businessName'] ?? '', 'Business name')
            ->required('contactPerson', $d['contactPerson'] ?? '', 'Contact person')
            ->required('phone', $d['phone'] ?? '', 'Phone')
            ->required('country', $d['country'] ?? '', 'Country')
            ->required('city', $d['city'] ?? '', 'City')
            ->required('postalCode', $d['postalCode'] ?? '', 'Postal code')
            ->required('address', $d['address'] ?? '', 'Address');

        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Please check profile fields.', 422, $v->errors());
        }

        $this->businessRepo->updateProfile((int) $customer['id'], [
            'business_name' => trim((string) $d['businessName']),
            'contact_person' => trim((string) $d['contactPerson']),
            'phone' => trim((string) $d['phone']),
            'country' => trim((string) $d['country']),
            'city' => trim((string) $d['city']),
            'postal_code' => trim((string) $d['postalCode']),
            'address_line' => trim((string) $d['address']),
        ]);

        Response::jsonSuccess(['message' => 'Business profile updated.']);
    }

    public function catalogue(Request $request): void
    {
        $customer = AuthGuard::currentBusinessCustomer(true);
        $groupCode = (string) ($customer['price_group_code'] ?: 'wholesale');

        $result = $this->catalog->findProducts([
            'search' => $request->query('search', ''),
            'category' => $request->query('category', ''),
            'in_stock' => $request->query('in_stock', '') === '1',
            'sort' => $request->query('sort', 'newest'),
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 24),
        ], $groupCode, (int) $customer['id']);

        $items = array_map(static fn (array $row) => [
            'id' => (int) $row['id'],
            'sku' => $row['sku'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'shortDescription' => $row['short_description'] ?? '',
            'category' => $row['category_name'],
            'unit' => $row['unit_label'] ?? '',
            'priceChf' => (float) $row['resolved_price_chf'],
            'currency' => 'CHF',
            'minOrderQty' => (int) $row['min_order_qty'],
            'stockStatus' => ((int) $row['stock_qty'] <= 0) ? 'out_of_stock' : (((int) $row['stock_qty'] <= (int) $row['low_stock_threshold']) ? 'low_stock' : 'in_stock'),
            'imageUrl' => $row['image_path'] ?: null,
            'imageAlt' => $row['image_alt'] ?: $row['name'],
        ], $result['items']);

        Response::jsonSuccess(['items' => $items, 'pagination' => $result['pagination']]);
    }

    public function assignedPrices(): void
    {
        $customer = AuthGuard::currentBusinessCustomer(true);
        $rows = $this->pricingRepo->getCustomerSpecificPrices((int) $customer['id']);

        $items = array_map(static fn (array $r) => [
            'productId' => (int) $r['product_id'],
            'sku' => $r['sku'],
            'name' => $r['name'],
            'unit' => $r['unit_label'] ?? '',
            'assignedPriceChf' => (float) $r['price_chf'],
            'currency' => 'CHF',
            'minOrderQty' => (int) $r['min_qty'],
            'stockStatus' => ((int) $r['stock_qty'] <= 0) ? 'out_of_stock' : (((int) $r['stock_qty'] <= (int) $r['low_stock_threshold']) ? 'low_stock' : 'in_stock'),
        ], $rows);

        Response::jsonSuccess(['items' => $items]);
    }

    public function wholesaleProducts(Request $request): void
    {
        $customer = AuthGuard::currentBusinessCustomer(true);
        $groupCode = (string) ($customer['price_group_code'] ?: 'wholesale');
        $result = $this->catalog->findProducts([
            'search' => $request->query('search', ''),
            'category' => $request->query('category', ''),
            'per_page' => 24,
        ], $groupCode, (int) $customer['id']);

        $items = array_map(static fn (array $row) => [
            'productId' => (int) $row['id'],
            'sku' => $row['sku'],
            'name' => $row['name'],
            'category' => $row['category_name'],
            'packSize' => $row['unit_label'] ?? '',
            'wholesalePriceChf' => (float) $row['resolved_price_chf'],
            'currency' => 'CHF',
            'minOrderCases' => (int) $row['min_order_qty'],
            'stockStatus' => ((int) $row['stock_qty'] <= 0) ? 'out_of_stock' : (((int) $row['stock_qty'] <= (int) $row['low_stock_threshold']) ? 'low_stock' : 'in_stock'),
            'imageUrl' => $row['image_path'] ?: null,
            'imageAlt' => $row['image_alt'] ?: $row['name'],
        ], $result['items']);

        Response::jsonSuccess(['items' => $items]);
    }

    public function getCart(): void
    {
        $customer = AuthGuard::currentBusinessCustomer(true);
        Response::jsonSuccess($this->cart->getBusinessCart($customer));
    }

    public function addCartItem(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $customer = AuthGuard::currentBusinessCustomer(true);
        $productId = (int) $request->input('productId', 0);
        $quantity = (int) $request->input('quantity', 1);
        try {
            Response::jsonSuccess($this->cart->addBusinessItem($customer, $productId, $quantity));
        } catch (Throwable $ex) {
            Response::jsonError('CART_ERROR', $ex->getMessage(), 422);
        }
    }

    public function updateCartItem(Request $request, array $params): void
    {
        AuthGuard::requireCsrf($request);
        $customer = AuthGuard::currentBusinessCustomer(true);
        $itemId = (int) ($params['itemId'] ?? 0);
        $quantity = (int) $request->input('quantity', 1);
        try {
            Response::jsonSuccess($this->cart->updateBusinessItem($customer, $itemId, $quantity));
        } catch (Throwable $ex) {
            Response::jsonError('CART_ERROR', $ex->getMessage(), 422);
        }
    }

    public function removeCartItem(Request $request, array $params): void
    {
        AuthGuard::requireCsrf($request);
        $customer = AuthGuard::currentBusinessCustomer(true);
        $itemId = (int) ($params['itemId'] ?? 0);
        Response::jsonSuccess($this->cart->removeBusinessItem($customer, $itemId));
    }

    public function checkout(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $customer = AuthGuard::currentBusinessCustomer(true);
        $d = $request->all();

        $v = (new Validator())
            ->required('deliveryAddress', $d['deliveryAddress'] ?? '', 'Delivery address')
            ->required('city', $d['city'] ?? '', 'City')
            ->required('postalCode', $d['postalCode'] ?? '', 'Postal code');
        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Please confirm delivery details.', 422, $v->errors());
        }

        try {
            $res = $this->checkout->placeBusinessOrder($customer, $d);
            Response::jsonSuccess($res, 201);
        } catch (Throwable $ex) {
            Response::jsonError('CHECKOUT_FAILED', $ex->getMessage(), 422);
        }
    }

    public function orders(Request $request): void
    {
        $customer = AuthGuard::currentBusinessCustomer(false);
        $rows = $this->orders->getBusinessCustomerOrders((int) $customer['id'], [
            'status' => $request->query('status', ''),
            'search' => $request->query('search', ''),
        ]);
        Response::jsonSuccess(['items' => array_map([$this, 'formatOrderSummary'], $rows)]);
    }

    public function orderDetail(Request $request, array $params): void
    {
        $customer = AuthGuard::currentBusinessCustomer(false);
        $order = $this->orders->getBusinessOrderDetail((int) $customer['id'], (string) ($params['orderId'] ?? ''));
        if (!$order) {
            Response::jsonError('NOT_FOUND', 'Order not found.', 404);
        }

        Response::jsonSuccess([
            'orderId' => (int) $order['id'],
            'orderRef' => $order['order_number'],
            'status' => $order['order_status'],
            'paymentStatus' => $order['payment_status'],
            'totalChf' => (float) $order['total_chf'],
            'currency' => 'CHF',
            'timeline' => [
                ['step' => 'submitted', 'label' => 'Order Submitted', 'completedAt' => $order['created_at']],
                ['step' => 'confirmed', 'label' => 'Confirmed', 'completedAt' => in_array($order['order_status'], ['Confirmed','Processing','Dispatched','Delivered'], true) ? $order['updated_at'] : null],
                ['step' => 'dispatched', 'label' => 'Dispatched / Delivered', 'completedAt' => in_array($order['order_status'], ['Dispatched','Delivered'], true) ? $order['updated_at'] : null],
            ],
            'items' => array_map(static fn (array $item) => [
                'sku' => $item['sku_snapshot'],
                'name' => $item['name_snapshot'],
                'quantity' => (int) $item['quantity'],
                'unitPriceChf' => (float) $item['unit_price_chf'],
                'lineTotalChf' => (float) $item['line_total_chf'],
            ], $order['items'] ?? []),
        ]);
    }

    public function updatePassword(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $customer = AuthGuard::currentBusinessCustomer(false);
        $current = (string) $request->input('currentPassword', '');
        $next = (string) $request->input('newPassword', '');
        $confirm = (string) $request->input('confirmPassword', '');

        if (!password_verify($current, (string) $customer['password_hash'])) {
            Response::jsonError('INVALID_PASSWORD', 'Current password is incorrect.', 422);
        }
        if (mb_strlen($next) < 8 || $next !== $confirm) {
            Response::jsonError('VALIDATION_ERROR', 'New passwords must match and be at least 8 characters.', 422);
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE business_customers SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($next, PASSWORD_DEFAULT), $customer['id']]);
        Response::jsonSuccess(['message' => 'Account password updated successfully.']);
    }

    public function updatePreferences(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        AuthGuard::currentBusinessCustomer(false);
        Response::jsonSuccess(['message' => 'Preferences updated.']);
    }

    private function formatOrderSummary(array $row): array
    {
        return [
            'orderId' => (int) $row['id'],
            'orderRef' => $row['order_number'],
            'placedAt' => $row['created_at'],
            'status' => $row['order_status'],
            'paymentStatus' => $row['payment_status'],
            'itemCount' => (int) ($row['item_count'] ?? 0),
            'totalChf' => (float) $row['total_chf'],
            'currency' => 'CHF',
        ];
    }
}
