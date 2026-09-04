@php
    $user = auth()->user();
    $shortName = \Illuminate\Support\Str::of($user->name)->explode(' ')->first()
        .' '.\Illuminate\Support\Str::substr(\Illuminate\Support\Str::of($user->name)->explode(' ')->last(), 0, 1).'.';
    $incomplete = collect($onboarding)->reject(fn ($s) => $s['done']);
@endphp
<x-layouts.worker title="Worker Dashboard" active="home">
    @push('head')
        <style>
            .scroll{flex:1;overflow-y:auto;padding:14px 16px 8px;display:flex;flex-direction:column;gap:13px}
            .scroll > *{flex:none}
        </style>
    @endpush

    <div class="w-head grad" style="padding-bottom:16px">
        <x-partials.statusbar />
        <div class="f ac jb">
            <a class="f ac g11" style="gap:11px;color:inherit" href="{{ route('worker.account') }}">
                <span class="av av-lg av-{{ $user->avatarTone() }}" style="border:2px solid rgba(255,255,255,.22)">{{ $user->initials() }}</span>
                <div>
                    <div class="fs17 fw7 c-w" style="font-size:17px;letter-spacing:-.02em">{{ $shortName }}</div>
                    <div class="f ac g6 mt2">
                        <span class="badge {{ $profile->verification_status->badge() }}" style="height:19px;font-size:10.5px">
                            <x-ic :name="$profile->isVerified() ? 'shieldcheck' : 'clock'" />{{ $profile->verification_status->shortLabel() }}
                        </span>
                        <span class="fs11 c-w5">{{ $profile->location?->name ?? 'Location not set' }}</span>
                    </div>
                </div>
            </a>
            <a href="{{ route('worker.notifications.index') }}" aria-label="Notifications"
               style="width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.10);display:flex;align-items:center;justify-content:center;color:#fff;position:relative;flex:none">
                <x-ic name="bell" w="18" />
                @if($counts['unread_notifications'])
                    <span style="position:absolute;top:5px;right:6px;width:8px;height:8px;border-radius:50%;background:#E0A93C;border:1.5px solid #0F2C4C"></span>
                @endif
            </a>
        </div>

        <div class="w-kpis mt14">
            <a class="w-kpi" href="{{ route('worker.applications') }}"><div class="k">APPLICATIONS</div><div class="v">{{ $counts['applications_open'] }}</div></a>
            <a class="w-kpi" href="{{ route('worker.schedule') }}"><div class="k">CONFIRMED</div><div class="v">{{ $counts['confirmed_upcoming'] }}</div></a>
            <a class="w-kpi" href="{{ route('worker.ratings.index') }}">
                <div class="k">RATING</div>
                <div class="v">{{ $profile->rating_count ? number_format((float) $profile->rating_average, 1).' ★' : '—' }}</div>
            </a>
        </div>
    </div>

    <div class="scroll">

        @if($incomplete->isNotEmpty())
            <div class="wcard" style="border-color:var(--gold-100);background:linear-gradient(180deg,#FDF9F0,#fff)">
                <div class="f ac jb mb8">
                    <span class="fs11 fw7 c-gold" style="letter-spacing:.07em">FINISH YOUR PROFILE</span>
                    <span class="fs11 c-3">{{ count($onboarding) - $incomplete->count() }} of {{ count($onboarding) }} done</span>
                </div>
                <div class="progress-steps mb10">
                    @foreach($onboarding as $step)<i class="{{ $step['done'] ? 'on' : '' }}"></i>@endforeach
                </div>
                <div class="fs12-5 c-2 lh15 mb10">Personalised shift recommendations start once your profile has enough information to match against.</div>
                <a class="btn btn-sm btn-primary btn-block" href="{{ $incomplete->first()['url'] }}">
                    {{ $incomplete->first()['label'] }}<x-ic name="arrow" />
                </a>
            </div>
        @endif

        @if($nextBooking)
            @php($att = $nextBooking->attendance)
            <div class="wcard" style="border-color:var(--teal-100);background:linear-gradient(180deg,#F3FAF9,#fff)">
                <div class="f ac jb mb8">
                    <span class="fs11 fw7 c-teal" style="letter-spacing:.07em">NEXT CONFIRMED SHIFT</span>
                    <span class="badge {{ $nextBooking->status->badge() }}"><span class="dot"></span>{{ $nextBooking->status->label() }}</span>
                </div>
                <div class="fs15 fw65">{{ $nextBooking->staffingRequest->title }}</div>
                <div class="fs12-5 c-2 mt2">{{ $nextBooking->employer->name }} &middot; {{ $nextBooking->staffingRequest->area ?: $nextBooking->staffingRequest->location->name }}</div>
                <div class="f g6 mt10">
                    <span class="mini-tag"><x-ic name="cal" />{{ $nextBooking->scheduled_start->isToday() ? 'Today' : $nextBooking->scheduled_start->format('D j M') }}</span>
                    <span class="mini-tag"><x-ic name="clock" />{{ $nextBooking->scheduled_start->format('H:i') }}–{{ $nextBooking->scheduled_end->format('H:i') }}</span>
                </div>
                <div class="f ac jb mt12 g10" style="padding-top:11px;border-top:1px solid var(--line-2)">
                    <x-pay :amount="$nextBooking->pay_amount" :basis="$nextBooking->pay_basis" class="fs15 fw75" />
                    @if($att && $att->status === \App\Enums\AttendanceStatus::Scheduled)
                        <a class="btn btn-sm btn-primary" href="{{ route('worker.booking.show', $nextBooking) }}"><x-ic name="clock" />Check In</a>
                    @elseif($att && $att->status === \App\Enums\AttendanceStatus::CheckedIn)
                        <a class="btn btn-sm btn-primary" href="{{ route('worker.booking.show', $nextBooking) }}"><x-ic name="clock" />Check Out</a>
                    @else
                        <a class="btn btn-sm btn-outline" href="{{ route('worker.booking.show', $nextBooking) }}">View shift</a>
                    @endif
                </div>
            </div>
        @endif

        <div class="w-quick" style="gap:7px">
            <a href="{{ route('worker.recommended') }}"><span class="qi"><x-ic name="target" /></span><span class="ql">Recommended</span></a>
            <a href="{{ route('public.search', ['location' => $profile->location?->slug]) }}"><span class="qi"><x-ic name="pin" /></span><span class="ql">Nearby work</span></a>
            <a href="{{ route('worker.applications') }}">@if($counts['applications_open'])<span class="nb">{{ $counts['applications_open'] }}</span>@endif<span class="qi"><x-ic name="inbox" /></span><span class="ql">Applications</span></a>
            <a href="{{ route('worker.schedule') }}"><span class="qi"><x-ic name="cal" /></span><span class="ql">Confirmed</span></a>
            <a href="{{ route('worker.earnings') }}"><span class="qi"><x-ic name="wallet" /></span><span class="ql">Earnings</span></a>
            <a href="{{ route('worker.messages.index') }}">@if($counts['unread_messages'])<span class="nb">{{ $counts['unread_messages'] }}</span>@endif<span class="qi"><x-ic name="msg" /></span><span class="ql">Messages</span></a>
            <a href="{{ route('worker.documents.index') }}"><span class="qi"><x-ic name="filetext" /></span><span class="ql">Documents</span></a>
            <a href="{{ route('worker.ratings.index') }}"><span class="qi"><x-ic name="star" /></span><span class="ql">Ratings</span></a>
        </div>

        @if($recommendations->isNotEmpty())
            <div>
                <div class="w-sec-t mb8"><h3>Recommended for you</h3><a href="{{ route('worker.recommended') }}">See all</a></div>
                @foreach($recommendations as $score)
                    @php($shift = $score->staffingRequest)
                    <div class="shift-card">
                        <div class="f as jb g10">
                            <div class="fl1">
                                <h4>{{ $shift->title }}</h4>
                                <div class="sc-co">{{ $shift->employer->name }} &middot; {{ $shift->area ?: $shift->location->name }}</div>
                            </div>
                            <span class="matchpill"><x-ic name="target" />{{ $score->percentage() }}%</span>
                        </div>
                        <div class="sc-meta">
                            <span class="mini-tag"><x-ic name="cal" />{{ $shift->work_date->format('D j M') }}</span>
                            <span class="mini-tag"><x-ic name="clock" />{{ $shift->timeRange() }}</span>
                            <span class="mini-tag"><x-ic name="briefcase" />{{ $shift->workType->name }}</span>
                        </div>
                        <div class="sc-foot">
                            <span class="sc-pay tzs">{{ \App\Support\Money::amount($shift->pay_amount) }} <span class="basis">{{ $shift->pay_basis->suffix() }}</span></span>
                            <a class="btn btn-sm btn-outline" href="{{ route('worker.shift.show', $shift) }}">View Shift</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif($profile->isMatchReady())
            <div class="wcard">
                <div class="empty" style="padding:20px 8px">
                    <span class="ei"><x-ic name="target" /></span>
                    <h4 style="font-size:14px">No matches right now</h4>
                    <p style="font-size:12.5px">No published shift currently reaches your match threshold. Widening your availability or travel distance usually helps.</p>
                    <a class="btn btn-sm btn-outline mt12" href="{{ route('worker.availability.index') }}">Update availability</a>
                </div>
            </div>
        @endif

        @if($nearby->isNotEmpty())
            <div class="wcard p0">
                <div class="f ac jb p14" style="padding-bottom:11px">
                    <h3 style="font-size:14px">Nearby work</h3>
                    <a class="fs12-5 fw6 c-teal" href="{{ route('public.search', ['location' => $profile->location?->slug]) }}">See all</a>
                </div>
                @foreach($nearby as $shift)
                    <a class="w-listrow" href="{{ route('worker.shift.show', $shift) }}" @if($loop->first) style="border-top:1px solid var(--line-2)" @endif>
                        <span class="ci"><x-ic :name="$shift->category->icon" /></span>
                        <div class="lr-m">
                            <div class="lr-t">{{ $shift->title }}</div>
                            <div class="lr-s">{{ $shift->area ?: $shift->location->name }} &middot; {{ $shift->work_date->format('D j M') }}</div>
                        </div>
                        <div class="lr-r">
                            <div class="fs13 fw7 tzs">{{ \App\Support\Money::amount($shift->pay_amount) }}</div>
                            <div class="fs11 c-3">{{ $shift->pay_basis->suffix() }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="wcard" style="padding:12px">
            <div class="fs12-5 fw65 mb8">This week</div>
            <div class="f ac jb fs12 c-2" style="padding:4px 0"><span>Shifts confirmed</span><span class="fw7 c-1">{{ $week['shifts_confirmed'] }}</span></div>
            <div class="f ac jb fs12 c-2" style="padding:4px 0"><span>Hours completed</span><span class="fw7 c-1">{{ \App\Support\Money::hours($week['hours_completed']) }}</span></div>
            <div class="f ac jb fs12 c-2" style="padding:4px 0"><span>Awaiting approval</span>
                <span class="fw7 {{ $week['awaiting_approval'] ? 'c-warn' : 'c-1' }}">{{ $week['awaiting_approval'] }} {{ Str::plural('shift', $week['awaiting_approval']) }}</span>
            </div>
            <div class="f ac jb fs12 c-2" style="padding:4px 0;border-top:1px solid var(--line-2);margin-top:6px;padding-top:9px">
                <span>Tracked this month</span>
                <span class="fw7 c-1 tzs">{{ \App\Support\Money::amount($earnings['tracked_this_month']) }}</span>
            </div>
        </div>

    </div>
</x-layouts.worker>
