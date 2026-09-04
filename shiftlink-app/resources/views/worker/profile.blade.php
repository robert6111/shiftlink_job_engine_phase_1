@php
    $next = collect($onboarding)->firstWhere('key', 'skills');
@endphp
<x-layouts.worker title="Profile Setup" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .w-topbar{background:#fff}
            .scroll{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:14px}
            .scroll > *{flex:none}
            .phonefield{display:grid;grid-template-columns:82px 1fr;gap:8px}
            .avup{display:flex;align-items:center;gap:14px}
            .avup .ph2{width:62px;height:62px;border-radius:50%;background:var(--navy-050);color:var(--navy-600);display:flex;align-items:center;justify-content:center;flex:none;border:1.5px dashed var(--line);font-size:20px;font-weight:700}
        </style>
    @endpush

    <x-worker.topbar title="Profile setup" :back="route('worker.account')" :steps="$onboarding" :current="0"
        right='<span class="fs12-5 fw6 c-3">Step 1 of 4</span>' />

    <form method="POST" action="{{ route('worker.profile.update') }}" style="display:contents">
        @csrf
        @method('PUT')

        <div class="scroll">

            @if($errors->any())
                <div class="alert a-err"><x-ic name="xc" />
                    <div><span class="at">Check the highlighted fields</span>{{ $errors->count() }} {{ Str::plural('field needs', $errors->count()) }} your attention.</div>
                </div>
            @endif

            <div class="wcard">
                <div class="avup">
                    <span class="ph2">{{ $user->initials() }}</span>
                    <div class="fl1">
                        <div class="fs13-5 fw65">Profile photo</div>
                        <p class="fs12 c-3 mt2 lh15">Your initials are shown to employers until a photo is added. Photo upload is not part of Phase 1.</p>
                    </div>
                </div>
            </div>

            <div class="wcard">
                <div class="fs11 fw7 c-3 mb12" style="letter-spacing:.06em">PERSONAL DETAILS</div>
                <div class="fc g14">
                    <div class="field">
                        <label class="label" for="name">Full name <span class="req">*</span></label>
                        <input class="input @error('name') is-error @enderror" type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                        <x-field-error name="name" />
                    </div>
                    <div class="field">
                        <span class="label">Phone number</span>
                        <div class="phonefield">
                            <span class="select" aria-hidden="true">+255</span>
                            <span class="input">{{ ltrim(\App\Support\Phone::format($user->phone), '+255 ') }}</span>
                        </div>
                        <span class="hint">
                            @if($user->phone_verified_at)
                                Verified <x-ic name="checkc" w="12" style="display:inline-block;vertical-align:-2px;color:var(--ok-fg)" />
                            @else
                                Not verified yet.
                            @endif
                            Change your number in <a class="c-teal fw6" href="{{ route('worker.account') }}">Account</a>.
                        </span>
                    </div>
                    <div class="field">
                        <label class="label" for="email">Email address</label>
                        <input class="input @error('email') is-error @enderror" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" placeholder="Optional">
                        <x-field-error name="email" />
                    </div>
                    <div class="field">
                        <label class="label" for="date_of_birth">Date of birth</label>
                        <input class="input @error('date_of_birth') is-error @enderror" type="date" id="date_of_birth" name="date_of_birth"
                               value="{{ old('date_of_birth', $profile->date_of_birth?->toDateString()) }}" max="{{ now()->subYears(16)->toDateString() }}">
                        <x-field-error name="date_of_birth" />
                    </div>
                    <div class="field">
                        <label class="label" for="gender">Gender</label>
                        <select class="select" id="gender" name="gender">
                            <option value="">Prefer not to say</option>
                            @foreach(['female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'prefer_not_to_say' => 'Prefer not to say'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('gender', $profile->gender) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="headline">Headline</label>
                        <input class="input" type="text" id="headline" name="headline" value="{{ old('headline', $profile->headline) }}"
                               placeholder="e.g. Event crew and hospitality" maxlength="190">
                        <span class="hint">One line employers see at the top of your profile.</span>
                    </div>
                </div>
            </div>

            <div class="wcard">
                <div class="fs11 fw7 c-3 mb12" style="letter-spacing:.06em">LOCATION &amp; TRAVEL</div>
                <div class="fc g14">
                    <div class="field">
                        <label class="label" for="location_id">City <span class="req">*</span></label>
                        <select class="select @error('location_id') is-error @enderror" id="location_id" name="location_id" required>
                            <option value="">Choose your city</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" @selected(old('location_id', $profile->location_id) == $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="location_id" />
                    </div>
                    <div class="field">
                        <label class="label" for="area">Area / ward</label>
                        <input class="input" type="text" id="area" name="area" value="{{ old('area', $profile->area) }}" placeholder="e.g. Mikocheni">
                    </div>
                    <div class="field">
                        <label class="label" for="max_travel_km">How far can you travel for a shift? <span class="req">*</span></label>
                        <select class="select @error('max_travel_km') is-error @enderror" id="max_travel_km" name="max_travel_km" required>
                            @foreach([5, 10, 15, 20, 30, 50, 100] as $km)
                                <option value="{{ $km }}" @selected((int) old('max_travel_km', $profile->max_travel_km) === $km)>Up to {{ $km }} km</option>
                            @endforeach
                        </select>
                        <span class="hint">Used to match you with work near you. You can change this any time.</span>
                        <x-field-error name="max_travel_km" />
                    </div>
                    <div class="field">
                        <label class="label" for="bio">About you</label>
                        <textarea class="textarea" id="bio" name="bio" style="min-height:72px" maxlength="1500"
                                  placeholder="A short note about the work you do best.">{{ old('bio', $profile->bio) }}</textarea>
                    </div>
                </div>
            </div>

        </div>

        <x-worker.footer-action>
            <button class="btn btn-primary btn-block btn-lg" type="submit">Save &amp; Continue</button>
        </x-worker.footer-action>
    </form>
</x-layouts.worker>
