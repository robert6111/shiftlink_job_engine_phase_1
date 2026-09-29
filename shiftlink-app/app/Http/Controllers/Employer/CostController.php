<?php

namespace App\Http\Controllers\Employer;

use App\Enums\CostStatus;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\EmployerCostRecord;
use App\Models\Invoice;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Cost and invoice tracking.
 *
 * Phase 1 records what approved work cost and groups it onto invoice records.
 * No payment gateway is integrated: marking an invoice settled records what the
 * company tells the platform, it does not move money.
 */
class CostController extends Controller
{
    use ResolvesEmployer;

    public function index(Request $request): View
    {
        $employer = $this->employer();
        $this->authorize('viewCosts', $employer);

        $status = $request->input('status');

        $records = EmployerCostRecord::query()
            ->where('employer_id', $employer->id)
            ->with(['booking.workerProfile.user', 'staffingRequest.location', 'attendanceRecord', 'invoice'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('from'), fn ($q, $d) => $q->whereHas('booking', fn ($b) => $b->whereDate('scheduled_start', '>=', $d)))
            ->when($request->input('to'), fn ($q, $d) => $q->whereHas('booking', fn ($b) => $b->whereDate('scheduled_start', '<=', $d)))
            ->latest()
            ->paginate(config('shiftlink.pagination.tables'))
            ->withQueryString();

        $totals = EmployerCostRecord::where('employer_id', $employer->id)
            ->selectRaw('status, count(*) as aggregate, sum(amount) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return view('employer.costs.index', [
            'employer' => $employer,
            'records' => $records,
            'status' => $status,
            'totals' => $totals,
            'grandTotal' => (int) EmployerCostRecord::where('employer_id', $employer->id)->sum('amount'),
            'unbilled' => EmployerCostRecord::where('employer_id', $employer->id)
                ->where('status', CostStatus::Approved->value)
                ->whereNull('invoice_id'),
            'invoices' => $employer->invoices()->latest()->limit(20)->get(),
            'statuses' => collect(CostStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'canManage' => $request->user()->can('manageCosts', $employer),
        ]);
    }

    /** Group every approved, unbilled cost record into one invoice record. */
    public function createInvoice(Request $request): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageCosts', $employer);

        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'due_on' => ['nullable', 'date', 'after_or_equal:period_end'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = DB::transaction(function () use ($employer, $validated) {
            $records = EmployerCostRecord::where('employer_id', $employer->id)
                ->where('status', CostStatus::Approved->value)
                ->whereNull('invoice_id')
                ->whereHas('booking', fn ($q) => $q
                    ->whereDate('scheduled_start', '>=', $validated['period_start'])
                    ->whereDate('scheduled_start', '<=', $validated['period_end']))
                ->lockForUpdate()
                ->get();

            if ($records->isEmpty()) {
                return null;
            }

            $invoice = Invoice::create([
                'reference' => $this->invoiceReference(),
                'employer_id' => $employer->id,
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
                'total_amount' => $records->sum('amount'),
                'status' => InvoiceStatus::Issued->value,
                'issued_at' => now(),
                'due_on' => $validated['due_on'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            EmployerCostRecord::whereIn('id', $records->pluck('id'))->update([
                'invoice_id' => $invoice->id,
                'status' => CostStatus::Invoiced->value,
            ]);

            return $invoice;
        });

        if (! $invoice) {
            return back()->with('warning', 'There are no approved, unbilled cost records in that period.');
        }

        return back()->with('status', 'Invoice record '.$invoice->reference.' created for '
            .Money::amount($invoice->total_amount).'.');
    }

    public function updateInvoiceStatus(Request $request, Invoice $invoice): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageCosts', $employer);
        abort_unless($invoice->employer_id === $employer->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(InvoiceStatus::class)],
        ]);

        $status = InvoiceStatus::from($validated['status']);

        DB::transaction(function () use ($invoice, $status) {
            $invoice->forceFill([
                'status' => $status->value,
                'settled_at' => $status === InvoiceStatus::Settled ? now() : null,
            ])->save();

            $costStatus = match ($status) {
                InvoiceStatus::Settled => CostStatus::Settled,
                InvoiceStatus::Void => CostStatus::Approved,
                default => CostStatus::Invoiced,
            };

            $invoice->costRecords()->update([
                'status' => $costStatus->value,
                'invoice_id' => $status === InvoiceStatus::Void ? null : $invoice->id,
            ]);
        });

        return back()->with('status', 'Invoice '.$invoice->reference.' marked '.strtolower($status->label()).'.');
    }

    private function invoiceReference(): string
    {
        do {
            $reference = 'INV-'.now()->format('Y').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Invoice::where('reference', $reference)->exists());

        return $reference;
    }
}
