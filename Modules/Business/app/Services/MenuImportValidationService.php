<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Business\Models\RestaurantAllergenReviewRequest;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantMenuImportBatch;
use Modules\Business\Models\RestaurantMenuImportCandidate;
use Modules\Business\Models\RestaurantMenuImportCorrection;
use Modules\Business\Models\RestaurantMenuImportIssue;
use Modules\Business\Models\RestaurantProduct;

class MenuImportValidationService
{
    public function validateBatch(RestaurantMenuImportBatch $batch): array
    {
        return DB::transaction(function () use ($batch): array {
            $batch->issues()->delete();

            $candidates = $batch->candidates()->get();
            $seenSkus = [];
            $errorCount = 0;
            $warningCount = 0;
            $missingPriceCount = 0;

            foreach ($candidates as $candidate) {
                $data = $candidate->effective_data ?? [];
                $rowErrors = 0;
                $rowWarnings = 0;

                if ($candidate->mapping_action === 'skip') {
                    $candidate->update([
                        'change_type' => 'skipped',
                        'validation_status' => 'valid',
                    ]);
                    continue;
                }

                // 1. Auto-map existing catalogue entities by SKU or exact name
                $this->autoMapCandidate($batch, $candidate, $data);

                // 2. Required name check
                $name = trim((string) ($data['name'] ?? ''));
                if ($name === '' && in_array($candidate->entity_type, ['category', 'product', 'variant', 'modifier_group', 'modifier_option', 'combo'], true)) {
                    $this->recordIssue($batch, $candidate, RestaurantMenuImportIssue::SEVERITY_ERROR, 'MISSING_REQUIRED_FIELD', 'name', null, 'Name is required.', 'Provide a valid name for this record.');
                    $rowErrors++;
                }

                // 3. Duplicate SKU check within batch
                $sku = trim((string) ($data['sku'] ?? ''));
                if ($sku !== '') {
                    if (isset($seenSkus[$sku])) {
                        $this->recordIssue($batch, $candidate, RestaurantMenuImportIssue::SEVERITY_ERROR, 'DUPLICATE_IDENTIFIER', 'sku', $sku, "Duplicate SKU '{$sku}' within import batch.", 'Assign a unique SKU or map to the existing product.');
                        $candidate->update(['change_type' => 'duplicate']);
                        $rowErrors++;
                    }
                    $seenSkus[$sku] = $candidate->id;
                }

                // 4. Price validation for sellable items
                if (in_array($candidate->entity_type, ['product', 'variant', 'combo', 'price'], true)) {
                    $pricePence = $data['price_pence'] ?? null;
                    if ($pricePence === null || $pricePence === '') {
                        $this->recordIssue($batch, $candidate, RestaurantMenuImportIssue::SEVERITY_ERROR, 'MISSING_PRICE', 'price_pence', null, "Missing price for '{$name}'. Do not assume £0.00 or copy from another item.", 'Enter an exact GBP price with supporting source evidence.');
                        $rowErrors++;
                        $missingPriceCount++;
                    } elseif ((int) $pricePence < 0) {
                        $this->recordIssue($batch, $candidate, RestaurantMenuImportIssue::SEVERITY_ERROR, 'NEGATIVE_PRICE', 'price_pence', (string) $pricePence, 'Price cannot be negative.', 'Provide a non-negative integer pence price.');
                        $rowErrors++;
                    } elseif ($candidate->corrected_data !== null && ! $candidate->is_price_verified) {
                        $this->recordIssue($batch, $candidate, RestaurantMenuImportIssue::SEVERITY_WARNING, 'UNVERIFIED_PRICE_CORRECTION', 'price_pence', (string) $pricePence, 'Manually corrected price has not been verified.', 'Verify the price with a supporting source reference.');
                        $rowWarnings++;
                    }
                }

                // 5. Food safety gate for products/combos
                if (in_array($candidate->entity_type, ['product', 'combo'], true)) {
                    $safetyStatus = $this->resolveFoodSafetyStatus($batch->business_id, $candidate->mapped_entity_id);
                    $candidate->food_safety_status = $safetyStatus;
                    if ($safetyStatus !== 'approved') {
                        $this->recordIssue($batch, $candidate, RestaurantMenuImportIssue::SEVERITY_WARNING, 'MISSING_ALLERGEN_APPROVAL', 'food_safety_status', $safetyStatus, 'Product does not have an approved R043 allergen assessment. It cannot be published to customer-facing menus until approved.', 'Complete recipe and allergen approval in Food Safety > Allergen Approvals.');
                        $rowWarnings++;
                    }
                }

                $status = $rowErrors > 0 ? 'error' : ($rowWarnings > 0 ? 'warning' : 'valid');
                $candidate->update([
                    'validation_status' => $status,
                    'food_safety_status' => $candidate->food_safety_status,
                ]);

                $errorCount += $rowErrors;
                $warningCount += $rowWarnings;
            }

            $batchStatus = $errorCount > 0
                ? RestaurantMenuImportBatch::STATUS_VALIDATION_FAILED
                : RestaurantMenuImportBatch::STATUS_READY_FOR_DRAFT_APPLICATION;

            $metrics = [
                'candidate_count' => $candidates->count(),
                'error_count' => $errorCount,
                'warning_count' => $warningCount,
                'missing_price_count' => $missingPriceCount,
            ];

            $batch->update([
                'status' => $batchStatus,
                'summary_metrics' => $metrics,
            ]);

            return $metrics;
        });
    }

