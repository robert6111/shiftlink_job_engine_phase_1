<x-layouts.auth title="Company Registration">
    @push('head')
        <style>
            body{background:#F4F6FA}
            .rtop{height:62px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;padding:0 32px;gap:16px}
            .rwrap{max-width:1080px;margin:0 auto;padding:28px 32px 48px}
            .rgrid{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:24px;align-items:start}
            .stepbar{display:flex;align-items:center;gap:0;margin-bottom:22px}
            .sb{display:flex;align-items:center;gap:10px;flex:1}
            .sb .n{width:28px;height:28px;border-radius:50%;background:#fff;border:1px solid var(--line);color:var(--ink-3);font-size:12.5px;font-weight:700;display:flex;align-items:center;justify-content:center;flex:none}
            .sb.on .n{background:var(--teal-600);border-color:var(--teal-600);color:#fff}
            .sb.done .n{background:var(--ok-bg);border-color:var(--ok-bd);color:var(--ok-fg)}
            .sb .t{font-size:12.5px;font-weight:650;color:var(--ink-3)}
            .sb.on .t{color:var(--navy-800)}
            .sb .line{flex:1;height:1px;background:var(--line);margin:0 12px}
            .fsec{padding:20px 22px;border-bottom:1px solid var(--line-2)}
            .fsec:last-child{border-bottom:0}
            .fsec h3{font-size:14.5px;font-weight:650}
            .fsec .fs-sub{font-size:12.5px;color:var(--ink-3);margin-top:3px;margin-bottom:16px}
            .nxt{display:flex;gap:10px;padding:10px 0;font-size:13px;color:var(--ink-2);align-items:flex-start;line-height:1.5}
            .nxt svg{width:15px;height:15px;flex:none;margin-top:2px}
            @media (max-width:1000px){.rgrid{grid-template-columns:1fr}.rwrap{padding:20px 16px 40px}.rtop{padding:0 16px}.stepbar{display:none}}
            @media (max-width:700px){.grid-2,.grid-3{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="rtop">
        <a class="logo" href="{{ route('public.home') }}"><span class="mk"><x-ic name="link" /></span><span class="tx">ShiftLink<em> TZ</em></span></a>
        <span class="badge b-neutral">Employer Portal</span>
        <div style="flex:1"></div>
        <span class="fs13 c-3">Already registered?</span>
        <a class="btn btn-sm btn-outline" href="{{ route('auth.login', ['role' => 'employer', 'mode' => 'email']) }}">Log In</a>
    </div>

    <div class="rwrap">
        <div class="mb20">
            <h1 style="font-size:24px;letter-spacing:-.026em">Register your company</h1>
            <p class="fs14 c-2 mt6">Create your ShiftLink TZ employer account. Your company is reviewed by our team before you can publish staffing requests.</p>
        </div>

        <div class="stepbar">
            <div class="sb on"><span class="n">1</span><span class="t">Company details</span><span class="line"></span></div>
            <div class="sb"><span class="n">2</span><span class="t">Contact person</span><span class="line"></span></div>
            <div class="sb"><span class="n">3</span><span class="t">Business documents</span><span class="line"></span></div>
            <div class="sb" style="flex:none"><span class="n">4</span><span class="t">ShiftLink review</span></div>
        </div>

        @if($errors->any())
            <div class="alert a-err mb16"><x-ic name="xc" />
                <div>
                    <span class="at">{{ $errors->count() }} {{ Str::plural('field', $errors->count()) }} need attention</span>
                    Correct the highlighted fields below and submit again. Everything you entered has been kept.
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('auth.register.employer.store') }}">
            @csrf
            <div class="rgrid">

                <div class="card">
                    <div class="fsec">
                        <h3>Company information</h3>
                        <p class="fs-sub">This is how your company appears to workers on staffing requests. Fields marked <span class="req">*</span> are required.</p>
                        <div class="fc g16">
                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="company_name">Registered company name <span class="req">*</span></label>
                                    <input class="input @error('company_name') is-error @enderror" type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required>
                                    <x-field-error name="company_name" />
                                </div>
                                <div class="field">
                                    <label class="label" for="trading_name">Trading name</label>
                                    <input class="input @error('trading_name') is-error @enderror" type="text" id="trading_name" name="trading_name" value="{{ old('trading_name') }}" placeholder="If different from registered name">
                                    <x-field-error name="trading_name" />
                                </div>
                            </div>
                            <div class="grid-3">
                                <div class="field">
                                    <label class="label" for="work_category_id">Industry <span class="req">*</span></label>
                                    <select class="select @error('work_category_id') is-error @enderror" id="work_category_id" name="work_category_id" required>
                                        <option value="">Select industry</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" @selected(old('work_category_id') == $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-field-error name="work_category_id" />
                                </div>
                                <div class="field">
                                    <label class="label" for="company_size">Company size</label>
                                    <select class="select" id="company_size" name="company_size">
                                        <option value="">Select size</option>
                                        @foreach(['1 – 10 employees', '11 – 50 employees', '51 – 200 employees', '201 – 500 employees', 'More than 500 employees'] as $size)
                                            <option value="{{ $size }}" @selected(old('company_size') === $size)>{{ $size }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label" for="established_year">Year established</label>
                                    <input class="input @error('established_year') is-error @enderror" type="number" id="established_year" name="established_year"
                                           value="{{ old('established_year') }}" min="1900" max="{{ date('Y') }}" placeholder="{{ date('Y') - 5 }}">
                                    <x-field-error name="established_year" />
                                </div>
                            </div>
                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="registration_number">Business registration number <span class="req">*</span></label>
                                    <input class="input @error('registration_number') is-error @enderror" type="text" id="registration_number" name="registration_number" value="{{ old('registration_number') }}" required>
                                    <span class="hint">Stored securely and visible only to the ShiftLink TZ verification team.</span>
                                    <x-field-error name="registration_number" />
                                </div>
                                <div class="field">
                                    <label class="label" for="tin">TIN</label>
                                    <input class="input @error('tin') is-error @enderror" type="text" id="tin" name="tin" value="{{ old('tin') }}">
                                    <x-field-error name="tin" />
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="about">Company description</label>
                                <textarea class="textarea" id="about" name="about" style="min-height:76px" maxlength="2000"
                                          placeholder="What your company does and the kind of short-term staff you usually need.">{{ old('about') }}</textarea>
                                <x-field-error name="about" />
                            </div>
                            <div class="field">
                                <label class="label" for="website">Website</label>
                                <input class="input @error('website') is-error @enderror" type="url" id="website" name="website" value="{{ old('website') }}" placeholder="https://">
                                <x-field-error name="website" />
                            </div>
                        </div>
                    </div>

                    <div class="fsec">
                        <h3>Location &amp; branches</h3>
                        <p class="fs-sub">Add the primary location now. More branches can be added from the portal after approval.</p>
                        <div class="fc g16">
                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="location_id">City <span class="req">*</span></label>
                                    <select class="select @error('location_id') is-error @enderror" id="location_id" name="location_id" required>
                                        <option value="">Select city</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-field-error name="location_id" />
                                </div>
                                <div class="field">
                                    <label class="label" for="area">Area / ward</label>
                                    <input class="input" type="text" id="area" name="area" value="{{ old('area') }}">
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="address">Business address <span class="req">*</span></label>
                                <input class="input @error('address') is-error @enderror" type="text" id="address" name="address" value="{{ old('address') }}" required>
                                <x-field-error name="address" />
                            </div>
                        </div>
                    </div>

                    <div class="fsec">
                        <h3>Contact person</h3>
                        <p class="fs-sub">The person ShiftLink TZ will contact about verification and staffing requests. These details also become the first portal sign-in.</p>
                        <div class="fc g16">
                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="contact_person_name">Full name <span class="req">*</span></label>
                                    <input class="input @error('contact_person_name') is-error @enderror" type="text" id="contact_person_name" name="contact_person_name" value="{{ old('contact_person_name') }}" autocomplete="name" required>
                                    <x-field-error name="contact_person_name" />
                                </div>
                                <div class="field">
                                    <label class="label" for="contact_person_role">Job title</label>
                                    <input class="input" type="text" id="contact_person_role" name="contact_person_role" value="{{ old('contact_person_role') }}">
                                </div>
                            </div>
                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="email">Work email <span class="req">*</span></label>
                                    <input class="input @error('email') is-error @enderror" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                                    <x-field-error name="email" />
                                </div>
                                <div class="field">
                                    <label class="label" for="phone">Phone number <span class="req">*</span></label>
                                    <div style="display:grid;grid-template-columns:88px 1fr;gap:8px">
                                        <span class="select" aria-hidden="true">+255</span>
                                        <input class="input @error('phone') is-error @enderror" type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="712 345 678" autocomplete="tel" required>
                                    </div>
                                    <x-field-error name="phone" />
                                </div>
                            </div>
                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="password">Create a password <span class="req">*</span></label>
                                    <input class="input @error('password') is-error @enderror" type="password" id="password" name="password" autocomplete="new-password" required>
                                    <span class="hint">At least 10 characters with a letter, a number and a symbol.</span>
                                    <x-field-error name="password" />
                                </div>
                                <div class="field">
                                    <label class="label" for="password_confirmation">Confirm password <span class="req">*</span></label>
                                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="fsec">
                        <label class="check mb14">
                            <input type="checkbox" name="flexible_work_only" value="1" @checked(old('flexible_work_only')) style="width:16px;height:16px" required>
                            <span>I confirm this company will use ShiftLink TZ for flexible work only — temporary, part-time, casual, shift-based, seasonal and internship / attachment roles. Permanent vacancies will not be posted.</span>
                        </label>
                        <x-field-error name="flexible_work_only" />
                        <label class="check">
                            <input type="checkbox" name="terms" value="1" @checked(old('terms')) style="width:16px;height:16px" required>
                            <span>I accept the ShiftLink TZ <a class="c-teal fw6" href="{{ route('public.help') }}#terms">Employer Terms</a> and <a class="c-teal fw6" href="{{ route('public.help') }}#privacy">Privacy Policy</a>.</span>
                        </label>
                        <x-field-error name="terms" />
                    </div>

                    <div class="card-foot f jb ac wrapf g12">
                        <a class="btn btn-ghost" href="{{ route('public.get-started') }}">Back</a>
                        <button class="btn btn-primary" type="submit">Create account and continue to documents<x-ic name="arrow" /></button>
                    </div>
                </div>

                <div>
                    <div class="card">
                        <div class="card-head"><h3>What happens next?</h3></div>
                        <div class="card-body">
                            <div class="nxt"><span style="color:var(--ok-fg);display:flex"><x-ic name="checkc" /></span><div><b class="c-1">Create the account</b><br>The contact person becomes the first company administrator.</div></div>
                            <div class="nxt"><span style="color:var(--ink-4);display:flex"><x-ic name="file" /></span><div><b class="c-1">Submit business documents</b><br>Business registration and a contact person identity document, from the Company page.</div></div>
                            <div class="nxt"><span style="color:var(--ink-4);display:flex"><x-ic name="shieldcheck" /></span><div><b class="c-1">ShiftLink TZ review</b><br>An administrator reviews your company and records an approval decision.</div></div>
                            <div class="nxt"><span style="color:var(--ink-4);display:flex"><x-ic name="briefcase" /></span><div><b class="c-1">Post your first staffing request</b><br>Once approved, you can publish requests and receive matches.</div></div>
                        </div>
                        <div class="card-foot">
                            <div class="f ac g8 fs12-5 c-3"><x-ic name="clock" w="14" />You can complete your company profile while the review is in progress.</div>
                        </div>
                    </div>

                    <div class="card mt16">
                        <div class="card-body">
                            <div class="f ac g10 mb10">
                                <span style="width:34px;height:34px;border-radius:var(--r-sm);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;flex:none"><x-ic name="life" w="16" /></span>
                                <div><div class="fs13-5 fw65">Need help registering?</div><div class="fs12 c-3">Our team can set the account up with you.</div></div>
                            </div>
                            <a class="btn btn-sm btn-outline btn-block" href="{{ route('public.help') }}#contact">Contact Support</a>
                        </div>
                    </div>

                    <div class="alert a-neutral mt16"><x-ic name="lock" />
                        <div class="fs12-5 lh15">Business registration numbers and identity documents are stored privately and are never shown to workers.</div>
                    </div>
                </div>

            </div>
        </form>
    </div>
</x-layouts.auth>
