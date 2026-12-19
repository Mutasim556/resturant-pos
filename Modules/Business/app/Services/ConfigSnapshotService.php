<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\BranchActiveSnapshot;
use Modules\Business\Models\Business;
use Modules\Business\Models\ConfigSnapshot;

class ConfigSnapshotService
{
    public function __construct(
        private readonly TransactionalOutboxService $outboxService,
    ) {}

    /**
     * Publish an immutable configuration snapshot bundle for a business/branch.
     *
     * @param  array<string, mixed>  $bundle
     */
    public function publish(Business $business, ?Branch $branch, array $bundle, ?User $actor = null): ConfigSnapshot
    {
        return DB::transaction(function () use ($business, $branch, $bundle, $actor): ConfigSnapshot {
            $branchId = $branch?->id;

            $latestVersion = (int) ConfigSnapshot::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $branchId)
                ->max('version');

            $nextVersion = $latestVersion + 1;
            $bundleHash = $this->outboxService->computeCanonicalHash($bundle);

            return ConfigSnapshot::query()->create([
                'snapshot_id' => (string) Str::ulid(),
                'business_id' => (string) $business->id,
                'branch_id' => $branchId ? (string) $branchId : null,
                'version' => $nextVersion,
                'bundle_hash' => $bundleHash,
                'payload' => $bundle,
                'status' => ConfigSnapshot::STATUS_PUBLISHED,
                'published_at' => now('UTC'),
                'created_by' => $actor?->id,
            ]);
        });
    }

    /**
     * Atomically activate a published snapshot for a branch (prevents mixed versions).
     */
    public function activateForBranch(ConfigSnapshot $snapshot, Branch $branch): BranchActiveSnapshot
    {
        if ($snapshot->status === ConfigSnapshot::STATUS_REVOKED) {
            throw ValidationException::withMessages(['snapshot_id' => 'Cannot activate a revoked configuration snapshot.']);
        }

        if ((string) $snapshot->business_id !== (string) $branch->business_id) {
            throw ValidationException::withMessages(['branch_id' => 'Snapshot does not belong to the branch business.']);
        }

        if (! hash_equals($snapshot->bundle_hash, $this->outboxService->computeCanonicalHash($snapshot->payload ?? []))) {
            throw ValidationException::withMessages(['bundle_hash' => 'Snapshot bundle integrity check failed.']);
        }

        return DB::transaction(function () use ($snapshot, $branch): BranchActiveSnapshot {
            $current = BranchActiveSnapshot::query()
                ->where('branch_id', $branch->id)
                ->lockForUpdate()
                ->first();

            if ($current && (int) $current->active_version > (int) $snapshot->version) {
                throw ValidationException::withMessages(['version' => 'Cannot activate a stale snapshot older than the active version.']);
            }

            if ($current) {
                ConfigSnapshot::query()
                    ->where('snapshot_id', $current->active_snapshot_id)
                    ->update(['status' => ConfigSnapshot::STATUS_SUPERSEDED]);
            }

            $now = now('UTC');
            $snapshot->update([
                'status' => ConfigSnapshot::STATUS_ACTIVE,
                'activated_at' => $now,
            ]);

            return BranchActiveSnapshot::query()->updateOrCreate(
                ['branch_id' => (string) $branch->id],
                [
                    'business_id' => (string) $branch->business_id,
                    'active_snapshot_id' => $snapshot->snapshot_id,
                    'active_version' => $snapshot->version,
                    'activated_at' => $now,
                    'updated_at' => $now,
                ]
            );
        });
    }

    public function revoke(ConfigSnapshot $snapshot): ConfigSnapshot
    {
        $snapshot->update([
            'status' => ConfigSnapshot::STATUS_REVOKED,
            'revoked_at' => now('UTC'),
        ]);

        return $snapshot->fresh();
    }
}
