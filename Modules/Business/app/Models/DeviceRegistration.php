<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceRegistration extends Model
{
    use HasUlids;

    protected $fillable = [
        'device_id',
        'business_id',
        'pairing_code_digest',
        'client_proof_digest',
        'status',
        'expires_at',
        'consumed_at',
        'requested_at',
        'requested_metadata',
        'approved_at',
        'approved_by',
        'rejected_at',
        'rejected_by',
        'attempt_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'requested_at' => 'datetime',
            'requested_metadata' => 'array',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'attempt_count' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
