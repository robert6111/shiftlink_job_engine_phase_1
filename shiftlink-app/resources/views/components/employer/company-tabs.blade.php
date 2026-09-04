@props(['active' => 'profile', 'employer'])
{{-- Company account sections. There is no billing tab: no commercial pricing
     has been approved for Phase 1, so none is shown. --}}
<div style="background:#fff;border:1px solid var(--line);border-radius:var(--r-lg) var(--r-lg) 0 0;padding:0 22px;border-bottom:0">
    <div class="tabs">
        <a href="{{ route('employer.company.edit') }}" class="{{ $active === 'profile' ? 'on' : '' }}">Company Profile</a>
        <a href="{{ route('employer.branches.index') }}" class="{{ $active === 'branches' ? 'on' : '' }}">
            Branches <span class="cnt">{{ $employer->branches()->where('is_active', true)->count() }}</span>
        </a>
        @if(auth()->user()->hasEmployerPermission(\App\Enums\Permission::ManageTeam))
            <a href="{{ route('employer.team.index') }}" class="{{ $active === 'team' ? 'on' : '' }}">
                Team &amp; Permissions <span class="cnt">{{ $employer->teamMembers()->where('is_active', true)->count() }}</span>
            </a>
        @endif
        <a href="{{ route('employer.company.edit') }}#verification" class="{{ $active === 'verification' ? 'on' : '' }}">Verification</a>
    </div>
</div>
