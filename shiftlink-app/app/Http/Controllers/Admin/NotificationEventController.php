<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\NotificationEvent;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\ChannelRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Notification event configuration.
 *
 * A channel that is not integrated cannot be enabled here: the form rejects it
 * rather than letting an administrator switch on a delivery route that would
 * silently do nothing. No API credentials are ever shown on this screen.
 */
class NotificationEventController extends Controller
{
    public function __construct(
        private readonly ChannelRegistry $channels,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): View
    {
        return view('admin.notification-events.index', [
            'events' => NotificationEvent::orderBy('audience')->orderBy('key')->get()->groupBy('audience'),
            'channels' => $this->channels->all(),
            'audiences' => collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all(),
        ]);
    }

    public function update(Request $request, NotificationEvent $event): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::in(array_keys($this->channels->all()))],
            'template_subject' => ['nullable', 'string', 'max:190'],
            'template_body' => ['nullable', 'string', 'max:2000'],
        ]);

        $requested = $validated['channels'] ?? [];
        $unavailable = array_values(array_filter(
            $requested, fn (string $c) => ! $this->channels->isAvailable($c)
        ));

        $accepted = array_values(array_filter(
            $requested, fn (string $c) => $this->channels->isAvailable($c)
        ));

        $before = ['channels' => $event->channels, 'is_enabled' => $event->is_enabled];

        $event->update([
            'is_enabled' => $request->boolean('is_enabled'),
            'channels' => $accepted,
            'template_subject' => $validated['template_subject'] ?? null,
            'template_body' => $validated['template_body'] ?? null,
        ]);

        $this->audit->log(
            action: AuditAction::NotificationEventUpdated,
            entity: $event,
            summary: 'Notification event "'.$event->name.'" updated',
            before: $before,
            after: ['channels' => $accepted, 'is_enabled' => $event->is_enabled],
        );

        if ($unavailable !== []) {
            return back()->with('warning',
                'Saved, but '.implode(' and ', array_map(fn ($c) => $this->channels->label($c), $unavailable))
                .' could not be enabled because no provider is integrated.');
        }

        return back()->with('status', 'Notification event updated.');
    }
}
