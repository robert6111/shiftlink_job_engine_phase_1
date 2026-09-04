@php
    $groupLabels = [
        'platform' => ['Platform', 'How ShiftLink TZ identifies itself and where people reach support.'],
        'work' => ['Work and moderation', 'The rules that decide what may be published on the platform.'],
        'pay' => ['Pay', 'How pay is recorded. A pay amount is never stored without a basis.'],
        'matching' => ['Matching', 'Thresholds applied on top of the fixed matching weights.'],
        'security' => ['Security', 'Sign-in and session limits.'],
    ];
@endphp
<x-layouts.admin title="Platform Settings" active="settings"
    :crumbs="['Admin Portal', 'Settings']" search="Search settings">

    <div class="page-head">
        <div>
            <h1>Platform settings</h1>
            <p class="psub">Application settings held in the database. Environment values, database credentials, API keys and secret tokens are never read or displayed on this screen.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="cols" style="grid-template-columns:1fr 340px">

            <div class="fc g16">

                @foreach($groups as $group => $settings)
                    @php([$groupTitle, $groupNote] = $groupLabels[$group] ?? [ucfirst($group), null])
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h3>{{ $groupTitle }}</h3>
                                @if($groupNote)<div class="fs12-5 c-3 mt2">{{ $groupNote }}</div>@endif
                            </div>
                        </div>
                        <div class="card-body">
                            @foreach($settings as $setting)
                                <div class="field">
                                    @if($setting->type === 'boolean')
                                        <label class="check">
                                            <input type="checkbox" name="settings[{{ $setting->key }}]" value="1"
                                                   @checked($setting->typedValue()) @disabled(! $setting->is_editable)>
                                            <span>
                                                <span class="fw65" style="color:var(--ink)">{{ $setting->label }}</span>
                                                @if($setting->description)<span class="hint" style="display:block;margin-top:3px">{{ $setting->description }}</span>@endif
                                            </span>
                                        </label>
                                    @else
                                        <label class="label" for="s-{{ $setting->id }}">
                                            {{ $setting->label }}
                                            @unless($setting->is_editable)<span class="badge b-neutral">Fixed</span>@endunless
                                        </label>
                                        <input class="input @error('settings.'.$setting->key) is-error @enderror"
                                               id="s-{{ $setting->id }}"
                                               name="settings[{{ $setting->key }}]"
                                               type="{{ $setting->type === 'integer' ? 'number' : 'text' }}"
                                               value="{{ old('settings.'.$setting->key, $setting->value) }}"
                                               @readonly(! $setting->is_editable)>
                                        @error('settings.'.$setting->key)<span class="err-msg">{{ $message }}</span>@enderror
                                        @if($setting->description)<span class="hint">{{ $setting->description }}</span>@endif
                                    @endif

                                    @unless($setting->is_editable)
                                        <span class="hint"><x-ic name="lock" /> Fixed for Phase 1. Changing it is a scoped change request, not a setting.</span>
                                    @endunless
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="card">
                    <div class="card-head">
                        <h3>Matching weights</h3>
                        <span class="badge b-neutral">Read only</span>
                    </div>
                    <div class="card-body">
                        <div class="match-break">
                            @foreach($weights as $key => $weight)
                                <div class="mb-row">
                                    <span class="ml">{{ ucfirst($key) }}</span>
                                    <span class="meter"><i style="width:{{ $weight }}%"></i></span>
                                    <span class="mv">{{ $weight }}%</span>
                                </div>
                            @endforeach
                            <div class="mb-total"><span>Total</span><span></span><span class="mv">{{ array_sum($weights) }}%</span></div>
                        </div>
                        <div class="alert a-info mt14"><x-ic name="lock" />
                            <div class="fs12-5 lh15">
                                These weights were approved as part of Phase 1. Changing one would change every score already shown to an employer, so they are not editable here.
                                <a href="{{ route('admin.matching.rules') }}">See how each factor is scored</a>.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <h3>Work types</h3>
                        <span class="badge b-neutral">Read only</span>
                    </div>
                    <div class="card-body">
                        <div class="f wrapf g7 mb12">
                            @foreach($workTypes as $type)
                                <span class="chip sel">{{ $type->name }}</span>
                            @endforeach
                        </div>
                        <div class="alert a-neutral"><x-ic name="ban" />
                            <div class="fs12-5 lh15">
                                These {{ $workTypes->count() }} work types are the whole of ShiftLink TZ. Permanent employment, full-time permanent roles and permanent recruitment are out of scope and cannot be added here.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <h3>Pay bases</h3>
                        <span class="badge b-neutral">Read only</span>
                    </div>
                    <div class="card-body">
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Basis</th><th>Shown as</th><th>How the shift value is worked out</th></tr></thead>
                                <tbody>
                                    @foreach(\App\Enums\PayBasis::cases() as $basis)
                                        <tr>
                                            <td class="strong" style="color:var(--ink)">{{ $basis->label() }}</td>
                                            <td class="tzs">{{ \App\Support\Money::rate(10000, $basis) }}</td>
                                            <td class="c-2">{{ $basis->explanation() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="alert a-warn mt14"><x-ic name="wallet" />
                            <div class="fs12-5 lh15">
                                A pay amount is never displayed without its basis, and the platform never converts silently between bases. A per-shift amount is the amount agreed for the shift, whatever hours it runs to.
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="fc g16">

                <div class="card">
                    <div class="card-head"><h3>Saving</h3></div>
                    <div class="card-body">
                        <p class="fs12-5 c-2 lh15">Every change is written to the audit log with the previous and new value, and the administrator who made it.</p>
                        <button class="btn btn-primary btn-block mt12" type="submit"><x-ic name="check" />Save settings</button>
                        <a class="btn btn-outline btn-block mt8" href="{{ route('admin.settings.edit') }}">Discard changes</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head"><h3>Delivery channels</h3></div>
                    <div class="card-body">
                        @foreach($channels as $key => $channel)
                            <div class="f ac jb g10" style="padding:7px 0;border-bottom:1px solid var(--line-2)">
                                <span class="fs13">{{ $channel['label'] }}</span>
                                <span class="badge {{ $channel['available'] ? 'b-ok' : 'b-neutral' }}">{{ $channel['available'] ? 'Available' : 'Not configured' }}</span>
                            </div>
                        @endforeach
                        <a class="btn btn-outline btn-block mt12" href="{{ route('admin.notification-events.index') }}">
                            <x-ic name="bell" />Notification events
                        </a>
                    </div>
                </div>

                <div class="alert a-err"><x-ic name="shield" />
                    <div class="fs12-5 lh15">
                        <b>Secrets are not managed here.</b> Mail credentials, gateway keys, the application key and database passwords live in environment variables and are never shown in the interface.
                    </div>
                </div>

            </div>
        </div>
    </form>
</x-layouts.admin>
