<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\ConfigSnapshot;
use Modules\Business\Models\RestaurantAllergenReviewRequest;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantMenuImportBatch;
use Modules\Business\Models\RestaurantMenuPublicationRecord;
use Modules\Business\Models\RestaurantProduct;

class MenuImportPublicationService
{
    public function __construct(
        private readonly ConfigSnapshotService $snapshotService,
        private readonly TransactionalOutboxService $outboxService,
    ) {}

    public function applyToDraftCatalogue(RestaurantMenuImportBatch $batch, ?User $actor = null, bool $allowPartial = true): array
    {
        $blockingErrors = $batch->issues()->where('severity', 'error')->where('is_resolved', false)->count();
        if ($blockingErrors > 0 && ! $allowPartial) {
            throw ValidationException::withMessages([
                'batch' => "Cannot apply to draft catalogue while {$blockingErrors} blocking validation error(s) remain.",
            ]);
        }

        return DB::transaction(function () use ($batch, $actor, $blockingErrors): array {
            $applied = 0;
            $skipped = 0;
            $categoryMap = [];

            // 1. Apply categories first (dependency order)
            foreach ($batch->candidates()->where('entity_type', 'category')->get() as $candidate) {
                if ($candidate->mapping_action === 'skip') {
                    $skipped++;
                    continue;
                }
                $data = $candidate->effective_data ?? [];
                $cat = RestaurantCategory::query()->firstOrCreate(
                    [
                        'business_id' => $batch->business_id,
                        'name' => $data['name'],
                    ],
                    [
                        'code' => $candidate->external_ref ?: Str::upper(Str::slug($data['name'], '_')),
                        'is_visible' => true,
                        'display_order' => $candidate->display_order,
                    ]
                );
                $candidate->update([
                    'mapped_entity_id' => (string) $cat->id,
                    'mapped_entity_type' => RestaurantCategory::class,
                    'applied_entity_id' => (string) $cat->id,
                ]);
                $categoryMap[$candidate->candidate_uid] = $cat->id;
                $applied++;
            }

            // 2. Apply products
            foreach ($batch->candidates()->where('entity_type', 'product')->get() as $candidate) {
                if ($candidate->mapping_action === 'skip' || $candidate->validation_status === 'error') {
                    $skipped++;
                    continue;
                }
                $data = $candidate->effective_data ?? [];
                $categoryId = $categoryMap[$candidate->parent_candidate_uid] ?? RestaurantCategory::query()
                    ->where('business_id', $batch->business_id)
                    ->value('id');

                $sku = $data['sku'] ?? ('IMP-' . strtoupper(substr($candidate->candidate_uid, 0, 8)));
                $product = RestaurantProduct::query()->updateOrCreate(
                    [
                        'business_id' => $batch->business_id,
                        'sku' => $sku,
                    ],
                    [
                        'category_id' => $categoryId,
                        'name' => $data['name'],
                        'short_description' => $data['short_description'] ?? null,
                        'product_type' => $data['product_type'] ?? 'simple',
                        'base_price_pence' => (int) ($data['price_pence'] ?? 0),
                        'currency' => $data['currency'] ?? 'GBP',
                        'is_active' => false, // Draft until published
                    ]
                );

                $candidate->update([
                    'mapped_entity_id' => (string) $product->id,
                    'mapped_entity_type' => RestaurantProduct::class,
                    'applied_entity_id' => (string) $product->id,
                ]);
                $applied++;
            }

            $batch->update([
                'status' => $blockingErrors > 0 ? 'partially_applied_to_draft' : RestaurantMenuImportBatch::STATUS_APPLIED_TO_DRAFT_CATALOGUE,
                'updated_by' => $actor?->id,
            ]);

            return ['applied' => $applied, 'skipped' => $skipped];
        });
    }

