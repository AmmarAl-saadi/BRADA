<?php

namespace App\Services\Payments;

class PaymentManager
{
    public function gateway(?string $method = null): ?PaymentGateway
    {
        $driver = $method ?: (string) setting('payments.gateway_driver', 'example');

        return match ($driver) {
            'example' => new ExampleGateway(),
            default => null,
        };
    }

    /**
     * Enabled methods with their titles and instructions, ready for checkout.
     *
     * @return array<int, array{key: string, label: string, instructions: string, online: bool}>
     */
    public function methods(): array
    {
        $methods = [];

        if (setting('payments.cod_enabled', true)) {
            $methods[] = [
                'key' => 'cod',
                'label' => (string) setting('payments.cod_title', 'Cash on delivery'),
                'instructions' => (string) setting('payments.cod_instructions', ''),
                'online' => false,
            ];
        }

        if (setting('payments.bank_enabled', false)) {
            $methods[] = [
                'key' => 'bank_transfer',
                'label' => (string) setting('payments.bank_title', 'Bank transfer'),
                'instructions' => (string) setting('payments.bank_instructions', ''),
                'online' => false,
            ];
        }

        if (setting('payments.gateway_enabled', false)) {
            $methods[] = [
                'key' => 'online',
                'label' => (string) setting('payments.gateway_title', 'Pay online'),
                'instructions' => (string) setting('payments.gateway_instructions', ''),
                'online' => true,
            ];
        }

        return $methods;
    }
}
