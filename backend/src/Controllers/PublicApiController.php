<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Middleware\AuthGuard;
use App\Repositories\CatalogRepository;
use App\Repositories\ContentRepository;
use App\Repositories\OrderRepository;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MailService;
use Throwable;

final class PublicApiController
{
    private CatalogRepository $catalog;
    private ContentRepository $content;
    private CartService $cart;
    private CheckoutService $checkout;
    private OrderRepository $orders;
    private MailService $mail;

    public function __construct(
        ?CatalogRepository $catalog = null,
        ?ContentRepository $content = null,
        ?CartService $cart = null,
        ?CheckoutService $checkout = null,
        ?OrderRepository $orders = null,
        ?MailService $mail = null
    ) {
        $this->catalog = $catalog ?? new CatalogRepository();
        $this->content = $content ?? new ContentRepository();
        $this->cart = $cart ?? new CartService();
        $this->checkout = $checkout ?? new CheckoutService();
        $this->orders = $orders ?? new OrderRepository();
        $this->mail = $mail ?? new MailService();
    }

    public function csrfToken(): void
    {
        Response::jsonSuccess(['csrfToken' => Csrf::token()]);
    }

    public function home(): void
    {
        $banners = array_map([$this, 'formatBanner'], $this->content->getActiveBanners());
        $categories = array_map([$this, 'formatCategory'], $this->catalog->getActiveCategories());

        // Strictly retail price group for public visitors
        $all = $this->catalog->findProducts(['per_page' => 24, 'sort' => 'newest'], 'retail', null)['items'];
        $featured = [];
        $newArrivals = [];
        $popular = [];
        foreach ($all as $row) {
            $item = $this->formatPublicProduct($row);
            if ((int) $row['is_featured'] === 1) $featured[] = $item;
            if ((int) $row['is_new_arrival'] === 1) $newArrivals[] = $item;
            if ((int) $row['is_popular'] === 1) $popular[] = $item;
        }

        Response::jsonSuccess([
            'banners' => $banners,
            'categories' => $categories,
            'featured' => array_slice($featured, 0, 6),
            'newArrivals' => array_slice($newArrivals, 0, 6),
            'popular' => array_slice($popular, 0, 6),
        ]);
    }

    public function publicContent(): void
    {
        $settings = $this->content->getAllSettings();
        Response::jsonSuccess([
            'companyName' => $settings['company_name'] ?? 'Ellsiax Technologies (Pvt) Ltd',
            'about' => $settings['about_content'] ?? '',
            'importExport' => $settings['import_export_content'] ?? '',
            'contact' => [
                'address' => $settings['contact_address'] ?? '',
                'email' => $settings['contact_email'] ?? '',
                'phone' => $settings['contact_phone'] ?? '',
            ],
            'footerSummary' => $settings['footer_summary'] ?? '',
            'banners' => array_map([$this, 'formatBanner'], $this->content->getActiveBanners()),
        ]);
    }

    public function categories(): void
    {
        $items = array_map([$this, 'formatCategory'], $this->catalog->getActiveCategories());
        Response::jsonSuccess(['items' => $items]);
    }

    public function products(Request $request): void
    {
        $result = $this->catalog->findProducts([
            'search' => $request->query('search', ''),
            'category' => $request->query('category', ''),
            'in_stock' => $request->query('in_stock', '') === '1',
            'sort' => $request->query('sort', 'newest'),
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 12),
        ], 'retail', null);

