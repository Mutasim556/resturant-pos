<?php

namespace Modules\Business\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasUlids;

    public const STATUSES = ['active', 'inactive', 'archived'];

    protected $fillable = [
        'business_id',
        'name',
        'slug',
        'description',
        'colour_variant',
        'icon',
        'is_system_role',
        'status',
        'version',
        'archived_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_system_role' => 'boolean',
            'version' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_has_permissions');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_has_roles')
            ->withPivot(['business_id', 'assigned_by'])
            ->withTimestamps();
    }
}
