<x-layouts.admin title="Audit Log" active="audit"
    :crumbs="['Admin Portal', 'Audit Log']" search="Search the audit log">

    @push('head')
        <style>
            .diff{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:8px}
            .diff pre{background:var(--neutral-bg);border:1px solid var(--line-2);border-radius:var(--r);padding:8px 10px;font-size:11px;line-height:1.5;overflow-x:auto;white-space:pre-wrap;word-break:break-word;color:var(--ink-2)}
            .diff .dh{font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-3);margin-bottom:4px}
            @media (max-width:760px){.diff{grid-template-columns:1fr}}
            details.arow > summary{list-style:none;cursor:pointer}
            details.arow > summary::-webkit-details-marker{display:none}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Audit log</h1>
            <p class="psub">{{ number_format($total) }} recorded {{ Str::plural('action', $total) }}. The log is append-only: entries are never edited or deleted, and only administrators can reach this screen.</p>
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" action="{{ route('admin.audit.index') }}">
            <select class="select" name="action" style="width:210px">
                <option value="">Any action</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ \App\Enums\AuditAction::label($action) }}</option>
                @endforeach
            </select>
            <select class="select" name="actor" style="width:180px">
                <option value="">Anyone</option>
                @foreach($actors as $actor)
                    <option value="{{ $actor->id }}" @selected((string) ($filters['actor'] ?? '') === (string) $actor->id)>{{ $actor->name }}</option>
                @endforeach
            </select>
            <select class="select" name="entity" style="width:170px">
                <option value="">Any record type</option>
                @foreach($entities as $class => $label)
                    <option value="{{ $label }}" @selected(($filters['entity'] ?? '') === $label)>{{ $label }}</option>
                @endforeach
            </select>
            <input class="input" type="date" name="from" value="{{ $filters['from'] ?? '' }}" style="width:150px" aria-label="From date">
            <input class="input" type="date" name="to" value="{{ $filters['to'] ?? '' }}" style="width:150px" aria-label="To date">
            <div class="sp"></div>
            <div class="input-icon" style="width:200px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search summaries">
            </div>
            <button class="btn btn-sm btn-navy" type="submit"><x-ic name="filter" />Apply</button>
            @if(array_filter($filters))<a class="btn btn-sm btn-outline" href="{{ route('admin.audit.index') }}">Clear</a>@endif
        </form>

        @if($entries->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="logs" /></span>
                <h4>No entries match these filters</h4>
                <p>Approvals, bookings, attendance decisions, restrictions and setting changes all write here as they happen.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Summary</th><th>Source</th></tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr>
                                <td class="tzs nowrap">
                                    {{ $entry->created_at->format('j M Y') }}<br>
                                    <span class="c-3">{{ $entry->created_at->format('H:i:s') }}</span>
                                </td>
                                <td>
                                    @if($entry->user)
                                        {{ $entry->user->name }}<br>
                                        <span class="c-3">{{ $entry->actor_role?->label() ?? $entry->user->role->label() }}</span>
                                    @else
                                        <span class="c-3">System</span>
                                    @endif
                                </td>
                                <td><span class="badge b-neutral nowrap">{{ \App\Enums\AuditAction::label($entry->action) }}</span></td>
                                <td class="tzs nowrap">{{ $entry->entityLabel() }}</td>
                                <td>
                                    @if($entry->before_values || $entry->after_values)
                                        <details class="arow">
                                            <summary class="fs13 c-2">{{ $entry->summary ?? '—' }} <span class="c-3 fs12">(show what changed)</span></summary>
                                            <div class="diff">
                                                <div>
                                                    <div class="dh">Before</div>
                                                    <pre>{{ $entry->before_values ? json_encode($entry->before_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : 'No previous value recorded' }}</pre>
                                                </div>
                                                <div>
                                                    <div class="dh">After</div>
                                                    <pre>{{ $entry->after_values ? json_encode($entry->after_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : 'No new value recorded' }}</pre>
                                                </div>
                                            </div>
                                        </details>
                                    @else
                                        <span class="fs13 c-2">{{ $entry->summary ?? '—' }}</span>
                                    @endif
                                </td>
                                <td class="tzs c-3 nowrap">{{ $entry->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Before and after values record which fields changed. Passwords, password hashes and document contents are never written to this log.</span>
                {{ $entries->onEachSide(1)->links('pagination.portal', ['unit' => 'entries']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
