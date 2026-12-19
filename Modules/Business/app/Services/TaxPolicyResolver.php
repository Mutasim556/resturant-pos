<?php

namespace Modules\Business\Services;

use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RestaurantTaxClassification;
use Modules\Business\Models\RestaurantTaxRate;
use Modules\Business\Models\RestaurantVatRegistration;

class TaxPolicyResolver
{
    public const POLICY_VERSION = '1.0.0';

    public function normaliseVatNumber(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $clean = strtoupper(preg_replace('/\s+/', '', trim($raw)) ?? '');
        if (str_starts_with($clean, 'GB')) {
            $clean = substr($clean, 2);
        }
        if (! preg_match('/^(?:\d{9}|\d{12})$/', $clean)) {
            throw ValidationException::withMessages([
                'vat_number' => 'UK VAT number must be 9 or 12 digits (optional GB prefix).',
            ]);
        }

        return 'GB' . $clean;
    }

    public function assertNoOverlappingRate(
        string $businessId,
        string $treatmentCategory,
        CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $ignoreId = null
    ): void {
        $overlap = RestaurantTaxRate::query()
            ->where('business_id', $businessId)
            ->where('treatment_category', $treatmentCategory)
            ->where('status', '!=', 'withdrawn')
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($from, $to): void {
                $q->where(function ($inner) use ($to): void {
                    if ($to !== null) {
                        $inner->where('effective_from', '<', $to);
                    }
                })->where(function ($inner) use ($from): void {
                    $inner->whereNull('effective_to')
                        ->orWhere('effective_to', '>', $from);
                });
            })
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'effective_from' => "Overlapping effective-dated tax rate exists for '{$treatmentCategory}'.",
            ]);
        }
    }

    public function resolve(
        string $businessId,
        ?RestaurantTaxClassification $classification,
        string $supplyContext,
        ?CarbonInterface $at = null
    ): array {
        $instant = $at ?? now('UTC');
        $registration = RestaurantVatRegistration::query()
            ->where('business_id', $businessId)
            ->orderByDesc('version_number')
            ->first();

        $regStatus = $registration?->registration_status ?? 'unknown';
        $blockers = [];

        if ($regStatus === 'unknown' || $regStatus === 'reassessment_required') {
            $blockers[] = 'VAT registration status is unresolved.';
        }

        if (! $classification) {
            $blockers[] = 'Product tax classification is missing or unresolved.';
            return [
                'policy_version' => self::POLICY_VERSION,
                'registration_status' => $regStatus,
                'tax_treatment' => 'unknown',
                'rate_bps' => null,
                'supply_context' => $supplyContext,
                'supply_type' => 'unresolved',
                'review_status' => 'unresolved',
                'operationally_ready' => false,
                'blocking_reasons' => $blockers,
                'stage_note' => 'VAT Calculation Available in R048',
            ];
        }

        $treatment = match ($supplyContext) {
            'eat_in' => $classification->eat_in_treatment,
            'takeaway', 'collection' => $classification->takeaway_treatment,
            'delivery' => $classification->delivery_treatment,
            default => 'unknown',
        };

        if ($treatment === 'unknown') {
            $blockers[] = "Tax treatment for supply context '{$supplyContext}' is unresolved.";
        }

        if ($classification->review_status !== 'approved') {
            $blockers[] = "Accountant review required (current status: {$classification->review_status}).";
        }

        if ($classification->supply_type === 'unresolved') {
            $blockers[] = 'Single/multiple supply classification is unresolved.';
        }

        $rateRecord = RestaurantTaxRate::query()
            ->where('business_id', $businessId)
            ->where('treatment_category', $treatment)
            ->where('status', 'active')
            ->where('effective_from', '<=', $instant)
            ->where(function ($q) use ($instant): void {
                $q->whereNull('effective_to')->orWhere('effective_to', '>', $instant);
            })
            ->orderByDesc('version_number')
            ->first();

        $rateBps = $rateRecord?->rate_bps ?? match ($treatment) {
            'standard_rated' => 2000,
            'reduced_rated' => 500,
            'zero_rated' => 0,
            default => null,
        };

        return [
            'policy_version' => self::POLICY_VERSION,
            'registration_status' => $regStatus,
            'tax_treatment' => $treatment,
            'rate_bps' => $rateBps,
            'supply_context' => $supplyContext,
            'supply_type' => $classification->supply_type,
            'classification_code' => $classification->code,
            'classification_version' => $classification->version_number,
            'review_status' => $classification->review_status,
            'operationally_ready' => count($blockers) === 0,
            'blocking_reasons' => $blockers,
            'stage_note' => 'VAT Calculation Available in R048',
        ];
    }
}
