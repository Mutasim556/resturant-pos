<?php

namespace Modules\Business\Services;

use Illuminate\Validation\ValidationException;

class RefundBasisService
{
    /**
     * Calculate authoritative refund basis from an immutable financial snapshot.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, int>  $selectedQuantities  Map of line id => quantity to refund
     * @param  int|null  $verifiedPaidPence
     * @param  int  $previouslyRefundedPence
     * @param  array<string, int>  $previouslyRefundedQuantities  Map of line id => already refunded qty
     * @return array<string, mixed>
     */
    public function calculate(
        array $snapshot,
        array $selectedQuantities,
        ?int $verifiedPaidPence,
        int $previouslyRefundedPence = 0,
        array $previouslyRefundedQuantities = []
    ): array {
        $refundGrossPence = 0;

        foreach ($snapshot['lines'] ?? [] as $line) {
            $id = (string) $line['id'];
            $reqQty = (int) ($selectedQuantities[$id] ?? 0);
            if ($reqQty <= 0) {
                continue;
            }

            $origQty = (int) $line['quantity'];
            $prevQty = (int) ($previouslyRefundedQuantities[$id] ?? 0);
            $remainingQty = $origQty - $prevQty;

            if ($reqQty > $remainingQty) {
                throw ValidationException::withMessages([
                    'quantity' => "EXCESS_REFUND_QUANTITY: Requested {$reqQty} for '{$id}' exceeds remaining eligible quantity ({$remainingQty}).",
                ]);
            }

            $unitValues = $line['unit_values_pence'] ?? [];
            for ($i = $prevQty; $i < $prevQty + $reqQty; $i++) {
                $refundGrossPence += (int) ($unitValues[$i] ?? 0);
            }
        }

        if ($verifiedPaidPence === null) {
            return [
                'snapshot_id' => $snapshot['snapshot_id'] ?? null,
                'calculated_item_basis_pence' => $refundGrossPence,
                'refundable_payment_status' => 'UNRESOLVED_PAYMENT_EVIDENCE',
                'remaining_paid_authority_pence' => null,
            ];
        }

        $remainingPaidAuthority = max(0, $verifiedPaidPence - $previouslyRefundedPence);
        if ($refundGrossPence > $remainingPaidAuthority) {
            throw ValidationException::withMessages([
                'amount' => "EXCESS_REFUND_AMOUNT: Requested refund ({$refundGrossPence}p) exceeds remaining paid authority ({$remainingPaidAuthority}p).",
            ]);
        }

        return [
            'snapshot_id' => $snapshot['snapshot_id'] ?? null,
            'calculated_item_basis_pence' => $refundGrossPence,
            'refundable_payment_status' => 'AUTHORISED_PREVIEW',
            'remaining_paid_authority_pence' => $remainingPaidAuthority - $refundGrossPence,
        ];
    }
}
