<?php

namespace App\Services\Notifications;

/**
 * Which delivery channels are genuinely available in this deployment.
 *
 * Phase 1 delivers in-app and email. SMS and WhatsApp are architecturally
 * supported - the notification event configuration can list them - but they are
 * reported as not configured and never dispatched until a real provider is set,
 * so the platform never claims to have sent a message it did not send.
 */
class ChannelRegistry
{
    /** @return array<string,array{label:string,available:bool,note:string}> */
    public function all(): array
    {
        $smsDriver = config('shiftlink.channels.sms');
        $whatsappDriver = config('shiftlink.channels.whatsapp');

        return [
            'database' => [
                'label' => 'In-app',
                'available' => true,
                'note' => 'Delivered to the notification centre.',
            ],
            'mail' => [
                'label' => 'Email',
                'available' => $this->mailConfigured(),
                'note' => $this->mailConfigured()
                    ? 'Sent using the configured mail transport.'
                    : 'No mail transport is configured.',
            ],
            'sms' => [
                'label' => 'SMS',
                'available' => filled($smsDriver),
                'note' => filled($smsDriver)
                    ? 'Sent using the configured SMS gateway.'
                    : 'No SMS gateway is integrated. Messages are not sent.',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'available' => filled($whatsappDriver),
                'note' => filled($whatsappDriver)
                    ? 'Sent using the configured WhatsApp gateway.'
                    : 'No WhatsApp gateway is integrated. Messages are not sent.',
            ],
        ];
    }

    public function isAvailable(string $channel): bool
    {
        return $this->all()[$channel]['available'] ?? false;
    }

    public function label(string $channel): string
    {
        return $this->all()[$channel]['label'] ?? ucfirst($channel);
    }

    private function mailConfigured(): bool
    {
        $mailer = config('mail.default');

        if (in_array($mailer, ['log', 'array'], true)) {
            // Usable, and honest about what it does.
            return true;
        }

        return filled(config('mail.mailers.'.$mailer.'.host'))
            || filled(config('mail.mailers.'.$mailer.'.transport'));
    }
}
