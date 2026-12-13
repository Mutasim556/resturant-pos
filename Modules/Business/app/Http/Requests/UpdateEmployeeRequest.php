<?php

namespace Modules\Business\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Business\Models\Employee;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Employee|null $employee */
        $employee = $this->route('employee');

        return $employee !== null && ($this->user()?->can('update', $employee) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'employee_code' => ['required', 'string', 'max:32'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'display_name' => ['nullable', 'string', 'max:160'],
            'work_email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:32'],
            'secondary_telephone' => ['nullable', 'string', 'max:32'],
            'job_title' => ['required', 'string', 'max:120'],
            'employment_type' => ['required', Rule::in(Employee::EMPLOYMENT_TYPES)],
            'employment_status' => ['required', Rule::in(Employee::EMPLOYMENT_STATUSES)],
            'joined_at' => ['nullable', 'date'],
            'left_at' => ['nullable', 'date', 'after_or_equal:joined_at'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'primary_branch_id' => ['nullable', 'string', 'max:26'],
            'additional_branch_ids' => ['nullable', 'array'],
            'additional_branch_ids.*' => ['string', 'max:26'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