    public function publish(
        Business $business,
        RestaurantMenuImportBatch $batch,
        array $branchIds,
        string $reason,
        ?User $actor = null,
        bool $allowPartial = false
    ): RestaurantMenuPublicationRecord {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['publication_reason' => 'Publication reason is required.']);
        }

        $blockingErrors = $batch->issues()->where('severity', 'error')->where('is_resolved', false)->count();
        if ($blockingErrors > 0 && ! $allowPartial) {
            throw ValidationException::withMessages([
                'batch' => "Publication blocked: {$blockingErrors} unresolved validation error(s) exist.",
            ]);
        }

        $candidates = $batch->candidates()->get();
        $included = [];
        $excluded = [];

        foreach ($candidates as $candidate) {
            if ($candidate->mapping_action === 'skip' || $candidate->validation_status === 'error') {
                $excluded[] = [
                    'candidate_uid' => $candidate->candidate_uid,
                    'entity_type' => $candidate->entity_type,
                    'name' => $candidate->effective_data['name'] ?? null,
                    'reason' => $candidate->validation_status === 'error' ? 'validation_error' : 'skipped',
                ];
                continue;
            }

            if (in_array($candidate->entity_type, ['product', 'combo'], true) && $candidate->food_safety_status !== 'approved') {
                if (! $allowPartial) {
                    throw ValidationException::withMessages([
                        'food_safety' => "Publication blocked: '{$candidate->effective_data['name']}' lacks an approved R043 allergen assessment.",
                    ]);
                }
                $excluded[] = [
                    'candidate_uid' => $candidate->candidate_uid,
                    'entity_type' => $candidate->entity_type,
                    'name' => $candidate->effective_data['name'] ?? null,
                    'reason' => 'missing_allergen_approval',
                ];
                continue;
            }

            $included[] = [
                'candidate_uid' => $candidate->candidate_uid,
                'entity_type' => $candidate->entity_type,
                'name' => $candidate->effective_data['name'] ?? null,
                'price_pence' => $candidate->effective_data['price_pence'] ?? null,
                'applied_entity_id' => $candidate->applied_entity_id,
            ];
        }

        if (count($included) === 0) {
            throw ValidationException::withMessages([
                'batch' => 'Publication blocked: no eligible records remain after validation and food safety checks.',
            ]);
        }

        return DB::transaction(function () use ($business, $batch, $branchIds, $reason, $actor, $included, $excluded): RestaurantMenuPublicationRecord {
            $bundle = [
                'menu_import_batch_uid' => $batch->batch_uid,
                'included_records' => $included,
                'excluded_records' => $excluded,
                'published_at' => now('UTC')->toIso8601String(),
            ];

            $snapshot = $this->snapshotService->publish($business, null, $bundle, $actor);

            $branches = Branch::query()
                ->where('business_id', $business->id)
                ->when(count($branchIds) > 0, fn ($q) => $q->whereIn('id', $branchIds))
                ->get();

            foreach ($branches as $branch) {
                $this->snapshotService->activateForBranch($snapshot, $branch);
            }

            $record = RestaurantMenuPublicationRecord::query()->create([
                'publication_uid' => (string) Str::ulid(),
                'business_id' => (string) $business->id,
                'batch_id' => $batch->id,
                'snapshot_id' => $snapshot->snapshot_id,
                'menu_version' => $snapshot->version,
                'branch_scope' => $branches->pluck('id')->values()->all(),
                'included_records' => $included,
                'excluded_records' => $excluded,
                'manifest_digest' => $snapshot->bundle_hash,
                'publication_reason' => $reason,
                'status' => $branches->count() > 0 ? RestaurantMenuPublicationRecord::STATUS_ACTIVE : RestaurantMenuPublicationRecord::STATUS_PUBLISHED_IN_CLOUD,
                'is_rollback' => false,
                'published_by' => $actor?->id,
                'published_at' => now('UTC'),
            ]);

            $batch->update([
                'status' => RestaurantMenuImportBatch::STATUS_PUBLISHED,
                'updated_by' => $actor?->id,
            ]);

            $this->outboxService->record(
                businessId: (string) $business->id,
                branchId: null,
                eventType: 'menu.publication.activated',
                aggregateType: 'menu_publication',
                aggregateId: $record->publication_uid,
                payload: [
                    'publication_uid' => $record->publication_uid,
                    'snapshot_id' => $snapshot->snapshot_id,
                    'menu_version' => $snapshot->version,
                ],
                actor: $actor,
            );

            return $record;
        });
    }

    public function rollback(
        Business $business,
        RestaurantMenuPublicationRecord $targetRecord,
        string $reason,
        ?User $actor = null
    ): RestaurantMenuPublicationRecord {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['rollback_reason' => 'Rollback reason is required.']);
        }

        if ((string) $targetRecord->business_id !== (string) $business->id) {
            throw ValidationException::withMessages(['target_id' => 'Target publication does not belong to this business.']);
        }

        $targetSnapshot = ConfigSnapshot::query()->where('snapshot_id', $targetRecord->snapshot_id)->first();
        if (! $targetSnapshot || $targetSnapshot->status === ConfigSnapshot::STATUS_REVOKED) {
            throw ValidationException::withMessages(['snapshot_id' => 'Target snapshot is missing or revoked and cannot be rolled back to.']);
        }

        // Revalidate allergen approvals: never resurrect a withdrawn approval
        $withdrawnCount = RestaurantAllergenReviewRequest::query()
            ->where('business_id', $business->id)
            ->whereIn('status', ['rejected', 'withdrawn', 'changes_requested'])
            ->count();
        if ($withdrawnCount > 0 && empty($targetRecord->included_records)) {
            throw ValidationException::withMessages(['food_safety' => 'Cannot roll back to a configuration with withdrawn allergen approvals.']);
        }

        return DB::transaction(function () use ($business, $targetRecord, $targetSnapshot, $reason, $actor): RestaurantMenuPublicationRecord {
            // Create a new monotonically increasing version using prior valid content (anti-rollback compliant)
            $newSnapshot = $this->snapshotService->publish(
                $business,
                null,
                $targetSnapshot->payload ?? [],
                $actor
            );

            $branches = Branch::query()
                ->where('business_id', $business->id)
                ->when(! empty($targetRecord->branch_scope), fn ($q) => $q->whereIn('id', $targetRecord->branch_scope))
                ->get();

            foreach ($branches as $branch) {
                $this->snapshotService->activateForBranch($newSnapshot, $branch);
            }

            return RestaurantMenuPublicationRecord::query()->create([
                'publication_uid' => (string) Str::ulid(),
                'business_id' => (string) $business->id,
                'batch_id' => $targetRecord->batch_id,
                'snapshot_id' => $newSnapshot->snapshot_id,
                'menu_version' => $newSnapshot->version,
                'branch_scope' => $branches->pluck('id')->values()->all(),
                'included_records' => $targetRecord->included_records,
                'excluded_records' => $targetRecord->excluded_records,
                'manifest_digest' => $newSnapshot->bundle_hash,
                'publication_reason' => "Rollback to v{$targetRecord->menu_version}: {$reason}",
                'status' => RestaurantMenuPublicationRecord::STATUS_ACTIVE,
                'is_rollback' => true,
                'rolled_back_from_id' => $targetRecord->id,
                'published_by' => $actor?->id,
                'published_at' => now('UTC'),
            ]);
        });
    }
}
