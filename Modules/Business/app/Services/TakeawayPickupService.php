<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TakeawayPickupService
{
    public function ensureDefaultSlots(int $businessId, int $branchId, string $date): void
    {
        $hasSlots = DB::table('pickup_slots')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->whereDate('slot_start_at', $date)
            ->exists();

        if ($hasSlots) {
            return;
        }

        $now = now();
        $windows = [
            ['18:00:00', '18:15:00'],
            ['18:15:00', '18:30:00'],
            ['18:30:00', '18:45:00'],
        ];

        foreach ($windows as [$start, $end]) {
            DB::table('pickup_slots')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'slot_start_at' => "{$date} {$start}",
                'slot_end_at' => "{$date} {$end}",
                'max_orders' => 5,
                'booked_orders' => 0,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function getPickups(int $businessId, int $branchId, ?string $date = null): array
    {
        $targetDate = $date ?: now('Europe/London')->toDateString();
        $this->ensureDefaultSlots($businessId, $branchId, $targetDate);

        $slots = DB::table('pickup_slots')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->whereDate('slot_start_at', $targetDate)
            ->orderBy('slot_start_at')
            ->get()
            ->all();

        $pickups = DB::table('pickup_orders')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->get()
            ->all();

        $audits = DB::table('pickup_handoff_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(function ($row) {
                $row->metadata_json = $row->metadata_json ? json_decode($row->metadata_json, true) : null;
                return $row;
            })
            ->all();

        return [
            'date' => $targetDate,
            'slots' => $slots,
            'pickups' => $pickups,
            'audits' => $audits,
            'isolated_dev_only' => true,
        ];
    }

    public function bookPickup(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('pickup_orders')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'pickup' => $existing,
            ];
        }

        $slotId = isset($payload['pickup_slot_id']) && $payload['pickup_slot_id'] !== '' ? (int) $payload['pickup_slot_id'] : null;
        $pickupMode = strtoupper((string) ($payload['pickup_mode'] ?? ($slotId ? 'SCHEDULED' : 'ASAP')));
        $guestName = trim((string) ($payload['guest_display_name'] ?? 'Collection Guest'));
        $contactMasked = trim((string) ($payload['contact_masked'] ?? '****0000'));
        $orderNumber = trim((string) ($payload['order_number'] ?? ('ORD-' . now('Europe/London')->format('Ymd') . '-' . rand(100, 999))));
        $deviceId = (string) ($payload['device_id'] ?? 'pos-browser');

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $slotId,
            $pickupMode,
            $guestName,
            $contactMasked,
            $orderNumber,
            $payload,
            $operationUlid,
            $actorId,
            $deviceId
        ) {
            if ($slotId !== null) {
                $slot = DB::table('pickup_slots')
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->where('id', $slotId)
                    ->lockForUpdate()
                    ->first();

                if (! $slot) {
                    return ['status_code' => 404, 'error' => 'SLOT_NOT_FOUND'];
                }

                if ((int) $slot->booked_orders >= (int) $slot->max_orders) {
                    return [
                        'status_code' => 422,
                        'error' => 'SLOT_CAPACITY_FULL',
                        'message' => 'Selected collection slot is full.',
                    ];
                }

                DB::table('pickup_slots')
                    ->where('id', $slotId)
                    ->update([
                        'booked_orders' => ((int) $slot->booked_orders) + 1,
                        'updated_at' => now(),
                    ]);
            }

            $now = now();
            $code = 'PKP-' . strtoupper(substr((string) Str::ulid(), -4));
            $initialStatus = strtoupper((string) ($payload['status'] ?? 'SCHEDULED'));

            $pickupId = DB::table('pickup_orders')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => isset($payload['order_id']) ? (int) $payload['order_id'] : null,
                'order_number' => $orderNumber,
                'pickup_slot_id' => $slotId,
                'pickup_mode' => $pickupMode,
                'pickup_code' => $code,
                'guest_display_name' => $guestName,
                'contact_masked' => $contactMasked,
                'status' => $initialStatus,
                'pickup_version' => 1,
                'operation_ulid' => $operationUlid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('pickup_handoff_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'pickup_order_id' => $pickupId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PICKUP_BOOKED',
                'from_status' => null,
                'to_status' => $initialStatus,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['pickup_mode' => $pickupMode, 'pickup_slot_id' => $slotId]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'pickup' => DB::table('pickup_orders')->where('id', $pickupId)->first(),
            ];
        });
    }

    public function handoffPickup(int $businessId, int $branchId, int $pickupId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('pickup_handoff_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'pickup' => DB::table('pickup_orders')->where('id', $pickupId)->first(),
            ];
        }

        $providedCode = strtoupper(trim((string) ($payload['pickup_code'] ?? '')));

        return DB::transaction(function () use ($businessId, $branchId, $pickupId, $providedCode, $payload, $actorId, $operationUlid) {
            $pickup = DB::table('pickup_orders')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $pickupId)
                ->lockForUpdate()
                ->first();

            if (! $pickup) {
                return ['status_code' => 404, 'error' => 'PICKUP_NOT_FOUND'];
            }

            if ($pickup->status === 'HANDED_OFF') {
                return [
                    'status_code' => 409,
                    'error' => 'ALREADY_HANDED_OFF',
                    'message' => 'Order has already been handed off.',
                ];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $pickup->pickup_version) {
                return ['status_code' => 409, 'error' => 'STALE_PICKUP_VERSION'];
            }

            $now = now();
            if ($providedCode === '' || strtoupper($pickup->pickup_code) !== $providedCode) {
                DB::table('pickup_handoff_audits')->insert([
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'pickup_order_id' => $pickupId,
                    'operation_ulid' => $operationUlid,
                    'event_type' => 'PICKUP_CODE_FAILED',
                    'from_status' => $pickup->status,
                    'to_status' => $pickup->status,
                    'actor_id' => $actorId,
                    'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                    'metadata_json' => json_encode(['reason' => 'INVALID_PICKUP_CODE']),
                    'created_at' => $now,
                ]);

                return [
                    'status_code' => 422,
                    'error' => 'INVALID_PICKUP_CODE',
                    'message' => 'Pickup code does not match.',
                ];
            }

            $newVer = ((int) $pickup->pickup_version) + 1;
            DB::table('pickup_orders')->where('id', $pickupId)->update([
                'status' => 'HANDED_OFF',
                'pickup_version' => $newVer,
                'handed_off_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('pickup_handoff_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'pickup_order_id' => $pickupId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PICKUP_HANDED_OFF',
                'from_status' => $pickup->status,
                'to_status' => 'HANDED_OFF',
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['pickup_version' => $newVer]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'pickup' => DB::table('pickup_orders')->where('id', $pickupId)->first(),
            ];
        });
    }

    public function markUnclaimed(int $businessId, int $branchId, int $pickupId, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        $toStatus = strtoupper((string) ($payload['status'] ?? 'UNCLAIMED_HOLD'));
        if (! in_array($toStatus, ['UNCLAIMED_HOLD', 'UNCLAIMED_EXPIRED'], true)) {
            return ['status_code' => 422, 'error' => 'INVALID_UNCLAIMED_STATUS'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('pickup_handoff_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'pickup' => DB::table('pickup_orders')->where('id', $pickupId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $pickupId, $toStatus, $reasonCode, $payload, $actorId, $operationUlid) {
            $pickup = DB::table('pickup_orders')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $pickupId)
                ->lockForUpdate()
                ->first();

            if (! $pickup) {
                return ['status_code' => 404, 'error' => 'PICKUP_NOT_FOUND'];
            }

            $now = now();
            $newVer = ((int) $pickup->pickup_version) + 1;

            DB::table('pickup_orders')->where('id', $pickupId)->update([
                'status' => $toStatus,
                'reason_code' => $reasonCode,
                'pickup_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('pickup_handoff_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'pickup_order_id' => $pickupId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PICKUP_' . $toStatus,
                'from_status' => $pickup->status,
                'to_status' => $toStatus,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['reason_code' => $reasonCode, 'auto_refund' => false]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'auto_refund' => false,
                'pickup' => DB::table('pickup_orders')->where('id', $pickupId)->first(),
            ];
        });
    }
}
