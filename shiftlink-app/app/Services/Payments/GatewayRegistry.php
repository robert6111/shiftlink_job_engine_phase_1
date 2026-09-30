<?php

namespace App\Services\Payments;

use RuntimeException;

/**
 * Which payout gateway, if any, this deployment actually has.
 *
 * The same shape as App\Services\Notifications\ChannelRegistry, and for the
 * same reason: the platform must never report a capability it does not have.
 * A driver counts as configured only when it is registered here and can be
 * resolved. Naming one that does not exist is a fault, reported as a fault,
 * rather than a quiet claim to be ready.
 */
class GatewayRegistry
{
    /** @var array<string,class-string<PaymentGateway>> */
    private array $drivers = [
        'log' => LogGateway::class,
    ];

    /** The configured driver name, whether or not it resolves. */
    public function configuredName(): ?string
    {
        $name = config('shiftlink.payments.gateway');

        return filled($name) ? (string) $name : null;
    }

    public function isConfigured(): bool
    {
        $name = $this->configuredName();

        return $name !== null && isset($this->drivers[$name]);
    }

    /** A configured driver name this registry does not know how to build. */
    public function isMisconfigured(): bool
    {
        $name = $this->configuredName();

        return $name !== null && ! isset($this->drivers[$name]);
    }

    public function gateway(): ?PaymentGateway
    {
        if (! $this->isConfigured()) {
            return null;
        }

        return app($this->drivers[$this->configuredName()]);
    }

    /** The gateway, or a refusal explaining why there is not one. */
    public function gatewayOrFail(): PaymentGateway
    {
        $gateway = $this->gateway();

        if ($gateway) {
            return $gateway;
        }

        throw new RuntimeException($this->isMisconfigured()
            ? 'The payout gateway "'.$this->configuredName().'" is not a driver this build knows. '
                .'Set PAYMENT_GATEWAY_DRIVER to one of: '.implode(', ', array_keys($this->drivers)).'.'
            : 'No payout gateway is integrated, so earnings are tracked and never paid.');
    }

    /** How the status screen should describe payouts. */
    public function status(): array
    {
        if ($this->isMisconfigured()) {
            return [
                'available' => false,
                'fault' => true,
                'note' => 'The configured payout gateway "'.$this->configuredName()
                    .'" is not a driver this build knows, so no payout can be sent.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'available' => false,
                'fault' => false,
                'note' => 'No payment gateway is integrated. Earnings and employer cost are '
                    .'tracked and ShiftLink TZ does not move money.',
            ];
        }

        $gateway = $this->gateway();

        return [
            'available' => true,
            'fault' => false,
            'note' => $gateway instanceof LogGateway
                // Configured, but honest about what it is.
                ? 'The development driver is selected. Payouts are written to the '
                    .'application log and no money is sent.'
                : 'Payouts are instructed through '.$gateway->name().'.',
        ];
    }

    /** @return array<int,string> */
    public function available(): array
    {
        return array_keys($this->drivers);
    }
}
