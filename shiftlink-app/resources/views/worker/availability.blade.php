@php
    $openDays = $calendar->where('available', true)->where('past', false)->count();
    $weeks = $calendar->chunk(7);
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
@endphp
<x-layouts.worker title="Availability" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:13px}
            .scroll > *{flex:none}
            .blk{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--line-2)}
            .blk:last-child{border-bottom:0}
            .blk .bi{width:32px;height:32px;border-radius:var(--r-sm);background:#F2F5F9;color:var(--ink-2);display:flex;align-items:center;justify-content:center;flex:none}
            .blk .bi svg{width:15px;height:15px}
            .legend{display:flex;gap:14px;flex-wrap:wrap}
            .lg{display:flex;align-items:center;gap:6px;font-size:11px;color:var(--ink-3)}
            .lg i{width:11px;height:11px;border-radius:3px;display:block;font-style:normal;flex:none}
            .pick{display:none}
            .pick + .chip{cursor:pointer;user-select:none}
            .pick:checked + .chip{background:var(--teal-050);border-color:var(--teal-500);color:var(--teal-700);font-weight:650}
        </style>
    @endpush

    <x-worker.topbar title="Availability" :back="route('worker.documents.index')" :steps="$onboarding" :current="3"
        right='<span class="badge b-teal">{{ $openDays }} days open</span>' />

    <div class="scroll">

        @if($errors->any())
            <div class="alert a-err"><x-ic name="xc" /><div>{{ $errors->first() }}</div></div>
        @endif

        <div class="wcard">
            <div class="f ac jb mb12">
                <span class="fs14 fw7">{{ $calendar->first()['date']->format('F Y') }}</span>
                <span class="fs12 c-3">Next four weeks</span>
            </div>
            <div class="w-cal">
                <div class="dh">M</div><div class="dh">T</div><div class="dh">W</div><div class="dh">T</div><div class="dh">F</div><div class="dh">S</div><div class="dh">S</div>
                @foreach($calendar as $day)
                    <div class="dc {{ $day['past'] ? 'off' : ($day['available'] ? ($day['specific'] ? 'sel' : 'part') : '') }}"
                         title="{{ $day['date']->format('l j F') }}{{ $day['available'] ? ' — available' : '' }}">
                        {{ $day['date']->format('j') }}
                    </div>
                @endforeach
            </div>
            <div class="legend mt12">
                <span class="lg"><i style="background:var(--teal-600)"></i>Specific date opened</span>
                <span class="lg"><i style="background:var(--teal-050);border:1px solid var(--teal-100)"></i>Covered by a weekly pattern</span>
                <span class="lg"><i style="background:#F2F5F9;border:1px solid var(--line)"></i>Not available</span>
            </div>
        </div>

        <div class="wcard">
            <div class="fs11 fw7 c-3 mb10" style="letter-spacing:.06em">WEEKLY PATTERN</div>

            @forelse($recurring as $block)
                <div class="blk">
                    <span class="bi"><x-ic name="cal" /></span>
                    <div class="fl1">
                        <div class="fs13 fw6">{{ $block->dayName() }}</div>
                        <div class="fs11 c-3" style="font-size:11.5px">{{ $block->timeRange() }}</div>
                    </div>
                    <form method="POST" action="{{ route('worker.availability.destroy', $block) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-icon" type="submit" style="width:28px;height:28px" aria-label="Remove {{ $block->dayName() }} {{ $block->timeRange() }}"><x-ic name="trash" w="13" /></button>
                    </form>
                </div>
            @empty
                <p class="fs12-5 c-3 lh15">No weekly pattern set yet. Add the days and times you can usually work.</p>
            @endforelse

            <form method="POST" action="{{ route('worker.availability.store') }}" class="mt14" style="padding-top:12px;border-top:1px solid var(--line-2)">
                @csrf
                <input type="hidden" name="kind" value="recurring">
                <div class="fs12-5 fw65 mb8">Add a weekly block</div>
                <div class="f wrapf g7 mb12" style="gap:7px">
                    @foreach([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'] as $value => $label)
                        <label>
                            <input class="pick" type="checkbox" name="days[]" value="{{ $value }}">
                            <span class="chip">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="grid-2" style="gap:10px">
                    <div class="field">
                        <label class="label" for="r-start">From</label>
                        <input class="input" type="time" id="r-start" name="start_time" value="08:00" required>
                    </div>
                    <div class="field">
                        <label class="label" for="r-end">To</label>
                        <input class="input" type="time" id="r-end" name="end_time" value="18:00" required>
                    </div>
                </div>
                <button class="btn btn-outline btn-block mt12" type="submit"><x-ic name="plus" />Add weekly block</button>
            </form>

            <p class="hint mt10">Availability is one of the six matching factors ({{ config('shiftlink.matching.weights.availability') }} points). You are never matched to a shift outside the times you have opened.</p>
        </div>

        <div class="wcard">
            <div class="fs11 fw7 c-3 mb10" style="letter-spacing:.06em">SPECIFIC DATES</div>

            @forelse($dates as $block)
                <div class="blk">
                    <span class="bi"><x-ic name="sun" /></span>
                    <div class="fl1">
                        <div class="fs13 fw6">{{ $block->available_on->format('l j F') }}</div>
                        <div class="fs11 c-3" style="font-size:11.5px">{{ $block->timeRange() }}</div>
                    </div>
                    <form method="POST" action="{{ route('worker.availability.destroy', $block) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-icon" type="submit" style="width:28px;height:28px" aria-label="Remove {{ $block->available_on->format('j F') }}"><x-ic name="trash" w="13" /></button>
                    </form>
                </div>
            @empty
                <p class="fs12-5 c-3 lh15">No extra dates opened. Add a one-off date when you can work outside your usual pattern.</p>
            @endforelse

            <form method="POST" action="{{ route('worker.availability.store') }}" class="mt14" style="padding-top:12px;border-top:1px solid var(--line-2)">
                @csrf
                <input type="hidden" name="kind" value="date">
                <div class="fs12-5 fw65 mb8">Add a specific date</div>
                <div class="field mb10">
                    <label class="label" for="d-date">Date</label>
                    <input class="input" type="date" id="d-date" name="available_on" min="{{ now()->toDateString() }}" required>
                </div>
                <div class="grid-2" style="gap:10px">
                    <div class="field">
                        <label class="label" for="d-start">From</label>
                        <input class="input" type="time" id="d-start" name="start_time" value="08:00" required>
                    </div>
                    <div class="field">
                        <label class="label" for="d-end">To</label>
                        <input class="input" type="time" id="d-end" name="end_time" value="18:00" required>
                    </div>
                </div>
                <button class="btn btn-outline btn-block mt12" type="submit"><x-ic name="plus" />Add date</button>
            </form>
        </div>

    </div>

    <x-worker.footer-action>
        <a class="btn btn-primary btn-block btn-lg" href="{{ route('worker.recommended') }}">
            <x-ic name="target" />See my recommended shifts
        </a>
    </x-worker.footer-action>
</x-layouts.worker>
