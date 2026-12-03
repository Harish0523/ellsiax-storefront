<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Payments\PaymentGatewayInterface;
use App\Payments\PendingProviderGateway;
use App\Repositories\CartRepository;
use App\Repositories\ContentRepository;
use App\Repositories\OrderRepository;
use RuntimeException;
use Throwable;

final class CheckoutService
{
    private CartService $cartService;
    private PricingEngine $pricing;
    private StockEngine $stockEngine;
    private OrderRepository $orderRepo;
    private CartRepository $cartRepo;
    private ContentRepository $contentRepo;
    private MailService $mail;

    public function __construct(
        ?CartService $cartService = null,
        ?PricingEngine $pricing = null,
        ?StockEngine $stockEngine = null,
        ?OrderRepository $orderRepo = null,
        ?CartRepository $cartRepo = null,
        ?ContentRepository $contentRepo = null,
        ?MailService $mail = null
    ) {
        $this->cartService = $cartService ?? new CartService();
        $this->pricing = $pricing ?? new PricingEngine();
        $this->stockEngine = $stockEngine ?? new StockEngine();
        $this->orderRepo = $orderRepo ?? new OrderRepository();
        $this->cartRepo = $cartRepo ?? new CartRepository();
        $this->contentRepo = $contentRepo ?? new ContentRepository();
        $this->mail = $mail ?? new MailService();
    }

