<?php
declare(strict_types=1);

namespace App\Payments;

use RuntimeException;

final class PendingProviderGateway implements PaymentGatewayInterface
{
    private string $webhookSecret;

    public function __construct(string $webhookSecret = '')
    {
        $this->webhookSecret = $webhookSecret;
    }

    public function initiate(array $order, array $options = []): array
    {
        return [
            'gateway' => 'pending_provider',
            'payment_reference' => 'PAY-' . $order['order_number'] . '-' . strtoupper(bin2hex(random_bytes(3))),
            'status' => 'Pending',
            'redirect_url' => null,
        ];
    }

    public function verifyCallback(string $rawBody, array $headers): array
    {
        if ($this->webhookSecret === '') {
            throw new RuntimeException('Payment webhook secret is not configured.');
        }

        $signature = $headers['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);
        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid webhook signature.');
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || empty($payload['payment_reference'])) {
            throw new RuntimeException('Malformed webhook payload.');
        }

        $allowed = ['Paid', 'Failed', 'Pending', 'Refunded'];
        $status = in_array($payload['status'] ?? '', $allowed, true) ? (string) $payload['status'] : 'Pending';

        return [
            'verified' => true,
            'payment_reference' => (string) $payload['payment_reference'],
            'status' => $status,
            'amount_chf' => (float) ($payload['amount_chf'] ?? 0),
            'raw_payload' => $payload,
        ];
    }

    public function getStatus(string $paymentReference): array
    {
        return [
            'payment_reference' => $paymentReference,
            'status' => 'Pending',
        ];
    }
}
