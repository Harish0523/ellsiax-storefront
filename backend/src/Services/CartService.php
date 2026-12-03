<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Repositories\CartRepository;
use App\Repositories\ContentRepository;
use PDO;
use RuntimeException;

final class CartService
{
    private const SESSION_CART_KEY = 'guest_cart';

    private PricingEngine $pricing;
    private CartRepository $cartRepo;
    private ContentRepository $contentRepo;

    public function __construct(
        ?PricingEngine $pricing = null,
        ?CartRepository $cartRepo = null,
        ?ContentRepository $contentRepo = null
    ) {
        $this->pricing = $pricing ?? new PricingEngine();
        $this->cartRepo = $cartRepo ?? new CartRepository();
        $this->contentRepo = $contentRepo ?? new ContentRepository();
    }

    public function getGuestCart(): array
    {
        Session::start('public');
        $raw = $_SESSION[self::SESSION_CART_KEY] ?? [];
        if (!is_array($raw) || $raw === []) {
            return $this->emptyCartPayload();
        }

        $pdo = Database::connection();
        $items = [];
        foreach ($raw as $productId => $qty) {
            $pid = (int) $productId;
            $q = max(1, (int) $qty);
            $stmt = $pdo->prepare(
                'SELECT p.id, p.sku, p.slug, p.name, p.stock_qty, p.low_stock_threshold, p.min_order_qty, p.is_active,
                        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_path,
                        (SELECT pi.alt_text FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_alt
                 FROM products p WHERE p.id = ? AND p.is_active = 1 LIMIT 1'
            );
            $stmt->execute([$pid]);
            $prod = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$prod) {
                unset($_SESSION[self::SESSION_CART_KEY][$productId]);
                continue;
            }
            $unitPrice = $this->pricing->resolveUnitPrice($pid, $q, 'retail', null);
            $items[] = [
                'itemId' => (string) $pid,
                'productId' => $pid,
                'sku' => $prod['sku'],
                'slug' => $prod['slug'],
                'name' => $prod['name'],
                'imageUrl' => $prod['image_path'] ?: null,
                'imageAlt' => $prod['image_alt'] ?: $prod['name'],
                'unitPriceChf' => $unitPrice,
                'quantity' => $q,
                'lineTotalChf' => round($unitPrice * $q, 2),
                'stockStatus' => $this->stockStatusLabel((int) $prod['stock_qty'], (int) $prod['low_stock_threshold']),
            ];
        }

        return $this->finalizeTotals($items);
    }

    public function addGuestItem(int $productId, int $quantity): array
    {
        Session::start('public');
        $prod = $this->assertProductAvailable($productId, $quantity);
        $current = (int) ($_SESSION[self::SESSION_CART_KEY][$productId] ?? 0);
        $nextQty = $current + $quantity;
        if ($nextQty > (int) $prod['stock_qty']) {
            throw new RuntimeException('Requested quantity exceeds available stock.');
        }
        $_SESSION[self::SESSION_CART_KEY][$productId] = $nextQty;
        return $this->getGuestCart();
    }

    public function updateGuestItem(int $productId, int $quantity): array
    {
        Session::start('public');
        $prod = $this->assertProductAvailable($productId, $quantity);
        if ($quantity > (int) $prod['stock_qty']) {
            throw new RuntimeException('Requested quantity exceeds available stock.');
        }
        $_SESSION[self::SESSION_CART_KEY][$productId] = $quantity;
        return $this->getGuestCart();
    }

    public function removeGuestItem(int $productId): array
    {
        Session::start('public');
        unset($_SESSION[self::SESSION_CART_KEY][$productId]);
        return $this->getGuestCart();
    }

    public function clearGuestCart(): void
    {
        Session::start('public');
        unset($_SESSION[self::SESSION_CART_KEY]);
    }

    public function getBusinessCart(array $customer): array
    {
        $customerId = (int) $customer['id'];
        $groupCode = (string) ($customer['price_group_code'] ?? 'wholesale');
        $rows = $this->cartRepo->getBusinessCartItems($customerId);

        $items = [];
        foreach ($rows as $row) {
            if ((int) $row['is_active'] !== 1) {
                continue;
            }
            $pid = (int) $row['product_id'];
            $qty = max(1, (int) $row['quantity']);
            $unitPrice = $this->pricing->resolveUnitPrice($pid, $qty, $groupCode, $customerId);
            $items[] = [
                'itemId' => (string) $row['item_id'],
                'productId' => $pid,
                'sku' => $row['sku'],
                'slug' => $row['slug'],
                'name' => $row['name'],
                'imageUrl' => $row['image_path'] ?: null,
                'imageAlt' => $row['image_alt'] ?: $row['name'],
                'unitPriceChf' => $unitPrice,
                'quantity' => $qty,
                'lineTotalChf' => round($unitPrice * $qty, 2),
                'stockStatus' => $this->stockStatusLabel((int) $row['stock_qty'], (int) $row['low_stock_threshold']),
            ];
        }

        return $this->finalizeTotals($items);
    }

