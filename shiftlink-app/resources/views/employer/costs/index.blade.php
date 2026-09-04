@php
    use App\Enums\CostStatus;
    $sum = fn (CostStatus $s) => (int) ($totals[$s->value]->total ?? 0);
    $count = fn (CostStatus $s) => (int) ($totals[$s->value]->aggregate ?? 0);
    $unbilledTotal = (int) (clone $unbilled)->sum('amount');
@endphp
<x-layouts.employer title="Cost &amp; Invoice Tracking" active="costs"
    :crumbs="['Employer Portal', 'Cost & Invoices']" search="Search cost records">

    <div class="page-head">
        <div>
            <h1>Cost &amp; invoice tracking</h1>
            <p class="psub">Approved staffing costs by request and booking. Each record keeps the pay basis it was booked on.</p>
        </div>
        @if($canManage && $unbilledTotal > 0)
            <div class="page-act">
                <button class="btn btn-primary" type="button" data-open="create-invoice"><x-ic name="file" />Create invoice record</button>
            </div>
        @endif
    </div>

    <div class="stats s4">
        <div class="stat">
            <div class="sl"><x-ic name="wallet" />Approved costs</div>
            <div class="sv" style="font-size:22px">{{ \App\Support\Money::amount($sum(CostStatus::Approved)) }}</div>
            <div class="sm">{{ $count(CostStatus::Approved) }} approved {{ Str::plural('booking', $count(CostStatus::Approved)) }}</div>
        </div>
        <div class="stat {{ $count(CostStatus::Pending) ? 'attn' : '' }}">
            <div class="sl"><x-ic name="clock" />Pending approval</div>
            <div class="sv" style="font-size:22px">{{ \App\Support\Money::amount($sum(CostStatus::Pending)) }}</div>
            <div class="sm">{{ $count(CostStatus::Pending) }} awaiting review</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="file" />Invoiced</div>
            <div class="sv" style="font-size:22px">{{ \App\Support\Money::amount($sum(CostStatus::Invoiced)) }}</div>
            <div class="sm">Across {{ $invoices->where('status', \App\Enums\InvoiceStatus::Issued)->count() }} {{ Str::plural('invoice', $invoices->where('status', \App\Enums\InvoiceStatus::Issued)->count()) }}</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Recorded as settled</div>
            <div class="sv" style="font-size:22px">{{ \App\Support\Money::amount($sum(CostStatus::Settled)) }}</div>
            <div class="sm">{{ $invoices->where('status', \App\Enums\InvoiceStatus::Settled)->count() }} {{ Str::plural('invoice', $invoices->where('status', \App\Enums\InvoiceStatus::Settled)->count()) }} marked settled</div>
        </div>
    </div>

    <div class="alert a-neutral mb20"><x-ic name="info" />
        <div>
            <span class="at">Phase 1 tracks costs — it does not process payments</span>
            ShiftLink TZ records approved amounts and invoice status so both sides have the same figures. No payment gateway is integrated: payment itself is arranged between your company and the workers, or through your own finance process.
        </div>
    </div>

    <div class="card mb16">
        <div class="card-head">
            <div><h3>Cost records by booking</h3><div class="sub">Created when attendance is approved</div></div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('employer.costs.index') }}">
            <div class="field" style="min-width:170px">
                <select class="select" name="status" data-autosubmit aria-label="Tracking status">
                    <option value="">All tracking statuses</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:150px"><input class="input" type="date" name="from" value="{{ request('from') }}" aria-label="From"></div>
            <div class="field" style="min-width:150px"><input class="input" type="date" name="to" value="{{ request('to') }}" aria-label="To"></div>
            <button class="btn btn-sm btn-navy" type="submit">Apply</button>
            <div class="sp"></div>
            <span class="fs12-5 c-3">Total recorded: <b class="c-1 tzs">{{ \App\Support\Money::amount($grandTotal) }}</b></span>
        </form>

        @if($records->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="wallet" /></span>
                <h4>No cost records yet</h4>
                <p>A cost record is created automatically when you approve the attendance for a completed booking, using the same pay basis and approved hours as the worker's earning.</p>
                <a class="btn btn-outline" href="{{ route('employer.attendance.index') }}">Open attendance approval</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Booking</th><th>Staffing request</th><th>Worker</th><th>Date</th><th>Pay basis</th><th class="num">Approved units</th><th class="num">Cost</th><th>Tracking status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($records as $record)
                            <tr>
                                <td class="strong">{{ $record->booking->reference }}</td>
                                <td>{{ $record->staffingRequest->title }} &middot; <span class="c-3">{{ $record->staffingRequest->reference }}</span></td>
                                <td>{{ $record->booking->workerProfile->user->name }}</td>
                                <td class="tzs">{{ $record->booking->scheduled_start->format('j M Y') }}</td>
                                <td class="tzs">{{ $record->rateLabel() }}</td>
                                <td class="num">
                                    @if($record->pay_basis->isHourly())
                                        {{ \App\Support\Money::hours($record->approved_hours) }}
                                    @else
                                        1 {{ $record->pay_basis === \App\Enums\PayBasis::PerDay ? 'day' : 'shift' }}
                                    @endif
                                </td>
                                <td class="num strong tzs">{{ $record->amountLabel() }}</td>
                                <td>
                                    <span class="badge {{ $record->status->badge() }}">{{ $record->status->label() }}</span>
                                    @if($record->invoice)<span class="fs11 c-3" style="display:block;margin-top:3px">{{ $record->invoice->reference }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Every cost keeps the pay basis its booking was made on. No conversion is applied.</span>
                {{ $records->onEachSide(1)->links('pagination.portal', ['unit' => 'cost records']) }}
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <div><h3>Invoice records</h3><div class="sub">Groupings of approved cost records</div></div>
        </div>
        @if($invoices->isEmpty())
            <div class="empty" style="padding:34px 24px">
                <span class="ei"><x-ic name="file" /></span>
                <h4 style="font-size:14.5px">No invoice records yet</h4>
                <p style="font-size:12.5px">Group approved costs into an invoice record so your finance team and ShiftLink TZ hold the same figures.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Reference</th><th>Period</th><th class="num">Records</th><th class="num">Total</th><th>Status</th><th>Issued</th><th></th></tr></thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                            <tr>
                                <td class="strong">{{ $invoice->reference }}</td>
                                <td class="tzs">{{ $invoice->period_start->format('j M') }} – {{ $invoice->period_end->format('j M Y') }}</td>
                                <td class="num">{{ $invoice->costRecords()->count() }}</td>
                                <td class="num strong tzs">{{ $invoice->totalLabel() }}</td>
                                <td><span class="badge {{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></td>
                                <td class="tzs">{{ $invoice->issued_at?->format('j M Y') ?? '—' }}</td>
                                <td class="t-r">
                                    @if($canManage && $invoice->status !== \App\Enums\InvoiceStatus::Settled)
                                        <form method="POST" action="{{ route('employer.costs.invoice.status', $invoice) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ \App\Enums\InvoiceStatus::Settled->value }}">
                                            <button class="btn btn-sm btn-outline" type="submit">Mark settled</button>
                                        </form>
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
            <div class="scrim" id="create-invoice" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('employer.costs.invoice') }}">
                        @csrf
                        <div class="modal-head">
                            <div>
                                <h3>Create an invoice record</h3>
                                <div class="ms">Groups every approved, unbilled cost record in the period</div>
                            </div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="bdr p14 bg-l mb16">
                                <div class="f ac jb">
                                    <span class="fs13 c-2">Approved and unbilled</span>
                                    <span class="fs16 fw75 tzs">{{ \App\Support\Money::amount($unbilledTotal) }}</span>
                                </div>
                                <div class="fs12 c-3 mt4">{{ (clone $unbilled)->count() }} cost {{ Str::plural('record', (clone $unbilled)->count()) }} not yet on an invoice.</div>
                            </div>
                            <div class="grid-2" style="gap:12px">
                                <div class="field">
                                    <label class="label" for="period_start">Period start <span class="req">*</span></label>
                                    <input class="input" type="date" id="period_start" name="period_start" value="{{ now()->startOfMonth()->toDateString() }}" required>
                                </div>
                                <div class="field">
                                    <label class="label" for="period_end">Period end <span class="req">*</span></label>
                                    <input class="input" type="date" id="period_end" name="period_end" value="{{ now()->endOfMonth()->toDateString() }}" required>
                                </div>
                            </div>
                            <div class="field mt14">
                                <label class="label" for="due_on">Due date</label>
                                <input class="input" type="date" id="due_on" name="due_on">
                            </div>
                            <div class="field mt14">
                                <label class="label" for="invoice-notes">Notes</label>
                                <textarea class="textarea" id="invoice-notes" name="notes" style="min-height:60px" maxlength="1000"></textarea>
                            </div>
                            <div class="alert a-neutral mt14"><x-ic name="info" />
                                <div class="fs12-5">This creates a tracking record only. ShiftLink TZ does not issue a tax invoice and does not take payment.</div>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit">Create invoice record</button>
                        </div>
                    </form>
                </div>
            </div>
        @endpush
    @endif
</x-layouts.employer>
