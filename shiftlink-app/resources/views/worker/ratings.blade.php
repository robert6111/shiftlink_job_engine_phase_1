@php
    $distribution = collect(range(5, 1))->mapWithKeys(fn ($n) => [
        $n => $received->getCollection()->where('score', $n)->count(),
    ]);
    $totalReceived = max(1, $received->total());
@endphp
<x-layouts.worker title="Ratings &amp; Feedback" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:12px}
            .scroll > *{flex:none}
            .bigrate{text-align:center;padding:6px 0 4px}
            .bigrate .v{font-size:40px;font-weight:750;letter-spacing:-.035em;line-height:1.05}
            .rvw{padding:12px 0;border-bottom:1px solid var(--line-2)}
            .rvw:last-child{border-bottom:0}
            .rvw .rt{font-size:13px;font-weight:650}
            .rvw .rb{font-size:12.5px;color:var(--ink-2);margin-top:5px;line-height:1.5}
            .rvw .rm{font-size:11px;color:var(--ink-4);margin-top:5px}
            .dist{display:grid;grid-template-columns:14px 1fr 26px;align-items:center;gap:9px;font-size:11px;color:var(--ink-3);padding:2px 0}
        </style>
    @endpush

    <x-worker.topbar title="Ratings &amp; feedback" :back="route('worker.account')" />

    <div class="scroll">

        <div class="wcard">
            <div class="bigrate">
                <div class="v">{{ $profile->rating_count ? number_format((float) $profile->rating_average, 1) : '—' }}</div>
                <div class="mt6 f jc"><x-stars :value="(float) ($profile->rating_average ?? 0)" size="18px" /></div>
                <div class="fs12-5 c-3 mt6">
                    {{ $profile->rating_count
                        ? 'Based on '.$profile->rating_count.' employer '.Str::plural('rating', $profile->rating_count)
                        : 'No employer ratings yet' }}
                </div>
            </div>
            @if($profile->rating_count)
                <div class="mt12" style="padding-top:12px;border-top:1px solid var(--line-2)">
                    @foreach($distribution as $score => $count)
                        <div class="dist">
                            <span>{{ $score }}</span>
                            <span class="meter gold"><i style="width:{{ round(($count / $totalReceived) * 100) }}%"></i></span>
                            <span class="t-r">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($awaiting->isNotEmpty())
            <div class="wcard" style="border-color:var(--gold-100);background:linear-gradient(180deg,#FFFDF7,#fff)">
                <div class="f ac jb mb10">
                    <span class="fs13 fw7">Rate your employer</span>
                    <span class="badge b-gold">{{ $awaiting->count() }} pending</span>
                </div>
                @foreach($awaiting as $booking)
                    <div class="f ac g11 {{ $loop->first ? '' : 'mt12' }}" style="gap:11px">
                        <span class="av av-sq av-{{ ($booking->employer_id % 4) + 1 }}">{{ $booking->employer->initials() }}</span>
                        <div class="fl1">
                            <div class="fs13-5 fw65">{{ $booking->employer->name }}</div>
                            <div class="c-3 mt2" style="font-size:11.5px">{{ $booking->staffingRequest->title }} &middot; Completed {{ $booking->scheduled_start->format('D j M') }}</div>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block mt12" type="button" data-open="rate-{{ $booking->id }}"><x-ic name="star" />Rate Employer</button>
                @endforeach
            </div>
        @endif

        <div class="wcard p0">
            <div class="p14" style="padding-bottom:2px"><h3 style="font-size:14px">Feedback received</h3></div>
            <div style="padding:0 14px 12px">
                @forelse($received as $rating)
                    <div class="rvw">
                        <div class="f ac jb g8">
                            <span class="rt">{{ $rating->employer->name }}</span>
                            <x-stars :value="$rating->score" size="14px" />
                        </div>
                        @if($rating->comment)
                            <div class="rb">{{ $rating->comment }}</div>
                        @endif
                        <div class="rm">
                            {{ $rating->booking->staffingRequest->title }} &middot; {{ $rating->created_at->format('j M Y') }}
                            @if($rating->would_work_again) &middot; would book again @endif
                        </div>
                    </div>
                @empty
                    <div class="empty" style="padding:26px 8px">
                        <span class="ei"><x-ic name="star" /></span>
                        <h4 style="font-size:14px">No feedback yet</h4>
                        <p style="font-size:12.5px">Employers can rate you once a shift is completed and the attendance approved.</p>
                    </div>
                @endforelse
            </div>
        </div>

        @if($given->isNotEmpty())
            <div class="wcard p0">
                <div class="p14" style="padding-bottom:2px"><h3 style="font-size:14px">Ratings you gave</h3></div>
                <div style="padding:0 14px 12px">
                    @foreach($given as $rating)
                        <div class="rvw">
                            <div class="f ac jb g8">
                                <span class="rt">{{ $rating->employer->name }}</span>
                                <x-stars :value="$rating->score" size="14px" />
                            </div>
                            @if($rating->comment)<div class="rb">{{ $rating->comment }}</div>@endif
                            <div class="rm">{{ $rating->created_at->format('j M Y') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($received->hasPages())
            <div>{{ $received->onEachSide(0)->links('pagination.portal', ['unit' => 'ratings']) }}</div>
        @endif

        <div class="f g9" style="gap:9px;padding:0 2px">
            <span style="color:var(--ink-3);display:flex;flex:none;margin-top:1px"><x-ic name="info" w="14" /></span>
            <p class="c-3 lh15" style="font-size:11.5px">Ratings are mutual and only ever attached to a completed booking. Your rating is one of the six matching factors, worth {{ config('shiftlink.matching.weights.rating') }} points.</p>
        </div>

    </div>

    @push('sheets')
        @foreach($awaiting as $booking)
            <x-worker.sheet id="rate-{{ $booking->id }}" title="Rate {{ $booking->employer->name }}"
                sub="{{ $booking->staffingRequest->title }} · Completed {{ $booking->scheduled_start->format('D j F Y') }}">
                <form method="POST" action="{{ route('worker.ratings.store', $booking) }}">
                    @csrf
                    <div class="t-c mb16" style="padding:6px 0 14px;border-bottom:1px solid var(--line-2)">
                        <div class="fs12-5 c-2 mb12">How was your experience working this shift?</div>
                        <x-star-input name="score" label="Overall rating" required />
                    </div>

                    <div class="mb14">
                        <div class="f ac jb" style="padding:10px 0;border-bottom:1px solid var(--line-2)">
                            <span class="fs13 fw6 fl1">Clear instructions on the day</span>
                            <x-star-input name="communication" size="mini" label="Instructions" />
                        </div>
                        <div class="f ac jb" style="padding:10px 0">
                            <span class="fs13 fw6 fl1">Treated fairly by the team</span>
                            <x-star-input name="professionalism" size="mini" label="Fair treatment" />
                        </div>
                    </div>

                    <div class="field mb14">
                        <label class="label" for="comment-{{ $booking->id }}">Add a comment <span class="c-3 fw5">(optional)</span></label>
                        <textarea class="textarea" id="comment-{{ $booking->id }}" name="comment" style="min-height:64px" maxlength="1000"></textarea>
                    </div>

                    <label class="check mb14">
                        <input type="checkbox" name="would_work_again" value="1" style="width:16px;height:16px" checked>
                        <span class="fs12-5">I would work for this employer again</span>
                    </label>

                    <button class="btn btn-primary btn-block btn-lg" type="submit">Submit Rating</button>
                    <p class="fs11 c-3 t-c mt10 lh15">Ratings are mutual and only possible after a completed booking. {{ $booking->employer->name }} can also rate you for this shift.</p>
                </form>
            </x-worker.sheet>
        @endforeach
    @endpush
</x-layouts.worker>
