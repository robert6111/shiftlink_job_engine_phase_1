<?php

namespace App\Http\Controllers\Employer;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\EmployerDocument;
use App\Models\Location;
use App\Models\WorkCategory;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly AuditLogger $audit) {}

    public function edit(): View
    {
        $employer = $this->employer();
        $employer->load(['location', 'category', 'owner', 'verifications.reviewer', 'documents.reviewer']);

        return view('employer.company.edit', [
            'employer' => $employer,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'categories' => WorkCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'documentTypes' => EmployerDocument::TYPES,
            'canManage' => request()->user()->can('update', $employer),
            'maxKb' => config('shiftlink.uploads.documents.max_kb'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('update', $employer);

        $validated = $request->validate([
            'trading_name' => ['nullable', 'string', 'max:160'],
            'work_category_id' => ['nullable', Rule::exists('work_categories', 'id')->where('is_active', true)],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'area' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'url', 'max:190'],
            'about' => ['nullable', 'string', 'max:2000'],
            'company_size' => ['nullable', 'string', 'max:40'],
            'established_year' => ['nullable', 'integer', 'min:1900', 'max:'.date('Y')],
            'contact_person_name' => ['required', 'string', 'max:120'],
            'contact_person_role' => ['nullable', 'string', 'max:100'],
            'contact_person_email' => ['required', 'email:rfc', 'max:190'],
            'contact_person_phone' => ['required', 'string', 'max:20'],
            'document' => ['nullable', 'file', 'max:'.config('shiftlink.uploads.documents.max_kb'),
                'mimes:'.implode(',', config('shiftlink.uploads.documents.mimes')),
                'mimetypes:'.implode(',', config('shiftlink.uploads.documents.mime_types'))],
            'document_type' => ['nullable', 'required_with:document', Rule::in(array_keys(EmployerDocument::TYPES))],
        ]);

        $before = $employer->only(array_keys($validated));

        $employer->update(collect($validated)->except(['document', 'document_type'])->all());

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $path = $file->storeAs(
                'employer-documents/'.$employer->id,
                Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension()),
                'local'
            );

            EmployerDocument::create([
                'employer_id' => $employer->id,
                'uploaded_by' => $request->user()->id,
                'type' => $validated['document_type'],
                'title' => EmployerDocument::TYPES[$validated['document_type']],
                'file_path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 190, ''),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'status' => DocumentStatus::Pending->value,
            ]);
        }

        $this->audit->log(
            action: \App\Enums\AuditAction::EmployerCorrectionRequested,
            entity: $employer,
            summary: 'Company profile updated',
            before: $before,
            after: $employer->only(array_keys($before)),
        );

        return redirect()
            ->route('employer.company.edit')
            ->with('status', 'Company profile saved.');
    }
}
