<?php

namespace Modules\Business\Services;

use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\SyncInboxEvent;
use RuntimeException;

class SyncEventHandlerRegistry
{
    public function supports(string $eventType): bool
    {
        return in_array($eventType, [
            'infrastructure.counter.updated',
        ], true);
    }

    /**
     * Check whether required parent/dependency records exist before applying.
     */
    public function checkDependencies(SyncInboxEvent $event): ?string
    {
        if ($event->event_type === 'infrastructure.counter.updated' && $event->branch_id) {
            $branchExists = Branch::query()
                ->where('id', $event->branch_id)
                ->where('business_id', $event->business_id)
                ->exists();

            if (! $branchExists) {
                return 'MISSING_BRANCH_DEPENDENCY';
            }
        }

        return null;
    }

    /**
     * Apply the authoritative business effect inside the caller's active transaction.
     */
    public function apply(SyncInboxEvent $event): void
    {
        match ($event->event_type) {
            'infrastructure.counter.updated' => $this->applyCounterUpdated($event),
            default => throw new RuntimeException("No registered inbox handler for [{$event->event_type}]."),
        };
    }

    private function applyCounterUpdated(SyncInboxEvent $event): void
    {
        $payload = $event->payload ?? [];

        $counter = BillingCounter::query()
            ->where('id', $event->aggregate_id)
            ->where('business_id', $event->business_id)
            ->lockForUpdate()
            ->first();

        if (! $counter) {
            throw new RuntimeException("Target BillingCounter [{$event->aggregate_id}] not found.");
        }

        if ((int) $counter->version >= (int) $event->aggregate_version) {
            return;
        }

        $counter->update([
            'name' => (string) ($payload['name'] ?? $counter->name),
            'counter_type' => (string) ($payload['counter_type'] ?? $counter->counter_type),
            'status' => (string) ($payload['status'] ?? $counter->status),
            'is_default' => (bool) ($payload['is_default'] ?? $counter->is_default),
            'version' => (int) $event->aggregate_version,
        ]);
    }
}
