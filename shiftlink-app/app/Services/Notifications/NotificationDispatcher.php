<?php

namespace App\Services\Notifications;

use App\Enums\NotificationEventKey;
use App\Enums\UserRole;
use App\Models\NotificationEvent;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * The single place notifications are raised. Business services call this rather
 * than sending notifications directly, so the admin Notification Events screen
 * genuinely controls what goes out.
 *
 * A channel is only ever used when it is (a) enabled for the event, (b) allowed
 * by the recipient's preferences and (c) actually integrated. SMS and WhatsApp
 * are not integrated in Phase 1, so they are never dispatched even if enabled.
 */
class NotificationDispatcher
{
    public function __construct(private readonly ChannelRegistry $registry) {}

    public function send(
        User|Collection|array $recipients,
        NotificationEventKey $event,
        string $title,
        string $body,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $meta = [],
    ): void {
        $config = $this->config($event);

        if ($config && ! $config->is_enabled) {
            return;
        }

        $recipients = $recipients instanceof User
            ? collect([$recipients])
            : collect($recipients);

        foreach ($recipients->filter() as $user) {
            $channels = $this->channelsFor($user, $event, $config);

            if ($channels === []) {
                continue;
            }

            NotificationFacade::send($user, new PlatformNotification(
                event: $event,
                title: $title,
                body: $body,
                actionUrl: $actionUrl,
                actionLabel: $actionLabel,
                channels: $channels,
                meta: $meta,
            ));
        }
    }

    /** Notify every active administrator. */
    public function toAdmins(
        NotificationEventKey $event,
        string $title,
        string $body,
        ?string $actionUrl = null,
        array $meta = [],
    ): void {
        $admins = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('status', 'active')
            ->get();

        $this->send($admins, $event, $title, $body, $actionUrl, 'Open in admin portal', $meta);
    }

    /** @return array<int,string> */
    private function channelsFor(User $user, NotificationEventKey $event, ?NotificationEvent $config): array
    {
        $enabled = $config?->channels ?? $event->defaultChannels();

        $preference = NotificationPreference::where('user_id', $user->id)
            ->where('event_key', $event->value)
            ->first();

        return collect($enabled)
            ->filter(fn (string $channel) => $this->registry->isAvailable($channel))
            ->filter(function (string $channel) use ($preference, $user) {
                if (! $preference) {
                    return $channel !== 'mail' || filled($user->email);
                }

                return match ($channel) {
                    'database' => $preference->in_app,
                    'mail' => $preference->email && filled($user->email),
                    'sms' => $preference->sms,
                    'whatsapp' => $preference->whatsapp,
                    default => false,
                };
            })
            ->values()
            ->all();
    }

    private function config(NotificationEventKey $event): ?NotificationEvent
    {
        static $cache = null;

        $cache ??= NotificationEvent::all()->keyBy('key');

        return $cache->get($event->value);
    }
}
