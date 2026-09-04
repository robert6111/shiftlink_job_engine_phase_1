<?php

namespace App\Http\Requests\Worker;

use App\Models\WorkerAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWorker() ?? false;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in([WorkerAvailability::KIND_RECURRING, WorkerAvailability::KIND_DATE])],
            'days' => ['required_if:kind,'.WorkerAvailability::KIND_RECURRING, 'array', 'max:7'],
            'days.*' => ['integer', 'between:0,6'],
            'available_on' => ['required_if:kind,'.WorkerAvailability::KIND_DATE, 'nullable', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
        ];
    }

    public function attributes(): array
    {
        return [
            'days' => 'days of the week',
            'available_on' => 'date',
            'start_time' => 'start time',
            'end_time' => 'end time',
        ];
    }

    public function messages(): array
    {
        return [
            'days.required_if' => 'Choose at least one day of the week.',
            'available_on.required_if' => 'Choose the date you are available.',
            'end_time.different' => 'The end time must be different from the start time.',
        ];
    }
}
