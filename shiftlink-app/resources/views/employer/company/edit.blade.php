<x-layouts.employer title="Company Profile" active="company" :crumbs="['Employer Portal', 'Company', 'Company Profile']">

    <div class="page-head">
        <div>
            <h1>Company profile</h1>
            <p class="psub">How your company appears to workers, and the details ShiftLink TZ uses to verify it.</p>
        </div>
        <div class="page-act">
            <span class="badge {{ $employer->status->badge() }} badge-lg"><x-ic name="shieldcheck" />{{ $employer->status->label() }}</span>
        </div>
    </div>

    <x-employer.company-tabs active="profile" :employer="$employer" />

    <form method="POST" action="{{ route('employer.company.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card mb16" style="border-radius:0 0 var(--r-lg) var(--r-lg)">
            @if($errors->any())
                <div style="padding:16px 22px 0">
                    <div class="alert a-err"><x-ic name="xc" />
                        <div><span class="at">{{ $errors->count() }} {{ Str::plural('field', $errors->count()) }} need attention</span>{{ $errors->first() }}</div>
                    </div>
                </div>
            @endif

            <div class="card-body">
                <h3 style="font-size:14.5px;margin-bottom:16px">Company information</h3>
                <div class="fc g16">
                    <div class="grid-2">
                        <div class="field">
                            <span class="label">Registered company name</span>
                            <span class="input">{{ $employer->name }}</span>
                            <span class="hint">Contact ShiftLink TZ support to change a registered name after approval.</span>
                        </div>
                        <div class="field">
                            <label class="label" for="trading_name">Trading name</label>
                            <input class="input" type="text" id="trading_name" name="trading_name" value="{{ old('trading_name', $employer->trading_name) }}" @disabled(! $canManage)>
                        </div>
                    </div>
                    <div class="grid-3">
                        <div class="field">
                            <label class="label" for="work_category_id">Industry</label>
                            <select class="select" id="work_category_id" name="work_category_id" @disabled(! $canManage)>
                                <option value="">Select industry</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('work_category_id', $employer->work_category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="company_size">Company size</label>
                            <select class="select" id="company_size" name="company_size" @disabled(! $canManage)>
                                <option value="">Select size</option>
                                @foreach(['1 – 10 employees', '11 – 50 employees', '51 – 200 employees', '201 – 500 employees', 'More than 500 employees'] as $size)
                                    <option value="{{ $size }}" @selected(old('company_size', $employer->company_size) === $size)>{{ $size }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="established_year">Year established</label>
                            <input class="input" type="number" id="established_year" name="established_year" min="1900" max="{{ date('Y') }}"
                                   value="{{ old('established_year', $employer->established_year) }}" @disabled(! $canManage)>
                        </div>
                    </div>
                    <div class="field">
                        <label class="label" for="about">Company description</label>
                        <textarea class="textarea" id="about" name="about" style="min-height:80px" maxlength="2000" @disabled(! $canManage)>{{ old('about', $employer->about) }}</textarea>
                        <span class="hint">Shown to workers on every staffing request you publish.</span>
                    </div>
                    <div class="field">
                        <label class="label" for="website">Website</label>
                        <input class="input" type="url" id="website" name="website" value="{{ old('website', $employer->website) }}" @disabled(! $canManage)>
                    </div>
                </div>
            </div>

            <div class="card-body" style="border-top:1px solid var(--line-2)">
                <h3 style="font-size:14.5px;margin-bottom:16px">Head office</h3>
                <div class="fc g16">
                    <div class="grid-2">
                        <div class="field">
                            <label class="label" for="location_id">City <span class="req">*</span></label>
                            <select class="select" id="location_id" name="location_id" required @disabled(! $canManage)>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" @selected(old('location_id', $employer->location_id) == $location->id)>{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="area">Area / ward</label>
                            <input class="input" type="text" id="area" name="area" value="{{ old('area', $employer->area) }}" @disabled(! $canManage)>
                        </div>
                    </div>
                    <div class="field">
                        <label class="label" for="address">Business address</label>
                        <input class="input" type="text" id="address" name="address" value="{{ old('address', $employer->address) }}" @disabled(! $canManage)>
                    </div>
                </div>
            </div>

            <div class="card-body" style="border-top:1px solid var(--line-2)">
                <h3 style="font-size:14.5px;margin-bottom:16px">Contact person</h3>
                <div class="fc g16">
                    <div class="grid-2">
                        <div class="field">
                            <label class="label" for="contact_person_name">Full name <span class="req">*</span></label>
                            <input class="input" type="text" id="contact_person_name" name="contact_person_name"
                                   value="{{ old('contact_person_name', $employer->contact_person_name) }}" required @disabled(! $canManage)>
                        </div>
                        <div class="field">
                            <label class="label" for="contact_person_role">Job title</label>
                            <input class="input" type="text" id="contact_person_role" name="contact_person_role"
                                   value="{{ old('contact_person_role', $employer->contact_person_role) }}" @disabled(! $canManage)>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="field">
                            <label class="label" for="contact_person_email">Work email <span class="req">*</span></label>
                            <input class="input" type="email" id="contact_person_email" name="contact_person_email"
                                   value="{{ old('contact_person_email', $employer->contact_person_email) }}" required @disabled(! $canManage)>
                        </div>
                        <div class="field">
                            <label class="label" for="contact_person_phone">Phone number <span class="req">*</span></label>
                            <input class="input" type="tel" id="contact_person_phone" name="contact_person_phone"
                                   value="{{ old('contact_person_phone', $employer->contact_person_phone) }}" required @disabled(! $canManage)>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body" style="border-top:1px solid var(--line-2)" id="verification">
                <h3 style="font-size:14.5px;margin-bottom:6px">Verification &amp; business documents</h3>
                <p class="fs12-5 c-3 mb16">Reviewed by ShiftLink TZ administrators. Stored privately and never shown to workers.</p>

                <div class="bdr p14 mb16">
                    <div class="f ac jb mb10">
                        <span class="fs13 c-2">Company status</span>
                        <span class="badge {{ $employer->status->badge() }}">{{ $employer->status->label() }}</span>
                    </div>
                    <div class="f ac jb mb10">
                        <span class="fs13 c-2">Business registration number</span>
                        <span class="fs13 fw65">{{ $employer->registration_number ? str_repeat('•', max(0, strlen($employer->registration_number) - 4)).substr($employer->registration_number, -4) : 'Not supplied' }}</span>
                    </div>
                    <div class="f ac jb">
                        <span class="fs13 c-2">Last reviewed</span>
                        <span class="fs13 fw65">{{ $employer->reviewed_at?->format('j M Y') ?? 'Not yet reviewed' }}</span>
                    </div>
                    @if($employer->review_notes)
                        <div class="alert a-warn mt12"><x-ic name="info" /><div class="fs12-5">{{ $employer->review_notes }}</div></div>
                    @endif
                </div>

                @if($employer->documents->isNotEmpty())
                    <div class="bdr mb16">
                        @foreach($employer->documents as $document)
                            <div class="list-item">
                                <span class="av av-sm av-sq av-1"><x-ic name="file" w="15" /></span>
                                <div class="li-main">
                                    <div class="li-t">{{ $document->typeLabel() }}</div>
                                    <div class="li-s">{{ $document->original_name }} &middot; {{ $document->sizeForHumans() }} &middot; uploaded {{ $document->created_at->format('j M Y') }}</div>
                                </div>
                                <div class="li-r"><span class="badge {{ $document->status->badge() }}">{{ $document->status->label() }}</span></div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($canManage)
                    <div class="grid-2" style="gap:12px">
                        <div class="field">
                            <label class="label" for="document_type">Document type</label>
                            <select class="select" id="document_type" name="document_type">
                                <option value="">Choose a document type</option>
                                @foreach($documentTypes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('document_type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="document_type" />
                        </div>
                        <div class="field">
                            <label class="label" for="document">Upload document</label>
                            <input class="input" type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png" style="padding:8px">
                            <span class="hint">PDF, JPG or PNG up to {{ round($maxKb / 1024) }} MB.</span>
                            <x-field-error name="document" />
                        </div>
                    </div>
                @endif
            </div>

            @if($canManage)
                <div class="card-foot f je">
                    <button class="btn btn-primary" type="submit">Save company profile</button>
                </div>
            @else
                <div class="card-foot">
                    <div class="fs12-5 c-3">Your team role does not include editing the company profile.</div>
                </div>
            @endif
        </div>
    </form>
</x-layouts.employer>
