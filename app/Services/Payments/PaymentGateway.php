<?php

namespace App\Services\Payments;

use App\Models\Order;

interface PaymentGateway
{
    /** Machine name stored on the payment record. */
    public function name(): string;

    /** Human label shown at checkout. */
    public function label(): string;

    /**
     * Start a payment. Return a redirect URL when the provider hosts the
     * payment page, or null when the payment is settled out of band
     * (cash on delivery, bank transfer).
     */
    public function charge(Order $order): ?string;

    /** Handle the provider callback and return whether the payment settled. */
    public function callback(Order $order, array $payload): bool;
}