    public function applyCorrection(
        RestaurantMenuImportCandidate $candidate,
        array $updates,
        string $evidenceNote,
        bool $verifyPrice,
        ?User $actor = null
    ): RestaurantMenuImportCandidate {
        return DB::transaction(function () use ($candidate, $updates, $evidenceNote, $verifyPrice, $actor): RestaurantMenuImportCandidate {
            $oldEffective = $candidate->effective_data ?? [];
            $corrected = $candidate->corrected_data ?? [];

            foreach ($updates as $field => $newValue) {
                $oldValue = $oldEffective[$field] ?? null;
                if ($oldValue !== $newValue) {
                    RestaurantMenuImportCorrection::query()->create([
                        'batch_id' => $candidate->batch_id,
                        'candidate_id' => $candidate->id,
                        'business_id' => $candidate->business_id,
                        'field_name' => (string) $field,
                        'old_value' => is_scalar($oldValue) || $oldValue === null ? (string) $oldValue : json_encode($oldValue),
                        'new_value' => is_scalar($newValue) || $newValue === null ? (string) $newValue : json_encode($newValue),
                        'evidence_note' => $evidenceNote,
                        'corrected_by' => $actor?->id,
                    ]);
                }
                $corrected[$field] = $newValue;
                $oldEffective[$field] = $newValue;
            }

            if (isset($updates['price_gbp']) && is_numeric($updates['price_gbp'])) {
                $pence = (int) round(((float) $updates['price_gbp']) * 100);
                $corrected['price_pence'] = $pence;
                $oldEffective['price_pence'] = $pence;
            }

            $candidate->update([
                'corrected_data' => $corrected,
                'effective_data' => $oldEffective,
                'is_price_verified' => $verifyPrice && trim($evidenceNote) !== '',
                'price_evidence_note' => $evidenceNote,
            ]);

            $this->validateBatch($candidate->batch);

            return $candidate->fresh();
        });
    }

    private function autoMapCandidate(RestaurantMenuImportBatch $batch, RestaurantMenuImportCandidate $candidate, array $data): void
    {
        if ($candidate->mapped_entity_id !== null) {
            return;
        }

        if ($candidate->entity_type === 'category' && ! empty($data['name'])) {
            $existing = RestaurantCategory::query()
                ->where('business_id', $batch->business_id)
                ->where('name', $data['name'])
                ->first();
            if ($existing) {
                $candidate->mapped_entity_id = (string) $existing->id;
                $candidate->mapped_entity_type = RestaurantCategory::class;
                $candidate->change_type = 'update';
                $candidate->save();
            }
        } elseif ($candidate->entity_type === 'product' && ! empty($data['sku'])) {
            $existing = RestaurantProduct::query()
                ->where('business_id', $batch->business_id)
                ->where('sku', $data['sku'])
                ->first();
            if ($existing) {
                $candidate->mapped_entity_id = (string) $existing->id;
                $candidate->mapped_entity_type = RestaurantProduct::class;
                $candidate->change_type = 'update';
                $candidate->save();
            }
        }
    }

    private function resolveFoodSafetyStatus(string $businessId, ?string $mappedProductId): string
    {
        if ($mappedProductId === null) {
            return 'unverified';
        }

        $approved = RestaurantAllergenReviewRequest::query()
            ->where('business_id', $businessId)
            ->where('status', 'approved')
            ->exists();

        return $approved ? 'approved' : 'blocked';
    }

    private function recordIssue(
        RestaurantMenuImportBatch $batch,
        RestaurantMenuImportCandidate $candidate,
        string $severity,
        string $code,
        ?string $field,
        ?string $originalValue,
        string $message,
        string $correctiveAction
    ): void {
        RestaurantMenuImportIssue::query()->create([
            'batch_id' => $batch->id,
            'candidate_id' => $candidate->id,
            'business_id' => $batch->business_id,
            'severity' => $severity,
            'issue_code' => $code,
            'field_name' => $field,
            'original_value' => $originalValue,
            'message' => $message,
            'corrective_action' => $correctiveAction,
            'source_reference' => $candidate->source_page ? "Page {$candidate->source_page}" : ($candidate->source_row ? "Row {$candidate->source_row}" : null),
        ]);
    }
}
