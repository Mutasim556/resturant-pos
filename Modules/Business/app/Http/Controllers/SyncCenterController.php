<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\ConfigSnapshot;
use Modules\Business\Models\SyncConflict;
use Modules\Business\Models\SyncInboxEvent;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Models\SyncTransportCursor;
use Modules\Business\Services\OutboxRecoveryService;

class SyncCenterController extends Controller
{
    public function index(Request $request): Response
    {
        $pendingOutbox = SyncOutboxEvent::query()->whereIn('status', [
            SyncOutboxEvent::STATUS_PENDING,
            SyncOutboxEvent::STATUS_RETRY_SCHEDULED,
        ])->count();
        $quarantinedOutbox = SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_QUARANTINED)->count();
        $appliedInbox = SyncInboxEvent::query()->where('status', SyncInboxEvent::STATUS_APPLIED)->count();
        $openConflicts = SyncConflict::query()->where('status', 'OPEN')->count();
        $activeCursors = SyncTransportCursor::query()->count();
        $activeSnapshots = ConfigSnapshot::query()->where('status', ConfigSnapshot::STATUS_ACTIVE)->count();

        $connectivityState = 'healthy';
        if ($openConflicts > 0 || $quarantinedOutbox > 0) {
            $connectivityState = 'degraded';
        } elseif ($pendingOutbox > 0 && config('restaurant-node.mode') === 'branch_local') {
            $connectivityState = 'wan_down';
        }

        $conflicts = SyncConflict::query()
            ->orderByDesc('detected_at')
            ->limit(25)
            ->get()
            ->map(fn (SyncConflict $c): array => [
                'id' => $c->id,
                'incoming_event_id' => $c->incoming_event_id,
                'conflict_type' => $c->conflict_type,
                'aggregate_type' => $c->aggregate_type,
                'aggregate_id' => $c->aggregate_id,
                'status' => $c->status,
                'detected_at' => $c->detected_at?->toIso8601String(),
            ]);

        return Inertia::render('Business::Infrastructure/SyncCenter', [
            'connectivityState' => $connectivityState,
            'nodeMode' => (string) config('restaurant-node.mode', 'cloud'),
            'metrics' => [
                'pending_outbox' => $pendingOutbox,
                'open_conflicts' => $openConflicts,
                'applied_inbox' => $appliedInbox,
                'active_cursors' => $activeCursors,
                'active_snapshots' => $activeSnapshots,
                'quarantined_outbox' => $quarantinedOutbox,
            ],
            'conflicts' => $conflicts,
        ]);
    }

    public function recoverOutbox(OutboxRecoveryService $recoveryService): RedirectResponse
    {
        $recovered = $recoveryService->recoverExpiredClaims();

        return back()->with('success', "Recovered {$recovered} expired outbox claim(s).");
    }

    public function resolveConflict(Request $request, int $conflict): RedirectResponse
    {
        $record = SyncConflict::query()->findOrFail($conflict);
        $reason = trim((string) $request->input('resolution_reason', 'Resolved by administrator'));

        $record->update([
            'status' => 'RESOLVED',
            'resolved_at' => now('UTC'),
            'resolved_by' => $request->user()?->id,
            'resolution_reason' => $reason !== '' ? $reason : 'Resolved by administrator',
        ]);

        return back()->with('success', 'Conflict marked as resolved.');
    }
}
