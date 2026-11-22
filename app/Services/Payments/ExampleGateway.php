<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * A minimal reference implementation. Swap the body of charge() and callback()
 * for your provider's SDK or HTTP calls; the rest of the application only
 * depends on the PaymentGateway contract.
 */
class ExampleGateway implements PaymentGateway
{
    public function __construct(private readonly array $config = []) {}

    public function name(): string
    {
        return 'example';
    }

    public function label(): string
    {
        return (string) setting('payments.gateway_title', 'Pay online');
    }

    public function charge(Order $order): ?string
    {
        // Real gateways return a hosted payment URL here.
        return null;
    }

    public function callback(Order $order, array $payload): bool
    {
        return ($payload['status'] ?? null) === 'paid';
    }
}
