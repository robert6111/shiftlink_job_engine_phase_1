<?php

namespace App\Http\Requests\Worker;

use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWorker() ?? false;
    }

    public function rules(): array
    {
        $config = config('shiftlink.uploads.documents');

        return [
            'type' => ['required', Rule::enum(DocumentType::class)],
            'title' => ['nullable', 'string', 'max:160'],
            'reference_number' => ['nullable', 'string', 'max:60'],
            'expires_on' => ['nullable', 'date', 'after:today'],
            'document' => [
                'required', 'file',
                'max:'.$config['max_kb'],
                // Extension and MIME are both checked, so a renamed file is rejected.
                'mimes:'.implode(',', $config['mimes']),
                'mimetypes:'.implode(',', $config['mime_types']),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['document' => 'file', 'expires_on' => 'expiry date'];
    }

    public function messages(): array
    {
        $config = config('shiftlink.uploads.documents');

        return [
            'document.mimes' => 'Upload a '.strtoupper(implode(', ', $config['mimes'])).' file.',
            'document.mimetypes' => 'That file does not look like a '.strtoupper(implode(' or ', $config['mimes'])).' document.',
            'document.max' => 'The file must be smaller than '.round($config['max_kb'] / 1024).' MB.',
        ];
    }
}
