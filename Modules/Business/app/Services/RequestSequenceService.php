<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RequestSequence;

class RequestSequenceService
{
    public function accept(string $principalType, string $principalId, int $generation, int $sequence): void
    {
        if ($sequence <= 0) {
            throw ValidationException::withMessages(['sequence' => 'Sequence must be a positive integer.']);
        }

        DB::transaction(function () use ($principalType, $principalId, $generation, $sequence): void {
            $state = RequestSequence::query()
                ->where('principal_type', $principalType)
                ->where('principal_id', $principalId)
                ->where('credential_generation', $generation)
                ->lockForUpdate()
                ->first();

            if (! $state) {
                RequestSequence::query()->create([
                    'principal_type' => $principalType,
                    'principal_id' => $principalId,
                    'credential_generation' => $generation,
                    'last_sequence' => $sequence,
                    'updated_at' => now('UTC'),
                ]);

                return;
            }

            if ($sequence <= $state->last_sequence) {
                throw ValidationException::withMessages([
                    'sequence' => "Replay or out-of-order sequence detected ({$sequence} <= {$state->last_sequence}).",
                ]);
            }

            $state->update([
                'last_sequence' => $sequence,
                'updated_at' => now('UTC'),
            ]);
        });
    }
}
