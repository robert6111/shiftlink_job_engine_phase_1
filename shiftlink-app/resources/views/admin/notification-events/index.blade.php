<x-layouts.admin title="Notification Events" active="events"
    :crumbs="['Admin Portal', 'Notification Events']" search="Search events">

    @push('head')
        <style>
            .evt{border:1px solid var(--line-2);border-radius:var(--r-md);margin-bottom:12px;background:#fff}
            .evt > summary{list-style:none;cursor:pointer;padding:13px 16px;display:flex;align-items:center;gap:12px}
            .evt > summary::-webkit-details-marker{display:none}
            .evt > summary .en{font-size:13.5px;font-weight:650;color:var(--ink)}
            .evt > summary .ed{font-size:12px;color:var(--ink-3);margin-top:2px}
            .evt[open] > summary{border-bottom:1px solid var(--line-2)}
            .evt .ebody{padding:16px}
            .chline{display:flex;flex-wrap:wrap;gap:14px;margin-bottom:14px}
            .chopt{display:flex;align-items:flex-start;gap:8px;font-size:12.5px;min-width:210px}
            .chopt.off{opacity:.65}
            .chopt .cn{font-weight:600;color:var(--ink)}
            .chopt .cd{font-size:11.5px;color:var(--ink-3);display:block;margin-top:2px;line-height:1.45}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Notification events</h1>
            <p class="psub">Which events send a notification, and through which channel. A channel with no integrated provider cannot be switched on, so the platform never claims to have sent a message it did not send.</p>
        </div>
    </div>

    <div class="card mb20">
        <div class="card-head"><h3>Delivery channels</h3></div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Channel</th><th>State</th><th>What happens today</th></tr></thead>
                    <tbody>
                        @foreach($channels as $key => $channel)
                            <tr>
                                <td class="strong" style="color:var(--ink)">{{ $channel['label'] }}</td>
                                <td>
                                    @if($channel['available'])
                                        <span class="badge b-ok"><x-ic name="check" />Available</span>
                                    @else
                                        <span class="badge b-neutral">Not configured</span>
                                    @endif
                                </td>
                                <td class="c-2">{{ $channel['note'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="alert a-warn mt14"><x-ic name="alert" />
                <div class="fs12-5 lh15">
                    SMS and WhatsApp are built into the notification layer but no provider is integrated in Phase 1. They are shown as not configured rather than as working channels, and selecting one is rejected on save.
                </div>
            </div>
        </div>
    </div>

    @foreach($events as $audience => $group)
        <div class="portal-sec">
            <h2>{{ $audiences[is_string($audience) ? $audience : $audience->value] ?? $audience }} notifications</h2>
            <span class="fs12-5 c-3">{{ $group->count() }} {{ Str::plural('event', $group->count()) }}</span>
        </div>

        @foreach($group as $event)
            <details class="evt">
                <summary>
                    <span class="av av-sm av-sq av-{{ ($loop->index % 4) + 1 }}"><x-ic name="bell" /></span>
                    <span class="fl1">
                        <span class="en">{{ $event->name }}</span>
                        <span class="ed">{{ $event->description }}</span>
                    </span>
                    @foreach($event->channels ?? [] as $channel)
                        <span class="badge {{ ($channels[$channel]['available'] ?? false) ? 'b-teal' : 'b-neutral' }}">{{ $channels[$channel]['label'] ?? $channel }}</span>
                    @endforeach
                    <span class="badge {{ $event->is_enabled ? 'b-ok' : 'b-neutral' }}">{{ $event->is_enabled ? 'On' : 'Off' }}</span>
                    <x-ic name="chevdown" />
                </summary>

                <form class="ebody" method="POST" action="{{ route('admin.notification-events.update', $event) }}">
                    @csrf
                    @method('PUT')

                    <label class="check mb14">
                        <input type="checkbox" name="is_enabled" value="1" @checked($event->is_enabled)>
                        <span class="fs13 fw65" style="color:var(--ink)">Send this notification</span>
                    </label>

                    <div class="fs12-5 fw65 mb8 c-2">Channels</div>
                    <div class="chline">
                        @foreach($channels as $key => $channel)
                            <label class="chopt {{ $channel['available'] ? '' : 'off' }}">
                                <input type="checkbox" name="channels[]" value="{{ $key }}"
                                       @checked($event->hasChannel($key)) @disabled(! $channel['available'])>
                                <span>
                                    <span class="cn">{{ $channel['label'] }}</span>
                                    <span class="cd">{{ $channel['note'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="field">
                        <label class="label" for="subject-{{ $event->id }}">Subject line</label>
                        <input class="input" id="subject-{{ $event->id }}" name="template_subject" maxlength="190"
                               value="{{ $event->template_subject }}" placeholder="Leave blank to use the wording written into the event">
                    </div>

                    <div class="field">
                        <label class="label" for="body-{{ $event->id }}">Message</label>
                        <textarea class="textarea" id="body-{{ $event->id }}" name="template_body" style="min-height:70px" maxlength="2000"
                                  placeholder="Leave blank to use the wording written into the event">{{ $event->template_body }}</textarea>
                        <span class="hint">Plain text only. The event supplies the name, reference and link; this wording surrounds them.</span>
                    </div>

                    <div class="f jb ac wrapf g12">
                        <span class="fs12 c-3">Event key <code>{{ $event->key }}</code></span>
                        <button class="btn btn-sm btn-primary" type="submit"><x-ic name="check" />Save event</button>
                    </div>
                </form>
            </details>
        @endforeach
    @endforeach

    @if($events->isEmpty())
        <div class="card">
            <div class="empty">
                <span class="ei"><x-ic name="bell" /></span>
                <h4>No notification events are registered</h4>
                <p>Events are seeded with the application. Run the database seeder to install the Phase 1 event set.</p>
            </div>
        </div>
    @endif
</x-layouts.admin>
