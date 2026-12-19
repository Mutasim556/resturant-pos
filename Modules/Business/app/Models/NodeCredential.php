<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NodeCredential extends Model
{
    use HasUlids;

    protected $fillable = [
        'server_node_id',
        'credential_digest',
        'generation',
        'status',
        'expires_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function serverNode(): BelongsTo
    {
        return $this->belongsTo(ServerNode::class);
    }
}
