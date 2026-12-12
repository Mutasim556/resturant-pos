<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    use HasUlids;

    protected $fillable = [
        'code',
        'display_name',
        'legal_name',
        'trading_name',
        'description',
        'business_type',
        'cuisine_type',
        'status',
        'logo_path',
        'dark_logo_path',
        'favicon_path',
        'primary_colour',
        'phone_primary',
        'phone_secondary',
        'email',
        'website',
        'address_line_1',
        'address_line_2',
        'city',
        'county',
        'postcode',
        'country',
        'legal_structure',
        'company_registration_number',
        'vat_registered',
        'vat_number',
        'vat_effective_date',
        'currency',
        'display_locale',
        'timezone',
        'date_format',
        'time_format',
        'version',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'vat_registered' => 'boolean',
            'vat_effective_date' => 'date',
            'version' => 'integer',
        ];
    }

    public function settings(): HasMany
    {
        return $this->hasMany(BusinessSetting::class);
    }
}
