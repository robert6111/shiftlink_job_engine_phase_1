<?php

namespace App\Http\Controllers\Worker;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\NotificationEventKey;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Http\Requests\Worker\StoreDocumentRequest;
use App\Jobs\RecalculateWorkerMatches;
use App\Models\WorkerDocument;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Worker identity documents.
 *
 * Files live on the private disk under randomised paths, are never linked
 * publicly, and can only be streamed by the owning worker or an administrator.
 */
class DocumentController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly NotificationDispatcher $notifications) {}

    public function index(): View
    {
        $profile = $this->profile();

        return view('worker.documents', [
            'profile' => $profile,
            'documents' => $profile->documents()->latest()->get(),
            'types' => DocumentType::options(),
            'onboarding' => $this->onboarding($profile),
            'maxKb' => config('shiftlink.uploads.documents.max_kb'),
            'allowed' => config('shiftlink.uploads.documents.mimes'),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $profile = $this->profile();
        $file = $request->file('document');

        // Randomised private filename: the original name is never used on disk.
        $path = $file->storeAs(
            'worker-documents/'.$profile->id,
            Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension()),
            'local'
        );

        DB::transaction(function () use ($request, $profile, $file, $path) {
            WorkerDocument::create([
                'worker_profile_id' => $profile->id,
                'type' => $request->input('type'),
                'title' => $request->input('title'),
                'file_path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 190, ''),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'reference_number' => $request->input('reference_number') ?: null,
                'status' => DocumentStatus::Pending->value,
                'expires_on' => $request->input('expires_on'),
            ]);
        });

        return redirect()
            ->route('worker.documents.index')
            ->with('status', 'Document uploaded. It will be reviewed by ShiftLink TZ.');
    }

    /** Submit the uploaded documents for administrator review. */
    public function submitForVerification(): RedirectResponse
    {
        $profile = $this->profile();

        if ($profile->documents()->count() === 0) {
            return back()->with('error', 'Upload at least one identity document before submitting for verification.');
        }

        if ($profile->verification_status === VerificationStatus::Verified) {
            return back()->with('status', 'Your identity is already verified.');
        }

        $profile->forceFill([
            'verification_status' => VerificationStatus::Pending->value,
            'verification_submitted_at' => now(),
        ])->save();

        $this->notifications->toAdmins(
            NotificationEventKey::AdminVerificationQueued,
            'Worker verification queued',
            $profile->user->name.' submitted documents for verification.',
            route('admin.verifications.show', $profile),
        );

        RecalculateWorkerMatches::dispatch($profile->id, 'worker_documents_submitted');

        return redirect()
            ->route('worker.documents.index')
            ->with('status', 'Your documents are with the ShiftLink TZ verification team.');
    }

    public function download(WorkerDocument $document): StreamedResponse
    {
        $this->authorize('download', $document);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(WorkerDocument $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $path = $document->file_path;

        DB::transaction(function () use ($document) {
            $document->delete();
        });

        Storage::disk('local')->delete($path);

        return redirect()
            ->route('worker.documents.index')
            ->with('status', 'Document removed.');
    }
}
