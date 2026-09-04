<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\NotificationEventKey;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintUpdate;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Raising and following a complaint or dispute. Workers and employers both use
 * this; only the two parties and administrators can see a case.
 */
class ComplaintController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function create(Request $request): View
    {
        $user = $request->user();

        $bookings = $user->isWorker()
            ? ($user->workerProfile?->bookings()->with(['employer', 'staffingRequest'])->latest('scheduled_start')->limit(30)->get() ?? collect())
            : ($user->currentEmployer()?->bookings()->with(['workerProfile.user', 'staffingRequest'])->latest('scheduled_start')->limit(30)->get() ?? collect());

        return view('complaints.create', [
            'bookings' => $bookings,
            'categories' => ComplaintCategory::options(),
            'mine' => Complaint::where('complainant_id', $user->id)
                ->orWhere('respondent_id', $user->id)
                ->latest()->limit(10)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'category' => ['required', Rule::enum(ComplaintCategory::class)],
            'subject' => ['required', 'string', 'max:190'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => [
                'file',
                'max:'.config('shiftlink.uploads.evidence.max_kb'),
                'mimes:'.implode(',', config('shiftlink.uploads.evidence.mimes')),
                'mimetypes:'.implode(',', config('shiftlink.uploads.evidence.mime_types')),
            ],
        ], [
            'description.min' => 'Describe what happened in a little more detail so the case can be reviewed.',
        ]);

        $booking = null;
        $respondent = null;

        if (! empty($validated['booking_id'])) {
            $booking = Booking::with(['workerProfile.user', 'employer.owner'])->find($validated['booking_id']);

            // The complainant must be a party to the booking they cite.
            $isParty = ($user->isWorker() && $user->workerProfile?->id === $booking?->worker_profile_id)
                || ($user->isEmployer() && $user->currentEmployer()?->id === $booking?->employer_id);

            if (! $isParty) {
                return back()->withInput()->with('error', 'You can only raise a case about a shift you were part of.');
            }

            $respondent = $user->isWorker() ? $booking->employer->owner : $booking->workerProfile->user;
        }

        $complaint = DB::transaction(function () use ($user, $validated, $booking, $respondent, $request) {
            $complaint = Complaint::create([
                'reference' => $this->reference(),
                'complainant_id' => $user->id,
                'respondent_id' => $respondent?->id,
                'booking_id' => $booking?->id,
                'staffing_request_id' => $booking?->staffing_request_id,
                'category' => $validated['category'],
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'priority' => ComplaintPriority::Normal->value,
                'status' => ComplaintStatus::Open->value,
            ]);

            ComplaintUpdate::create([
                'complaint_id' => $complaint->id,
                'user_id' => $user->id,
                'kind' => ComplaintUpdate::KIND_NOTE,
                'body' => $validated['description'],
            ]);

            foreach ($request->file('evidence', []) as $file) {
                $path = $file->storeAs(
                    'complaint-evidence/'.$complaint->id,
                    Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension()),
                    'local'
                );

                ComplaintEvidence::create([
                    'complaint_id' => $complaint->id,
                    'uploaded_by' => $user->id,
                    'file_path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 190, ''),
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                ]);
            }

            return $complaint;
        });

        $this->audit->log(
            action: AuditAction::DisputeCreated,
            entity: $complaint,
            summary: 'Case '.$complaint->reference.' raised: '.$complaint->subject,
            after: ['category' => $complaint->category->value, 'booking_id' => $complaint->booking_id],
        );

        $this->notifications->toAdmins(
            NotificationEventKey::AdminDisputeRaised,
            'New case: '.$complaint->subject,
            $user->name.' raised '.$complaint->reference.'.',
            route('admin.complaints.show', $complaint),
        );

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('status', 'Case '.$complaint->reference.' has been raised. ShiftLink TZ will review it.');
    }

    public function show(Complaint $complaint): View
    {
        $this->authorize('view', $complaint);

        $complaint->load(['complainant', 'respondent', 'assignee', 'updates.user', 'evidence', 'booking.staffingRequest']);

        return view('complaints.show', [
            'complaint' => $complaint,
        ]);
    }

    public function reply(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('comment', $complaint);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        ComplaintUpdate::create([
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'kind' => ComplaintUpdate::KIND_NOTE,
            'body' => $validated['body'],
        ]);

        $this->audit->log(
            action: AuditAction::DisputeUpdated,
            entity: $complaint,
            summary: 'Reply added to case '.$complaint->reference,
        );

        return back()->with('status', 'Your reply has been added to the case.');
    }

    /**
     * Serve one piece of evidence.
     *
     * Evidence lives on the private disk and is never reachable by URL guessing:
     * the file is streamed only after the case policy has allowed the viewer,
     * the evidence is confirmed to belong to that case, and the access is
     * written to the audit log.
     */
    public function evidence(Request $request, Complaint $complaint, ComplaintEvidence $evidence): StreamedResponse
    {
        $this->authorize('view', $complaint);

        abort_unless($evidence->complaint_id === $complaint->id, 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($evidence->file_path), 404);

        $this->audit->log(
            action: AuditAction::DocumentViewed,
            entity: $complaint,
            summary: 'Evidence "'.$evidence->original_name.'" on case '.$complaint->reference.' viewed by '.$request->user()->name,
        );

        return $disk->response($evidence->file_path, $evidence->original_name, [
            'Content-Type' => $evidence->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function reference(): string
    {
        do {
            $reference = 'CS-'.now()->format('Y').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Complaint::where('reference', $reference)->exists());

        return $reference;
    }
}
