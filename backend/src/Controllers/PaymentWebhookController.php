<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\PaymentService;
use Throwable;

final class PaymentWebhookController
{
    private PaymentService $payments;

    public function __construct(?PaymentService $payments = null)
    {
        $this->payments = $payments ?? new PaymentService();
    }

    public function handle(Request $request, array $params): void
    {
        $gateway = (string) ($params['gateway'] ?? '');
        try {
            $result = $this->payments->handleWebhook($gateway, $request->rawBody(), $_SERVER);
            Response::jsonSuccess($result, 200);
        } catch (Throwable $ex) {
            Response::jsonError('WEBHOOK_INVALID', $ex->getMessage(), 400);
        }
    }
}
