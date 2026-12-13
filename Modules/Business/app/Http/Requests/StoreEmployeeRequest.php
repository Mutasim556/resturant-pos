<?php

namespace Modules\Business\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Business\Models\Employee;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Employee::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'employee_code' => ['nullable', 'string', 'max:32'],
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
            'create_login' => ['boolean'],
            'login_email' => ['required_if:create_login,true', 'nullable', 'email', 'max:255'],
            'login_password' => ['required_if:create_login,true', 'nullable', Password::min(8)->letters()->numbers()],
            'login_enabled' => ['boolean'],
        ];
    }
}