    public function placeGuestOrder(array $input): array
    {
        $cart = $this->cartService->getGuestCart();
        if (empty($cart['items'])) {
            throw new RuntimeException('Cannot checkout with an empty cart.');
        }

        $idempotencyKey = trim((string) ($input['idempotencyKey'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = 'guest-' . hash('sha256', session_id() . '|' . json_encode($cart['items']) . '|' . ($input['email'] ?? ''));
        }

        $existing = $this->orderRepo->findByIdempotencyKey($idempotencyKey);
        if ($existing) {
            return [
                'orderRef' => $existing['order_number'],
                'status' => $existing['order_status'],
                'paymentStatus' => $existing['payment_status'],
                'totalChf' => (float) $existing['total_chf'],
                'duplicatePrevented' => true,
            ];
        }

        return $this->executeOrderTransaction(
            orderType: 'public',
            businessCustomer: null,
            cartItems: $cart['items'],
            address: [
                'full_name' => $input['fullName'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'country' => $input['country'],
                'city' => $input['city'],
                'postal_code' => $input['postalCode'],
                'address_line' => $input['address'],
            ],
            poNumber: null,
            orderNotes: (string) ($input['orderNotes'] ?? ''),
            paymentMethod: (string) ($input['paymentMethod'] ?? 'pending_provider'),
            idempotencyKey: $idempotencyKey,
            clearCartFn: fn () => $this->cartService->clearGuestCart()
        );
    }

    public function placeBusinessOrder(array $customer, array $input): array
    {
        $cart = $this->cartService->getBusinessCart($customer);
        if (empty($cart['items'])) {
            throw new RuntimeException('Cannot submit an empty business cart.');
        }

        $idempotencyKey = trim((string) ($input['idempotencyKey'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = 'b2b-' . hash('sha256', $customer['id'] . '|' . json_encode($cart['items']) . '|' . ($input['poNumber'] ?? ''));
        }

        $existing = $this->orderRepo->findByIdempotencyKey($idempotencyKey);
        if ($existing) {
            return [
                'orderRef' => $existing['order_number'],
                'status' => $existing['order_status'],
                'paymentStatus' => $existing['payment_status'],
                'totalChf' => (float) $existing['total_chf'],
                'duplicatePrevented' => true,
            ];
        }

        return $this->executeOrderTransaction(
            orderType: 'business',
            businessCustomer: $customer,
            cartItems: $cart['items'],
            address: [
                'full_name' => $customer['contact_person'] . ' (' . $customer['business_name'] . ')',
                'email' => $customer['email'],
                'phone' => $customer['phone'],
                'country' => $customer['country'],
                'city' => $input['city'] ?: $customer['city'],
                'postal_code' => $input['postalCode'] ?: $customer['postal_code'],
                'address_line' => $input['deliveryAddress'] ?: $customer['address_line'],
            ],
            poNumber: !empty($input['poNumber']) ? (string) $input['poNumber'] : null,
            orderNotes: (string) ($input['orderNotes'] ?? ''),
            paymentMethod: (string) ($input['paymentMethod'] ?? 'invoice_tbd'),
            idempotencyKey: $idempotencyKey,
            clearCartFn: fn () => $this->cartRepo->clearBusinessCart((int) $customer['id'])
        );
    }

    private function executeOrderTransaction(
        string $orderType,
        ?array $businessCustomer,
        array $cartItems,
        array $address,
        ?string $poNumber,
        string $orderNotes,
        string $paymentMethod,
        string $idempotencyKey,
        callable $clearCartFn
    ): array {
        $pdo = Database::connection();
        $settings = $this->contentRepo->getAllSettings();
        $priceGroupCode = $businessCustomer ? (string) ($businessCustomer['price_group_code'] ?? 'wholesale') : 'retail';
        $customerId = $businessCustomer ? (int) $businessCustomer['id'] : null;

        $pdo->beginTransaction();
        try {
            $orderNumber = 'EX-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $subtotal = 0.0;
            $snapshotItems = [];

            foreach ($cartItems as $item) {
                $pid = (int) $item['productId'];
                $qty = (int) $item['quantity'];

                // Row lock + stock deduction
                $lockedProduct = $this->stockEngine->deductForOrder($pdo, $pid, $qty, $orderNumber);
                $unitPrice = $this->pricing->resolveUnitPrice($pid, $qty, $priceGroupCode, $customerId);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $snapshotItems[] = [
                    'product_id' => $pid,
                    'sku_snapshot' => $lockedProduct['sku'],
                    'name_snapshot' => $lockedProduct['name'],
                    'unit_price_chf' => $unitPrice,
                    'quantity' => $qty,
                    'line_total_chf' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $flatDelivery = (float) ($settings['delivery_flat_chf'] ?? 0);
            $freeThreshold = (float) ($settings['free_delivery_threshold_chf'] ?? 0);
            $delivery = ($flatDelivery > 0 && ($freeThreshold <= 0 || $subtotal < $freeThreshold))
                ? round($flatDelivery, 2)
                : 0.00;

            $taxRate = (float) ($settings['tax_rate_percent'] ?? 0);
            $taxMode = (string) ($settings['tax_mode'] ?? 'inclusive');
            $taxChf = 0.00;
            $total = round($subtotal + $delivery, 2);
            if ($taxRate > 0) {
                if ($taxMode === 'exclusive') {
                    $taxChf = round(($subtotal + $delivery) * ($taxRate / 100), 2);
                    $total = round($subtotal + $delivery + $taxChf, 2);
                } else {
                    $taxChf = round($total - ($total / (1 + ($taxRate / 100))), 2);
                }
            }

            $insOrder = $pdo->prepare(
                'INSERT INTO orders
                 (order_number, order_type, business_customer_id, price_group_code, idempotency_key, po_number,
                  subtotal_chf, delivery_chf, tax_chf, total_chf, currency, order_status, payment_status, payment_method, order_notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "CHF", "Pending", "Pending", ?, ?)'
            );
            $insOrder->execute([
                $orderNumber,
                $orderType,
                $customerId,
                $priceGroupCode,
                $idempotencyKey,
                $poNumber,
                number_format($subtotal, 2, '.', ''),
                number_format($delivery, 2, '.', ''),
                number_format($taxChf, 2, '.', ''),
                number_format($total, 2, '.', ''),
                $paymentMethod,
                $orderNotes !== '' ? $orderNotes : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, sku_snapshot, name_snapshot, unit_price_chf, currency, quantity, line_total_chf)
                 VALUES (?, ?, ?, ?, ?, "CHF", ?, ?)'
            );
            foreach ($snapshotItems as $si) {
                $insItem->execute([
                    $orderId,
                    $si['product_id'],
                    $si['sku_snapshot'],
                    $si['name_snapshot'],
                    number_format($si['unit_price_chf'], 2, '.', ''),
                    $si['quantity'],
                    number_format($si['line_total_chf'], 2, '.', ''),
                ]);
            }

            $insAddr = $pdo->prepare(
                'INSERT INTO order_addresses (order_id, full_name, email, phone, country, city, postal_code, address_line)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insAddr->execute([
                $orderId,
                $address['full_name'],
                $address['email'],
                $address['phone'],
                $address['country'],
                $address['city'],
                $address['postal_code'],
                $address['address_line'],
            ]);

            $gateway = $this->resolveGateway();
            $payInit = $gateway->initiate(['id' => $orderId, 'order_number' => $orderNumber, 'total_chf' => $total]);
            $insPay = $pdo->prepare(
                'INSERT INTO payments (order_id, gateway_name, payment_reference, amount_chf, currency, status)
                 VALUES (?, ?, ?, ?, "CHF", "Initiated")'
            );
            $insPay->execute([
                $orderId,
                $payInit['gateway'],
                $payInit['payment_reference'],
                number_format($total, 2, '.', ''),
            ]);

            $pdo->commit();
            $clearCartFn();

            $this->mail->sendTemplate($address['email'], "Order Confirmation — {$orderNumber}", 'order_confirmation', [
                'orderNumber' => $orderNumber,
                'customerName' => $address['full_name'],
                'totalChf' => number_format($total, 2, '.', ''),
                'items' => $snapshotItems,
            ]);
            $this->mail->notifyAdmin("New {$orderType} order {$orderNumber}", 'admin_new_order', [
                'orderNumber' => $orderNumber,
                'orderType' => $orderType,
                'totalChf' => number_format($total, 2, '.', ''),
            ]);

            return [
                'orderRef' => $orderNumber,
                'status' => 'Pending',
                'paymentStatus' => 'Pending',
                'paymentReference' => $payInit['payment_reference'],
                'paymentRedirectUrl' => $payInit['redirect_url'],
                'totalChf' => $total,
            ];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('app', 'Checkout transaction failed: ' . $ex->getMessage());
            throw $ex;
        }
    }

    private function resolveGateway(): PaymentGatewayInterface
    {
        $cfg = app_config('payment');
        $driver = (string) ($cfg['default_gateway'] ?? 'pending_provider');
        $secret = (string) ($cfg['gateways'][$driver]['webhook_secret'] ?? '');
        return new PendingProviderGateway($secret);
    }
}