        Response::jsonSuccess([
            'items' => array_map([$this, 'formatPublicProduct'], $result['items']),
            'pagination' => $result['pagination'],
        ]);
    }

    public function productDetail(Request $request, array $params): void
    {
        $idOrSlug = (string) ($params['idOrSlug'] ?? '');
        $product = $this->catalog->findProductByIdOrSlug($idOrSlug);
        if (!$product) {
            Response::jsonError('NOT_FOUND', 'Product not found.', 404);
        }

        // Resolve retail price strictly
        $retailRow = $this->catalog->findProducts(['search' => $product['sku'], 'per_page' => 1], 'retail', null)['items'][0] ?? null;
        $priceChf = $retailRow ? (float) $retailRow['resolved_price_chf'] : 0.00;
        $images = $this->catalog->getProductImages((int) $product['id']);
        $relatedRows = $this->catalog->getRelatedProducts((int) $product['id'], (int) $product['category_id'], 'retail', null, 4);

        Response::jsonSuccess([
            'product' => [
                'id' => (int) $product['id'],
                'sku' => $product['sku'],
                'slug' => $product['slug'],
                'name' => $product['name'],
                'shortDescription' => $product['short_description'],
                'description' => $product['description'],
                'category' => $product['category_name'],
                'categorySlug' => $product['category_slug'],
                'unit' => $product['unit_label'],
                'priceChf' => $priceChf,
                'currency' => 'CHF',
                'minOrderQty' => (int) $product['min_order_qty'],
                'stockQuantity' => (int) $product['stock_qty'],
                'stockStatus' => $this->stockStatus((int) $product['stock_qty'], (int) $product['low_stock_threshold']),
                'images' => array_map(static fn (array $img) => [
                    'url' => $img['image_path'],
                    'alt' => $img['alt_text'] ?: $product['name'],
                ], $images),
            ],
            'related' => array_map([$this, 'formatPublicProduct'], $relatedRows),
        ]);
    }

    public function getCart(): void
    {
        Response::jsonSuccess($this->cart->getGuestCart());
    }

    public function addCartItem(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $productId = (int) $request->input('productId', 0);
        $quantity = (int) $request->input('quantity', 1);
        try {
            Response::jsonSuccess($this->cart->addGuestItem($productId, $quantity));
        } catch (Throwable $ex) {
            Response::jsonError('CART_ERROR', $ex->getMessage(), 422);
        }
    }

    public function updateCartItem(Request $request, array $params): void
    {
        AuthGuard::requireCsrf($request);
        $productId = (int) ($params['itemId'] ?? 0);
        $quantity = (int) $request->input('quantity', 1);
        try {
            Response::jsonSuccess($this->cart->updateGuestItem($productId, $quantity));
        } catch (Throwable $ex) {
            Response::jsonError('CART_ERROR', $ex->getMessage(), 422);
        }
    }

    public function removeCartItem(Request $request, array $params): void
    {
        AuthGuard::requireCsrf($request);
        $productId = (int) ($params['itemId'] ?? 0);
        Response::jsonSuccess($this->cart->removeGuestItem($productId));
    }

    public function guestCheckout(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $sec = app_config('security')['rate_limits'];
        AuthGuard::requireRateLimit('guest_checkout', $request->ip(), (int) $sec['form_max_attempts'], (int) $sec['form_window_seconds']);

        $data = $request->all();
        $v = (new Validator())
            ->required('fullName', $data['fullName'] ?? '', 'Full name')
            ->required('email', $data['email'] ?? '', 'Email')
            ->email('email', $data['email'] ?? '', 'Email')
            ->required('phone', $data['phone'] ?? '', 'Phone')
            ->required('country', $data['country'] ?? '', 'Country')
            ->required('city', $data['city'] ?? '', 'City')
            ->required('postalCode', $data['postalCode'] ?? '', 'Postal code')
            ->required('address', $data['address'] ?? '', 'Address');

        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Please check required checkout fields.', 422, $v->errors());
        }

        try {
            $result = $this->checkout->placeGuestOrder($data);
            Response::jsonSuccess($result, 201);
        } catch (Throwable $ex) {
            Response::jsonError('CHECKOUT_FAILED', $ex->getMessage(), 422);
        }
    }

    public function orderConfirmation(Request $request, array $params): void
    {
        $orderRef = (string) ($params['orderRef'] ?? '');
        $order = $this->orders->findByOrderNumber($orderRef);
        if (!$order) {
            Response::jsonError('NOT_FOUND', 'Order not found.', 404);
        }

        Response::jsonSuccess([
            'orderRef' => $order['order_number'],
            'status' => $order['order_status'],
            'paymentStatus' => $order['payment_status'],
            'createdAt' => $order['created_at'],
            'subtotalChf' => (float) $order['subtotal_chf'],
            'shippingChf' => (float) $order['delivery_chf'],
            'taxChf' => (float) $order['tax_chf'],
            'totalChf' => (float) $order['total_chf'],
            'currency' => 'CHF',
            'items' => array_map(static fn (array $item) => [
                'sku' => $item['sku_snapshot'],
                'name' => $item['name_snapshot'],
                'quantity' => (int) $item['quantity'],
                'unitPriceChf' => (float) $item['unit_price_chf'],
                'lineTotalChf' => (float) $item['line_total_chf'],
            ], $order['items'] ?? []),
            'customerSummary' => [
                'name' => $order['full_name'] ?? '',
                'country' => $order['country'] ?? '',
            ],
        ]);
    }

    public function submitBusinessEnquiry(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $sec = app_config('security')['rate_limits'];
        AuthGuard::requireRateLimit('enquiry', $request->ip(), (int) $sec['form_max_attempts'], (int) $sec['form_window_seconds']);

        $d = $request->all();
        $v = (new Validator())
            ->required('businessName', $d['businessName'] ?? '', 'Business name')
            ->required('contactPerson', $d['contactPerson'] ?? '', 'Contact person')
            ->required('email', $d['email'] ?? '', 'Email')
            ->email('email', $d['email'] ?? '')
            ->required('telephone', $d['telephone'] ?? '', 'Telephone')
            ->required('country', $d['country'] ?? '', 'Country')
            ->required('requiredProducts', $d['requiredProducts'] ?? '', 'Required products')
            ->required('estimatedQuantity', $d['estimatedQuantity'] ?? '', 'Estimated quantity')
            ->required('message', $d['message'] ?? '', 'Message');

        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Please complete all required enquiry fields.', 422, $v->errors());
        }

        $id = $this->content->createEnquiry([
            'enquiry_type' => 'wholesale',
            'business_name' => trim((string) $d['businessName']),
            'contact_name' => trim((string) $d['contactPerson']),
            'email' => trim((string) $d['email']),
            'phone' => trim((string) $d['telephone']),
            'country' => trim((string) $d['country']),
            'required_products' => trim((string) $d['requiredProducts']),
            'estimated_quantity' => trim((string) $d['estimatedQuantity']),
            'message' => trim((string) $d['message']),
        ]);

        $this->mail->notifyAdmin('New Wholesale Enquiry #' . $id, 'admin_new_enquiry', [
            'enquiryType' => 'Wholesale',
            'contactName' => trim((string) $d['contactPerson']),
            'email' => trim((string) $d['email']),
            'message' => trim((string) $d['message']),
        ]);

        Response::jsonSuccess([
            'referenceId' => 'ENQ-' . $id,
            'message' => 'Your business enquiry has been received.',
        ], 201);
    }

    public function submitContact(Request $request): void
    {
        AuthGuard::requireCsrf($request);
        $sec = app_config('security')['rate_limits'];
        AuthGuard::requireRateLimit('contact', $request->ip(), (int) $sec['form_max_attempts'], (int) $sec['form_window_seconds']);

        $d = $request->all();
        $v = (new Validator())
            ->required('name', $d['name'] ?? '', 'Name')
            ->required('email', $d['email'] ?? '', 'Email')
            ->email('email', $d['email'] ?? '')
            ->required('subject', $d['subject'] ?? '', 'Subject')
            ->required('message', $d['message'] ?? '', 'Message');

        if ($v->fails()) {
            Response::jsonError('VALIDATION_ERROR', 'Please fill out all required contact fields.', 422, $v->errors());
        }

        $id = $this->content->createEnquiry([
            'enquiry_type' => 'contact',
            'contact_name' => trim((string) $d['name']),
            'email' => trim((string) $d['email']),
            'phone' => trim((string) ($d['phone'] ?? '')),
            'subject' => trim((string) $d['subject']),
            'message' => trim((string) $d['message']),
        ]);

        $this->mail->notifyAdmin('New Contact Form Message #' . $id, 'admin_new_enquiry', [
            'enquiryType' => 'Contact',
            'contactName' => trim((string) $d['name']),
            'email' => trim((string) $d['email']),
            'message' => trim((string) $d['message']),
        ]);

        Response::jsonSuccess([
            'referenceId' => 'CNT-' . $id,
            'message' => 'Thank you for contacting Ellsiax Technologies (Pvt) Ltd.',
        ], 201);
    }

    private function formatBanner(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'placement' => $row['placement'],
            'title' => $row['title'],
            'subtitle' => $row['subtitle'] ?? '',
            'ctaLabel' => $row['cta_label'] ?? '',
            'ctaHref' => $row['cta_href'] ?? '',
            'imageUrl' => $row['image_path'] ?: null,
        ];
    }

    private function formatCategory(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'description' => $row['description'] ?? '',
            'imageUrl' => $row['image_path'] ?: null,
            'imageAlt' => $row['name'],
            'productCount' => (int) ($row['product_count'] ?? 0),
        ];
    }

    private function formatPublicProduct(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'sku' => $row['sku'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'shortDescription' => $row['short_description'] ?? '',
            'category' => $row['category_name'],
            'categorySlug' => $row['category_slug'],
            'unit' => $row['unit_label'] ?? '',
            'priceChf' => (float) ($row['resolved_price_chf'] ?? 0),
            'currency' => 'CHF',
            'minOrderQty' => (int) ($row['min_order_qty'] ?? 1),
            'stockQuantity' => (int) $row['stock_qty'],
            'stockStatus' => $this->stockStatus((int) $row['stock_qty'], (int) ($row['low_stock_threshold'] ?? 10)),
            'imageUrl' => $row['image_path'] ?: null,
            'imageAlt' => $row['image_alt'] ?: $row['name'],
        ];
    }

    private function stockStatus(int $qty, int $threshold): string
    {
        if ($qty <= 0) return 'out_of_stock';
        if ($qty <= $threshold) return 'low_stock';
        return 'in_stock';
    }
}
