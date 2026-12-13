<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    use HasUlids;

    public const TYPES = [
        'pos_terminal',
        'mobile_pos',
        'kitchen_display',
        'customer_display',
        'admin_device',
        'collection_display',
        'kiosk',
        'branch_server',
    ];

    public const STATUSES = [
        'pending_registration',
        'pending_approval',
        'registered',
        'suspended',
        'revoked',
        'archived',
    ];

    protected $fillable = [
        'business_id',
        'branch_id',
        'counter_id',
        'code',
        'name',
        'display_name',
        'device_type',
        'description',
        'location_description',
        'status',
        'platform',
        'browser_name',
        'application_version',
        'registered_at',
        'approved_at',
        'approved_by',
        'last_seen_at',
        'suspended_at',
        'revoked_at',
        'revoked_by',
        'archived_at',
        'created_by',
        'updated_by',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'approved_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'suspended_at' => 'datetime',
            'revoked_at' => 'datetime',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(BillingCounter::class, 'counter_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(DeviceRegistration::class);
    }

    public function latestRegistration(): HasOne
    {
        return $this->hasOne(DeviceRegistration::class)->latestOfMany();
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(DeviceCredential::class);
    }
}
