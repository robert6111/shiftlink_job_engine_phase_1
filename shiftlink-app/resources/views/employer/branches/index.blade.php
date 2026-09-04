<x-layouts.employer title="Branches" active="branches" :crumbs="['Employer Portal', 'Company', 'Branches']" search="Search branches">

    <div class="page-head">
        <div>
            <h1>Branches</h1>
            <p class="psub">Sites where {{ $employer->name }} books temporary workers. Staffing requests, bookings and costs are tracked per branch.</p>
        </div>
        @if($canManage)
            <div class="page-act">
                <button class="btn btn-primary" type="button" data-open="add-branch"><x-ic name="plus" />Add Branch</button>
            </div>
        @endif
    </div>

    <x-employer.company-tabs active="branches" :employer="$employer" />

    <div class="card" style="border-radius:0 0 var(--r-lg) var(--r-lg)">
        <div class="toolbar">
            <div class="sp"></div>
            <span class="fs12-5 c-3">
                {{ $branches->count() }} {{ Str::plural('branch', $branches->count()) }} &middot;
                {{ $branches->pluck('location_id')->unique()->count() }} {{ Str::plural('city', $branches->pluck('location_id')->unique()->count()) }}
            </span>
        </div>

        @if($branches->isEmpty())
            <div class="empty">
                <span class="ei"><x-ic name="pin" /></span>
                <h4>No branches yet</h4>
                <p>Add the sites where you book workers so staffing requests, bookings and costs can be tracked per location, and branch managers can be given access to their own site only.</p>
                @if($canManage)
                    <button class="btn btn-primary" type="button" data-open="add-branch"><x-ic name="plus" />Add your first branch</button>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Branch</th><th>Location</th><th>Contact</th><th>Branch manager</th><th class="num">Active requests</th><th class="num">Bookings</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($branches as $branch)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-sq av-1"><x-ic name="building" w="15" /></span>
                                        <span>
                                            <span class="nm">{{ $branch->name }}</span>
                                            <span class="mt">{{ $branch->staffing_requests_count }} total {{ Str::plural('request', $branch->staffing_requests_count) }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    {{ $branch->address ?: '—' }}<br>
                                    <span class="c-3">{{ $branch->area ? $branch->area.', ' : '' }}{{ $branch->location?->name }}</span>
                                </td>
                                <td>
                                    {{ $branch->contact_phone ?: '—' }}<br>
                                    <span class="c-3">{{ $branch->contact_name ?: '' }}</span>
                                </td>
                                <td>
                                    @if($branch->manager)
                                        <div class="who">
                                            <span class="av av-xs av-{{ $branch->manager->avatarTone() }}">{{ $branch->manager->initials() }}</span>
                                            <span class="nm" style="font-size:13px">{{ $branch->manager->name }}</span>
                                        </div>
                                    @else
                                        <span class="c-3">Not assigned</span>
                                    @endif
                                </td>
                                <td class="num strong">{{ $branch->active_requests_count }}</td>
                                <td class="num">{{ (int) ($bookingCounts[$branch->id] ?? 0) }}</td>
                                <td>
                                    <span class="badge {{ $branch->is_active ? 'b-ok' : 'b-neutral' }}">
                                        @if($branch->is_active)<span class="dot"></span>@endif{{ $branch->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="t-r">
                                    @if($canManage)
                                        <button class="row-link" type="button" data-open="branch-{{ $branch->id }}"
                                                style="background:none;border:0;cursor:pointer;font-family:inherit">Manage</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($canManage)
        @push('dialogs')
            <div class="scrim" id="add-branch" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('employer.branches.store') }}">
                        @csrf
                        <div class="modal-head">
                            <div><h3>Add a branch</h3><div class="ms">A site where you book temporary workers</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body fc g14">
                            <div class="field">
                                <label class="label" for="branch-name">Branch name <span class="req">*</span></label>
                                <input class="input" type="text" id="branch-name" name="name" required maxlength="160">
                                <x-field-error name="name" />
                            </div>
                            <div class="grid-2" style="gap:12px">
                                <div class="field">
                                    <label class="label" for="branch-location">City <span class="req">*</span></label>
                                    <select class="select" id="branch-location" name="location_id" required>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" @selected($employer->location_id === $location->id)>{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label" for="branch-area">Area / ward</label>
                                    <input class="input" type="text" id="branch-area" name="area" maxlength="160">
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="branch-address">Address</label>
                                <input class="input" type="text" id="branch-address" name="address" maxlength="500">
                            </div>
                            <div class="grid-2" style="gap:12px">
                                <div class="field">
                                    <label class="label" for="branch-contact">Contact name</label>
                                    <input class="input" type="text" id="branch-contact" name="contact_name" maxlength="120">
                                </div>
                                <div class="field">
                                    <label class="label" for="branch-phone">Contact phone</label>
                                    <input class="input" type="tel" id="branch-phone" name="contact_phone" maxlength="20">
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="branch-manager">Branch manager</label>
                                <select class="select" id="branch-manager" name="manager_user_id">
                                    <option value="">Not assigned</option>
                                    @foreach($managers as $member)
                                        <option value="{{ $member->user_id }}">{{ $member->user->name }} — {{ $member->role->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit">Add branch</button>
                        </div>
                    </form>
                </div>
            </div>

            @foreach($branches as $branch)
                <div class="scrim" id="branch-{{ $branch->id }}" role="dialog" aria-modal="true">
                    <div class="modal">
                        <form method="POST" action="{{ route('employer.branches.update', $branch) }}">
                            @csrf
                            @method('PUT')
                            <div class="modal-head">
                                <div><h3>{{ $branch->name }}</h3><div class="ms">{{ $branch->location?->name }}</div></div>
                                <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                            </div>
                            <div class="modal-body fc g14">
                                <div class="field">
                                    <label class="label" for="edit-name-{{ $branch->id }}">Branch name <span class="req">*</span></label>
                                    <input class="input" type="text" id="edit-name-{{ $branch->id }}" name="name" value="{{ $branch->name }}" required maxlength="160">
                                </div>
                                <div class="grid-2" style="gap:12px">
                                    <div class="field">
                                        <label class="label" for="edit-location-{{ $branch->id }}">City <span class="req">*</span></label>
                                        <select class="select" id="edit-location-{{ $branch->id }}" name="location_id" required>
                                            @foreach($locations as $location)
                                                <option value="{{ $location->id }}" @selected($branch->location_id === $location->id)>{{ $location->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label class="label" for="edit-area-{{ $branch->id }}">Area / ward</label>
                                        <input class="input" type="text" id="edit-area-{{ $branch->id }}" name="area" value="{{ $branch->area }}" maxlength="160">
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label" for="edit-address-{{ $branch->id }}">Address</label>
                                    <input class="input" type="text" id="edit-address-{{ $branch->id }}" name="address" value="{{ $branch->address }}" maxlength="500">
                                </div>
                                <div class="grid-2" style="gap:12px">
                                    <div class="field">
                                        <label class="label" for="edit-contact-{{ $branch->id }}">Contact name</label>
                                        <input class="input" type="text" id="edit-contact-{{ $branch->id }}" name="contact_name" value="{{ $branch->contact_name }}" maxlength="120">
                                    </div>
                                    <div class="field">
                                        <label class="label" for="edit-phone-{{ $branch->id }}">Contact phone</label>
                                        <input class="input" type="tel" id="edit-phone-{{ $branch->id }}" name="contact_phone" value="{{ $branch->contact_phone }}" maxlength="20">
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label" for="edit-manager-{{ $branch->id }}">Branch manager</label>
                                    <select class="select" id="edit-manager-{{ $branch->id }}" name="manager_user_id">
                                        <option value="">Not assigned</option>
                                        @foreach($managers as $member)
                                            <option value="{{ $member->user_id }}" @selected($branch->manager_user_id === $member->user_id)>{{ $member->user->name }} — {{ $member->role->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label class="check">
                                    <input type="checkbox" name="is_active" value="1" style="width:16px;height:16px" @checked($branch->is_active)>
                                    Branch is active and can be used on new staffing requests
                                </label>
                            </div>
                            <div class="modal-foot">
                                <button class="btn btn-outline" type="button" data-close>Cancel</button>
                                <button class="btn btn-primary" type="submit">Save branch</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('employer.branches.destroy', $branch) }}" style="padding:0 22px 16px">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline btn-block" type="submit" style="color:var(--err-fg);border-color:var(--err-bd)">
                                <x-ic name="trash" />{{ $branch->staffing_requests_count ? 'Deactivate branch' : 'Remove branch' }}
                            </button>
                            @if($branch->staffing_requests_count)
                                <p class="fs11-5 c-3 t-c mt6" style="font-size:11.5px">This branch has staffing requests, so it is deactivated rather than deleted. Its history is kept.</p>
                            @endif
                        </form>
                    </div>
                </div>
            @endforeach
        @endpush
    @endif
</x-layouts.employer>
