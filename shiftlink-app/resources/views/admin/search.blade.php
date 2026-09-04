<x-layouts.admin title="Search" active="overview" :crumbs="['Admin Portal', 'Search']" search="Search the admin portal">

    <div class="page-head">
        <div>
            <h1>Search results</h1>
            <p class="psub">{{ $term === '' ? 'Enter a search term to look across accounts, companies and staffing requests.' : 'Results for “'.$term.'” across the platform.' }}</p>
        </div>
    </div>

    @if($term === '')
        <div class="card">
            <div class="empty">
                <span class="ei"><x-ic name="search" /></span>
                <h4>Search the platform</h4>
                <p>Find a person by name, email or phone, a company by name or registration number, or a staffing request by title or reference.</p>
            </div>
        </div>
    @else
        <div class="card mb16">
            <div class="card-head"><h3>People</h3><span class="badge b-neutral">{{ $users->count() }}</span></div>
            @if($users->isEmpty())
                <div class="card-body fs13 c-3">No accounts match that search.</div>
            @else
                <div>
                    @foreach($users as $account)
                        <a class="list-item" href="{{ route('admin.users.show', $account) }}">
                            <span class="av av-sm av-{{ $account->avatarTone() }}">{{ $account->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $account->name }}</div>
                                <div class="li-s">{{ $account->email }} &middot; {{ $account->role->label() }}</div>
                            </div>
                            <div class="li-r"><span class="badge {{ $account->status->badge() }}">{{ $account->status->label() }}</span></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card mb16">
            <div class="card-head"><h3>Companies</h3><span class="badge b-neutral">{{ $employers->count() }}</span></div>
            @if($employers->isEmpty())
                <div class="card-body fs13 c-3">No companies match that search.</div>
            @else
                <div>
                    @foreach($employers as $employer)
                        <a class="list-item" href="{{ route('admin.employers.show', $employer) }}">
                            <span class="av av-sm av-sq av-1">{{ $employer->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $employer->name }}</div>
                                <div class="li-s">{{ $employer->registration_number ?: 'No registration number' }}</div>
                            </div>
                            <div class="li-r"><span class="badge {{ $employer->status->badge() }}">{{ $employer->status->label() }}</span></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><h3>Staffing requests</h3><span class="badge b-neutral">{{ $requests->count() }}</span></div>
            @if($requests->isEmpty())
                <div class="card-body fs13 c-3">No staffing requests match that search.</div>
            @else
                <div>
                    @foreach($requests as $item)
                        <a class="list-item" href="{{ route('admin.moderation.show', $item) }}">
                            <span class="av av-sm av-sq av-2"><x-ic name="briefcase" w="15" /></span>
                            <div class="li-main">
                                <div class="li-t">{{ $item->title }}</div>
                                <div class="li-s">{{ $item->reference }} &middot; {{ $item->employer->name }} &middot; {{ $item->location->name }}</div>
                            </div>
                            <div class="li-r"><span class="badge {{ $item->moderation_status->badge() }}">{{ $item->moderation_status->label() }}</span></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</x-layouts.admin>
