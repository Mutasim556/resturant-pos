<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Business\Models\AuditEvent;

class AuditService
{
    public function __construct(
        protected AuditRedactionService $redactor
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes): AuditEvent
    {
        return AuditEvent::query()->create([
            'business_id' => $attributes['business_id'] ?? null,
            'branch_id' => $attributes['branch_id'] ?? null,
            'counter_id' => $attributes['counter_id'] ?? null,
            'device_id' => $attributes['device_id'] ?? null,
            'actor_user_id' => $attributes['actor_user_id'] ?? Auth::id(),
            'module' => $attributes['module'] ?? 'system',
            'event_type' => $attributes['event_type'],
            'action' => $attributes['action'] ?? 'recorded',
            'subject_type' => $attributes['subject_type'] ?? null,
            'subject_id' => $attributes['subject_id'] ?? null,
            'event_status' => $attributes['event_status'] ?? 'success',
            'severity' => $attributes['severity'] ?? 'information',
            'description' => $attributes['description'] ?? $attributes['event_type'],
            'previous_values' => $this->redactor->redact($attributes['previous_values'] ?? null),
            'new_values' => $this->redactor->redact($attributes['new_values'] ?? null),
            'metadata' => $this->redactor->redact($attributes['metadata'] ?? null),
            'reason' => $attributes['reason'] ?? null,
            'correlation_id' => $attributes['correlation_id'] ?? null,
            'occurred_at' => $attributes['occurred_at'] ?? now('UTC'),
            'created_at' => now('UTC'),
        ]);
    }
}
