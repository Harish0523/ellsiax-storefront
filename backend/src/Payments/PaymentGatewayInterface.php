<?php
declare(strict_types=1);

namespace App\Payments;

interface PaymentGatewayInterface
{
    /**
     * Initiates a payment transaction for an order and returns provider reference/redirect info.
     *
     * @return array{gateway:string, payment_reference:string, status:string, redirect_url:?string}
     */
    public function initiate(array $order, array $options = []): array;

    /**
     * Verifies a server-to-server webhook/callback payload and signature.
     *
     * @return array{verified:bool, payment_reference:string, status:string, amount_chf:float, raw_payload:array}
     */
    public function verifyCallback(string $rawBody, array $headers): array;

    /**
     * Queries the gateway directly for current transaction status.
     *
     * @return array{payment_reference:string, status:string}
     */
    public function getStatus(string $paymentReference): array;
}