    public function addBusinessItem(array $customer, int $productId, int $quantity): array
    {
        $prod = $this->assertProductAvailable($productId, $quantity);
        $existingRows = $this->cartRepo->getBusinessCartItems((int) $customer['id']);
        $currentQty = 0;
        foreach ($existingRows as $r) {
            if ((int) $r['product_id'] === $productId) {
                $currentQty = (int) $r['quantity'];
                break;
            }
        }
        $nextQty = $currentQty + $quantity;
        if ($nextQty > (int) $prod['stock_qty']) {
            throw new RuntimeException('Requested quantity exceeds available stock.');
        }
        $this->cartRepo->upsertBusinessCartItem((int) $customer['id'], $productId, $nextQty);
        return $this->getBusinessCart($customer);
    }

    public function updateBusinessItem(array $customer, int $itemId, int $quantity): array
    {
        $rows = $this->cartRepo->getBusinessCartItems((int) $customer['id']);
        $target = null;
        foreach ($rows as $r) {
            if ((int) $r['item_id'] === $itemId) {
                $target = $r;
                break;
            }
        }
        if (!$target) {
            throw new RuntimeException('Cart item not found.');
        }
        $prod = $this->assertProductAvailable((int) $target['product_id'], $quantity);
        if ($quantity > (int) $prod['stock_qty']) {
            throw new RuntimeException('Requested quantity exceeds available stock.');
        }
        $this->cartRepo->updateBusinessCartItemQty((int) $customer['id'], $itemId, $quantity);
        return $this->getBusinessCart($customer);
    }

    public function removeBusinessItem(array $customer, int $itemId): array
    {
        $this->cartRepo->removeBusinessCartItem((int) $customer['id'], $itemId);
        return $this->getBusinessCart($customer);
    }

    private function assertProductAvailable(int $productId, int $quantity): array
    {
        if ($quantity < 1) {
            throw new RuntimeException('Quantity must be at least 1.');
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, name, stock_qty, min_order_qty, is_active FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod || (int) $prod['is_active'] !== 1) {
            throw new RuntimeException('Selected product is unavailable.');
        }
        if ((int) $prod['stock_qty'] <= 0) {
            throw new RuntimeException('Selected product is out of stock.');
        }
        if ($quantity < (int) $prod['min_order_qty']) {
            throw new RuntimeException('Minimum order quantity is ' . (int) $prod['min_order_qty'] . '.');
        }
        return $prod;
    }

    private function finalizeTotals(array $items): array
    {
        if ($items === []) {
            return $this->emptyCartPayload();
        }
        $settings = $this->contentRepo->getAllSettings();
        $flatDelivery = (float) ($settings['delivery_flat_chf'] ?? 0);
        $freeThreshold = (float) ($settings['free_delivery_threshold_chf'] ?? 0);

        $subtotal = 0.0;
        $itemCount = 0;
        foreach ($items as $item) {
            $subtotal += (float) $item['lineTotalChf'];
            $itemCount += (int) $item['quantity'];
        }
        $subtotal = round($subtotal, 2);

        $shipping = 0.0;
        if ($flatDelivery > 0) {
            $shipping = ($freeThreshold > 0 && $subtotal >= $freeThreshold) ? 0.0 : round($flatDelivery, 2);
        }

        $total = round($subtotal + $shipping, 2);

        return [
            'items' => $items,
            'itemCount' => $itemCount,
            'subtotalChf' => $subtotal,
            'shippingChf' => $shipping,
            'totalChf' => $total,
            'currency' => 'CHF',
        ];
    }

    private function emptyCartPayload(): array
    {
        return [
            'items' => [],
            'itemCount' => 0,
            'subtotalChf' => 0.0,
            'shippingChf' => 0.0,
            'totalChf' => 0.0,
            'currency' => 'CHF',
        ];
    }

    private function stockStatusLabel(int $qty, int $threshold): string
    {
        if ($qty <= 0) return 'out_of_stock';
        if ($qty <= $threshold) return 'low_stock';
        return 'in_stock';
    }
}
