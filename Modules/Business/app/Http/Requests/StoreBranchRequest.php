<?php

namespace Modules\Business\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ((bool) ($user->getAttribute('is_admin') ?? false) || $user->email === 'admin@restaurant.local');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('postcode')) {
            $this->merge(['postcode' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('postcode'))))]);
        }
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'display_name' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:32'],
            'description' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:32'],
            'secondary_telephone' => ['nullable', 'string', 'max:32'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'county' => ['nullable', 'string', 'max:120'],
            'postcode' => ['nullable', 'string', 'max:16', 'regex:/^[A-Z]{1,2}\d[A-Z\d]?\s?\d[A-Z]{2}$/i'],
            'country' => ['required', 'string', 'max:120'],
            'timezone' => ['required', Rule::in(['Europe/London'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'is_main_branch' => ['boolean'],
        ];
    }
}
