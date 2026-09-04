@php
    $openDays = $profile->availabilities()->where('is_available', true)->count();
    $pendingDocs = $profile->documents()->where('status', \App\Enums\DocumentStatus::Pending->value)->count();
@endphp
<x-layouts.worker title="Account &amp; Settings" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:12px}
            .scroll > *{flex:none}
            .grouplbl{font-size:11px;font-weight:700;color:var(--ink-3);letter-spacing:.06em;padding:0 2px 2px}
            .w-menu button{display:flex;align-items:center;gap:12px;padding:13px 14px;border-bottom:1px solid var(--line-2);font-size:13.5px;font-weight:550;color:var(--ink);width:100%;background:none;border-left:0;border-right:0;border-top:0;text-align:left;cursor:pointer;font-family:inherit}
            .w-menu button:last-child{border-bottom:0}
            .w-menu .mi{width:30px;height:30px;border-radius:var(--r-sm);background:#F2F5F9;color:var(--ink-2);display:flex;align-items:center;justify-content:center;flex:none}
            .w-menu .mi svg{width:15px;height:15px}
            .w-menu .ch{margin-left:auto;color:var(--ink-4);display:flex}
            .w-menu .ch svg{width:15px;height:15px}
        </style>
    @endpush

    <div class="w-head grad" style="padding-bottom:18px">
        <x-partials.statusbar />
        <div class="f ac g12">
            <span class="av av-xl av-{{ $user->avatarTone() }}" style="border:2px solid rgba(255,255,255,.22);width:60px;height:60px;font-size:21px">{{ $user->initials() }}</span>
            <div class="fl1">
                <div class="fw7 c-w" style="font-size:18px;letter-spacing:-.02em">{{ $user->name }}</div>
                <div class="f ac g6 mt6 wrapf">
                    <span class="badge {{ $profile->verification_status->badge() }}" style="height:19px;font-size:10.5px">
                        <x-ic :name="$profile->isVerified() ? 'shieldcheck' : 'clock'" />{{ $profile->isVerified() ? 'Verified worker' : $profile->verification_status->shortLabel() }}
                    </span>
                    <span class="fs11 c-w5">{{ $profile->location?->name ?? 'Location not set' }}</span>
                </div>
                <div class="f ac g6 mt6">
                    <span class="fs12 c-w7">
                        {{ $profile->rating_count ? number_format((float) $profile->rating_average, 1).' ★ · ' : '' }}{{ $profile->shifts_completed }} completed {{ Str::plural('shift', $profile->shifts_completed) }}
                    </span>
                </div>
            </div>
            <a href="{{ route('worker.profile.edit') }}" aria-label="Edit profile"
               style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;color:#fff;flex:none"><x-ic name="pen" w="15" /></a>
        </div>
    </div>

    <div class="scroll">

        <div class="grouplbl">MY PROFILE</div>
        <div class="w-menu">
            <a href="{{ route('worker.profile.edit') }}"><span class="mi"><x-ic name="user" /></span>Personal information<span class="ch"><x-ic name="chevron" /></span></a>
            <a href="{{ route('worker.skills.edit') }}"><span class="mi"><x-ic name="spark" /></span>Skills &amp; experience<span class="ch"><x-ic name="chevron" /></span></a>
            <a href="{{ route('worker.availability.index') }}"><span class="mi"><x-ic name="cal" /></span>Availability
                <span class="badge {{ $openDays ? 'b-teal' : 'b-warn' }}" style="margin-left:auto">{{ $openDays }} {{ Str::plural('block', $openDays) }} open</span></a>
            <a href="{{ route('worker.documents.index') }}"><span class="mi"><x-ic name="filetext" /></span>Documents &amp; verification
                @if($pendingDocs)
                    <span class="badge b-warn" style="margin-left:auto">{{ $pendingDocs }} pending</span>
                @else
                    <span class="badge {{ $profile->verification_status->badge() }}" style="margin-left:auto">{{ $profile->verification_status->shortLabel() }}</span>
                @endif
            </a>
            <a href="{{ route('worker.ratings.index') }}"><span class="mi"><x-ic name="star" /></span>Ratings &amp; feedback<span class="ch"><x-ic name="chevron" /></span></a>
        </div>

        <div class="grouplbl">WORK &amp; EARNINGS</div>
        <div class="w-menu">
            <a href="{{ route('worker.earnings') }}"><span class="mi"><x-ic name="wallet" /></span>Earnings<span class="ch"><x-ic name="chevron" /></span></a>
            <a href="{{ route('worker.schedule', ['tab' => 'completed']) }}"><span class="mi"><x-ic name="history" /></span>Work history<span class="ch"><x-ic name="chevron" /></span></a>
            <button type="button" data-open="payment-info"><span class="mi"><x-ic name="money" /></span>How you get paid<span class="ch"><x-ic name="chevron" /></span></button>
        </div>

        <div class="grouplbl">SETTINGS</div>
        <div class="w-menu">
            <button type="button" data-open="account-details"><span class="mi"><x-ic name="user" /></span>Contact details<span class="ch"><x-ic name="chevron" /></span></button>
            <button type="button" data-open="security"><span class="mi"><x-ic name="lock" /></span>Security &amp; password<span class="ch"><x-ic name="chevron" /></span></button>
            <button type="button" data-open="notification-settings"><span class="mi"><x-ic name="bell" /></span>Notification settings<span class="ch"><x-ic name="chevron" /></span></button>
            <button type="button" data-open="language"><span class="mi"><x-ic name="globe" /></span>Language<span class="fs12-5 c-3" style="margin-left:auto">English</span></button>
        </div>

        <div class="grouplbl">SUPPORT</div>
        <div class="w-menu">
            <a href="{{ route('public.help') }}"><span class="mi"><x-ic name="life" /></span>Help &amp; support<span class="ch"><x-ic name="chevron" /></span></a>
            <a href="{{ route('complaints.create') }}"><span class="mi"><x-ic name="scale" /></span>Raise a complaint<span class="ch"><x-ic name="chevron" /></span></a>
            <a href="{{ route('public.help') }}#terms"><span class="mi"><x-ic name="book" /></span>Terms &amp; privacy<span class="ch"><x-ic name="chevron" /></span></a>
        </div>

        <form method="POST" action="{{ route('auth.logout') }}">
            @csrf
            <button class="btn btn-outline btn-block" type="submit" style="color:var(--err-fg);border-color:var(--err-bd)"><x-ic name="logout" />Log out</button>
        </form>

        <div class="t-c c-4 lh15" style="font-size:11px">ShiftLink TZ &middot; Worker app v1.0<br>Flexible work only — no permanent jobs</div>

    </div>

    @push('sheets')
        <x-worker.sheet id="account-details" title="Contact details">
            <form method="POST" action="{{ route('worker.account.update') }}">
                @csrf
                @method('PUT')
                <div class="fc g14">
                    <div class="field">
                        <label class="label" for="acc-name">Full name</label>
                        <input class="input" type="text" id="acc-name" name="name" value="{{ old('name', $user->name) }}" required>
                        <x-field-error name="name" />
                    </div>
                    <div class="field">
                        <label class="label" for="acc-phone">Phone number</label>
                        <input class="input" type="tel" id="acc-phone" name="phone" value="{{ old('phone', \App\Support\Phone::format($user->phone)) }}" required>
                        <span class="hint">Changing this requires verifying the new number again.</span>
                        <x-field-error name="phone" />
                    </div>
                    <div class="field">
                        <label class="label" for="acc-email">Email address</label>
                        <input class="input" type="email" id="acc-email" name="email" value="{{ old('email', $user->email) }}" placeholder="Optional">
                        <x-field-error name="email" />
                    </div>
                </div>
                <div class="f g10 mt16">
                    <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                    <button class="btn btn-primary fl1" type="submit">Save</button>
                </div>
            </form>
        </x-worker.sheet>

        <x-worker.sheet id="security" title="Security &amp; password">
            <form method="POST" action="{{ route('worker.account.password') }}">
                @csrf
                @method('PUT')
                <div class="fc g14">
                    <div class="field">
                        <label class="label" for="current_password">Current password</label>
                        <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                        <x-field-error name="current_password" />
                    </div>
                    <div class="field">
                        <label class="label" for="new_password">New password</label>
                        <input class="input" type="password" id="new_password" name="password" autocomplete="new-password" required>
                        <span class="hint">At least 8 characters, including a letter and a number.</span>
                        <x-field-error name="password" />
                    </div>
                    <div class="field">
                        <label class="label" for="new_password_confirmation">Confirm new password</label>
                        <input class="input" type="password" id="new_password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="wcard mt14" style="background:#F7F9FC">
                    <div class="fs12 c-2 lh15">
                        Last sign-in: {{ $user->last_login_at?->format('j M Y, H:i') ?? 'This session' }}<br>
                        ShiftLink TZ will never ask for your password or a verification code by phone or message.
                    </div>
                </div>
                <div class="f g10 mt16">
                    <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                    <button class="btn btn-primary fl1" type="submit">Change password</button>
                </div>
            </form>
        </x-worker.sheet>

        <x-worker.sheet id="notification-settings" title="Notification settings"
            sub="Choose how you hear about each kind of update.">
            <form method="POST" action="{{ route('worker.account.notifications') }}">
                @csrf
                @method('PUT')
                @foreach($events as $event)
                    @php($pref = $preferences[$event->value] ?? null)
                    <div style="padding:11px 0;border-bottom:1px solid var(--line-2)">
                        <div class="fs13 fw6 mb8">{{ $event->label() }}</div>
                        <div class="f g14 wrapf">
                            <label class="check" style="font-size:12.5px">
                                <input type="checkbox" name="events[{{ $event->value }}][in_app]" value="1" style="width:15px;height:15px"
                                       @checked($pref?->in_app ?? true)>
                                In-app
                            </label>
                            <label class="check" style="font-size:12.5px">
                                <input type="checkbox" name="events[{{ $event->value }}][email]" value="1" style="width:15px;height:15px"
                                       @checked($pref?->email ?? true) @disabled(! $user->email)>
                                Email
                            </label>
                            @foreach(['sms', 'whatsapp'] as $channel)
                                <label class="check" style="font-size:12.5px;opacity:{{ $channels[$channel]['available'] ? '1' : '.5' }}">
                                    <input type="checkbox" name="events[{{ $event->value }}][{{ $channel }}]" value="1" style="width:15px;height:15px"
                                           @checked($pref?->{$channel} ?? false) @disabled(! $channels[$channel]['available'])>
                                    {{ $channels[$channel]['label'] }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @unless($channels['sms']['available'] && $channels['whatsapp']['available'])
                    <div class="alert a-neutral mt14"><x-ic name="info" />
                        <div class="fs12 lh15">
                            @foreach(['sms', 'whatsapp'] as $channel)
                                @unless($channels[$channel]['available'])
                                    {{ $channels[$channel]['label'] }}: {{ $channels[$channel]['note'] }}<br>
                                @endunless
                            @endforeach
                        </div>
                    </div>
                @endunless

                <div class="f g10 mt16">
                    <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                    <button class="btn btn-primary fl1" type="submit">Save settings</button>
                </div>
            </form>
        </x-worker.sheet>

        <x-worker.sheet id="payment-info" title="How you get paid">
            <p class="fs13 c-2 lh16">ShiftLink TZ records what each approved shift is worth so you and the employer always agree on the amount. The platform does not process payments and applies no tax, deduction or commission.</p>
            <div class="wcard mt14" style="background:#F7F9FC">
                <div class="fs12-5 c-2 lh16">
                    <b class="c-1">What the platform does</b><br>
                    Records the rate and its pay basis, the hours you worked, the hours the employer approved, and the resulting amount — all visible to you in Earnings.
                </div>
            </div>
            <div class="wcard mt10" style="background:#F7F9FC">
                <div class="fs12-5 c-2 lh16">
                    <b class="c-1">What the employer does</b><br>
                    Pays you directly by the method you agree with them. If a payment does not arrive as agreed, raise a complaint and ShiftLink TZ will review the case with the approved attendance record as evidence.
                </div>
            </div>
            <p class="fs11 c-3 lh15 mt12">Because no payment gateway is integrated, ShiftLink TZ does not ask for your bank or mobile-money details.</p>
            <div class="f g10 mt16">
                <a class="btn btn-outline fl1" href="{{ route('complaints.create') }}">Raise a complaint</a>
                <button class="btn btn-primary fl1" type="button" data-close>Got it</button>
            </div>
        </x-worker.sheet>

        <x-worker.sheet id="language" title="Language">
            <p class="fs13 c-2 lh16">The ShiftLink TZ worker app is currently available in English. A Kiswahili version is planned but is not part of this release, so no language choice is offered yet.</p>
            <button class="btn btn-primary btn-block mt16" type="button" data-close>Close</button>
        </x-worker.sheet>
    @endpush
</x-layouts.worker>
