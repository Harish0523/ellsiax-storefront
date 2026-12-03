<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Payments\PaymentGatewayInterface;
use App\Payments\PendingProviderGateway;
use PDO;
use RuntimeException;

final class PaymentService
{
    private MailService $mail;

    public function __construct(?MailService $mail = null)
    {
        $this->mail = $mail ?? new MailService();
    }

    public function handleWebhook(string $gatewayName, string $rawBody, array $headers): array
    {
        $gateway = $this->resolveGateway($gatewayName);
        $verified = $gateway->verifyCallback($rawBody, $headers);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM payments WHERE payment_reference = ? FOR UPDATE');
            $stmt->execute([$verified['payment_reference']]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                throw new RuntimeException('Unknown payment reference.');
            }

            // Duplicate payment prevention
            if ($payment['status'] === 'Paid' && $verified['status'] === 'Paid') {
                $pdo->commit();
                return ['duplicate' => true, 'status' => 'Paid'];
            }

            if ($verified['amount_chf'] > 0 && abs($verified['amount_chf'] - (float) $payment['amount_chf']) > 0.01) {
                throw new RuntimeException('Payment amount mismatch.');
            }

            $updPay = $pdo->prepare(
                'UPDATE payments SET status = ?, raw_payload_json = ?, verified_at = NOW() WHERE id = ?'
            );
            $updPay->execute([
                $verified['status'],
                json_encode($verified['raw_payload'], JSON_UNESCAPED_SLASHES),
                $payment['id'],
            ]);

            $orderPaymentStatus = match ($verified['status']) {
                'Paid' => 'Paid',
                'Failed' => 'Failed',
                'Refunded' => 'Refunded',
                default => 'Pending',
            };

            $updOrder = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
            $updOrder->execute([$orderPaymentStatus, $payment['order_id']]);

            $orderStmt = $pdo->prepare(
                'SELECT o.order_number, o.total_chf, oa.email, oa.full_name
                 FROM orders o LEFT JOIN order_addresses oa ON oa.order_id = o.id
                 WHERE o.id = ? LIMIT 1'
            );
            $orderStmt->execute([$payment['order_id']]);
            $orderRow = $orderStmt->fetch(PDO::FETCH_ASSOC);

            $pdo->commit();

            if ($orderRow && $verified['status'] === 'Paid' && !empty($orderRow['email'])) {
                $this->mail->sendTemplate($orderRow['email'], "Payment Confirmed — {$orderRow['order_number']}", 'payment_confirmed', [
                    'orderNumber' => $orderRow['order_number'],
                    'customerName' => $orderRow['full_name'] ?? 'Customer',
                    'totalChf' => $orderRow['total_chf'],
                ]);
            }

            Logger::info('payment', 'Webhook processed', [
                'reference' => $verified['payment_reference'],
                'status' => $verified['status'],
            ]);

            return ['duplicate' => false, 'status' => $verified['status']];
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('payment', 'Webhook error: ' . $ex->getMessage());
            throw $ex;
        }
    }

    private function resolveGateway(string $gatewayName): PaymentGatewayInterface
    {
        $cfg = app_config('payment');
        $secret = (string) ($cfg['gateways'][$gatewayName]['webhook_secret'] ?? '');
        return match ($gatewayName) {
            'pending_provider' => new PendingProviderGateway($secret),
            default => throw new RuntimeException('Unsupported payment gateway.'),
        };
    }
}
