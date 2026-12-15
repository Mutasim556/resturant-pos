<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServerNode extends Model
{
    use HasUlids;

    protected $fillable = [
        'business_id',
        'branch_id',
        'code',
        'name',
        'node_type',
        'status',
        'credential_generation',
        'last_authenticated_at',
        'suspended_at',
        'revoked_at',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'credential_generation' => 'integer',
            'last_authenticated_at' => 'datetime',
            'suspended_at' => 'datetime',
            'revoked_at' => 'datetime',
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

    public function credentials(): HasMany
    {
        return $this->hasMany(NodeCredential::class);
    }
}
