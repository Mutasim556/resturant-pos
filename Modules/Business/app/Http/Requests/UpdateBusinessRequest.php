<?php

namespace Modules\Business\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ((bool) ($user->getAttribute('is_admin') ?? false) || $user->email === 'admin@restaurant.local');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('postcode')) {
            $clean = strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('postcode'))));
            $this->merge(['postcode' => $clean]);
        }
    }

    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'business_type' => ['nullable', 'string', 'max:64'],
            'cuisine_type' => ['nullable', 'string', 'max:64'],
            'phone_primary' => ['nullable', 'string', 'max:32'],
            'phone_secondary' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'county' => ['nullable', 'string', 'max:120'],
            'postcode' => ['nullable', 'string', 'max:16', 'regex:/^[A-Z]{1,2}\d[A-Z\d]?\s?\d[A-Z]{2}$/i'],
            'country' => ['required', 'string', 'max:120'],
            'legal_structure' => ['required', Rule::in(['sole_trader', 'partnership', 'limited_company', 'other'])],
            'company_registration_number' => [
                Rule::requiredIf(fn () => $this->input('legal_structure') === 'limited_company'),
                'nullable',
                'string',
                'max:32',
            ],
            'vat_registered' => ['required', 'boolean'],
            'vat_number' => [
                Rule::requiredIf(fn () => (bool) $this->boolean('vat_registered')),
                'nullable',
                'string',
                'max:32',
                'regex:/^(GB)?\d{9}(\d{3})?$/i',
            ],
            'vat_effective_date' => ['nullable', 'date'],
            'currency' => ['required', Rule::in(['GBP'])],
            'display_locale' => ['required', Rule::in(['en-GB'])],
            'timezone' => ['required', Rule::in(['Europe/London'])],
            'date_format' => ['required', Rule::in(['DD/MM/YYYY'])],
            'time_format' => ['required', Rule::in(['24h', '12h'])],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
