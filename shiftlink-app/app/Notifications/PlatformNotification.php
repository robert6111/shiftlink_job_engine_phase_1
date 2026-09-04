<?php

namespace App\Notifications;

use App\Enums\NotificationEventKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One notification class carries every platform event. The event key decides
 * the copy, the audience and - together with the recipient's preferences -
 * which channels are used, so adding an event never means adding a class.
 */
class PlatformNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int,string>  $channels
     * @param  array<string,mixed>  $meta
     */
    public function __construct(
        public readonly NotificationEventKey $event,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $actionUrl = null,
        public readonly ?string $actionLabel = null,
        public readonly array $channels = ['database'],
        public readonly array $meta = [],
    ) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title)
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line($this->body);

        if ($this->actionUrl) {
            $message->action($this->actionLabel ?? 'Open ShiftLink TZ', $this->actionUrl);
        }

        return $message->salutation('ShiftLink TZ');
    }

    /** @return array<string,mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event->value,
            'audience' => $this->event->audience()->value,
            'title' => $this->title,
            'body' => $this->body,
            'action_url' => $this->actionUrl,
            'action_label' => $this->actionLabel,
            'icon' => $this->icon(),
            'meta' => $this->meta,
        ];
    }

    public function icon(): string
    {
        return match ($this->event) {
            NotificationEventKey::WorkerVerificationApproved,
            NotificationEventKey::EmployerCompanyApproved => 'shieldcheck',
            NotificationEventKey::WorkerVerificationRejected,
            NotificationEventKey::EmployerCompanyRejected => 'xc',
            NotificationEventKey::WorkerSuitableShift,
            NotificationEventKey::EmployerCandidatesReady => 'target',
            NotificationEventKey::WorkerApplicationUpdated,
            NotificationEventKey::EmployerNewApplication => 'inbox',
            NotificationEventKey::WorkerBookingConfirmed,
            NotificationEventKey::EmployerBookingConfirmed => 'checkc',
            NotificationEventKey::WorkerShiftReminder => 'cal',
            NotificationEventKey::WorkerMessageReceived,
            NotificationEventKey::EmployerMessageReceived => 'msg',
            NotificationEventKey::WorkerAttendanceApproved,
            NotificationEventKey::WorkerAttendanceCorrection,
            NotificationEventKey::EmployerWorkerCheckedIn,
            NotificationEventKey::EmployerAttendanceAwaiting => 'clock',
            NotificationEventKey::WorkerRatingRequest => 'star',
            NotificationEventKey::EmployerRequestModerated,
            NotificationEventKey::AdminRequestQueued => 'flag',
            NotificationEventKey::EmployerDisputeUpdate,
            NotificationEventKey::AdminDisputeRaised => 'scale',
            NotificationEventKey::AdminVerificationQueued => 'shieldcheck',
            NotificationEventKey::AdminEmployerQueued => 'building',
        };
    }
}
