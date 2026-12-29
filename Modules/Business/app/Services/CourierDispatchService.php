<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourierDispatchService
{
    public function ensureDefaultCouriers(int $businessId, int $branchId): void
    {
        if (DB::table('couriers')->where('branch_id', $branchId)->exists()) {
            return;
        }

        $now = now();
        DB::table('couriers')->insert([
            [
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'courier_code' => 'CR-INT-01',
                'display_name' => 'Tariq (Internal Driver)',
                'courier_type' => 'INTERNAL',
                'status' => 'AVAILABLE',
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'courier_code' => 'CR-3P-STUB',
                'display_name' => '3rd-Party Stub Courier (DEV_STUBBED)',
                'courier_type' => 'THIRD_PARTY_STUB',
                'status' => 'AVAILABLE',
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function getDispatchesState(int $businessId, int $branchId): array
    {
        $this->ensureDefaultCouriers($businessId, $branchId);

        $couriers = DB::table('couriers')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->all();

        $dispatches = DB::table('delivery_dispatches as dd')
            ->leftJoin('couriers as c', 'c.id', '=', 'dd.courier_id')
            ->select('dd.*', 'c.courier_code', 'c.display_name as courier_name', 'c.courier_type')
            ->where('dd.business_id', $businessId)
            ->where('dd.branch_id', $branchId)
            ->orderByDesc('dd.id')
            ->get()
            ->all();

        $audits = DB::table('delivery_dispatch_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(function ($a) {
                $a->metadata_json = $a->metadata_json ? json_decode($a->metadata_json, true) : null;
                return $a;
            })
            ->all();

        return [
            'couriers' => $couriers,
            'dispatches' => $dispatches,
            'audits' => $audits,
            'isolated_dev_only' => true,
        ];
    }

    public function assignDispatch(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('delivery_dispatches')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'dispatch' => $existing,
            ];
        }

        $kitchenStatus = strtoupper(trim((string) ($payload['kitchen_status'] ?? 'READY_FOR_HANDOFF')));
        if ($kitchenStatus !== 'READY_FOR_HANDOFF') {
            return [
                'status_code' => 422,
                'error' => 'ORDER_NOT_READY',
                'message' => "Order cannot be dispatched while kitchen status is {$kitchenStatus}.",
            ];
        }

        $courierId = (int) ($payload['courier_id'] ?? 0);
        if ($courierId <= 0) {
            return ['status_code' => 422, 'error' => 'COURIER_REQUIRED'];
        }

        $orderId = isset($payload['order_id']) && $payload['order_id'] !== '' ? (int) $payload['order_id'] : null;

        return DB::transaction(function () use ($businessId, $branchId, $courierId, $orderId, $payload, $operationUlid, $actorId) {
            if ($orderId !== null) {
                $activeExists = DB::table('delivery_dispatches')
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->where('order_id', $orderId)
                    ->whereIn('status', ['ASSIGNED', 'PICKED_UP', 'OUT_FOR_DELIVERY'])
                    ->lockForUpdate()
                    ->exists();

                if ($activeExists) {
                    return [
                        'status_code' => 409,
                        'error' => 'DISPATCH_ALREADY_ACTIVE',
                        'message' => 'An active dispatch already exists for this order.',
                    ];
                }
            }

            $now = now();
            $dispatchId = DB::table('delivery_dispatches')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $orderId,
                'order_number' => trim((string) ($payload['order_number'] ?? ('ORD-' . now('Europe/London')->format('Ymd') . '-' . rand(100, 999)))),
                'courier_id' => $courierId,
                'delivery_zone_id' => isset($payload['delivery_zone_id']) ? (int) $payload['delivery_zone_id'] : null,
                'guest_display_name' => trim((string) ($payload['guest_display_name'] ?? 'Delivery Guest')),
                'contact_masked' => trim((string) ($payload['contact_masked'] ?? '****0000')),
                'status' => 'ASSIGNED',
                'attempt_count' => 0,
                'dispatch_version' => 1,
                'operation_ulid' => $operationUlid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('delivery_dispatch_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'delivery_dispatch_id' => $dispatchId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'DISPATCH_ASSIGNED',
                'from_status' => null,
                'to_status' => 'ASSIGNED',
                'to_courier_id' => $courierId,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['kitchen_status' => 'READY_FOR_HANDOFF']),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'dispatch' => DB::table('delivery_dispatches')->where('id', $dispatchId)->first(),
            ];
        });
    }

    public function confirmPickup(int $businessId, int $branchId, int $dispatchId, array $payload, ?int $actorId = null): array
    {
        return $this->transitionDispatch($businessId, $branchId, $dispatchId, 'PICKED_UP', 'DISPATCH_PICKED_UP', $payload, $actorId);
    }

    public function confirmDelivery(int $businessId, int $branchId, int $dispatchId, array $payload, ?int $actorId = null): array
    {
        return $this->transitionDispatch($businessId, $branchId, $dispatchId, 'DELIVERED', 'DISPATCH_DELIVERED', $payload, $actorId);
    }

    public function recordFailedAttempt(int $businessId, int $branchId, int $dispatchId, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        return $this->transitionDispatch($businessId, $branchId, $dispatchId, 'FAILED_ATTEMPT', 'DISPATCH_FAILED_ATTEMPT', $payload, $actorId);
    }

    public function reassignCourier(int $businessId, int $branchId, int $dispatchId, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        $newCourierId = (int) ($payload['courier_id'] ?? 0);
        if ($reasonCode === '' || $newCourierId <= 0) {
            return ['status_code' => 422, 'error' => 'REASON_AND_COURIER_REQUIRED'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('delivery_dispatch_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'dispatch' => DB::table('delivery_dispatches')->where('id', $dispatchId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $dispatchId, $newCourierId, $reasonCode, $payload, $actorId, $operationUlid) {
            $dispatch = DB::table('delivery_dispatches')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $dispatchId)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                return ['status_code' => 404, 'error' => 'DISPATCH_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $dispatch->dispatch_version) {
                return ['status_code' => 409, 'error' => 'STALE_DISPATCH_VERSION'];
            }

            $now = now();
            $newVer = ((int) $dispatch->dispatch_version) + 1;
            DB::table('delivery_dispatches')->where('id', $dispatchId)->update([
                'courier_id' => $newCourierId,
                'reason_code' => $reasonCode,
                'dispatch_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('delivery_dispatch_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'delivery_dispatch_id' => $dispatchId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'DISPATCH_REASSIGNED',
                'from_status' => $dispatch->status,
                'to_status' => $dispatch->status,
                'from_courier_id' => (int) $dispatch->courier_id,
                'to_courier_id' => $newCourierId,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['reason_code' => $reasonCode]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'dispatch' => DB::table('delivery_dispatches')->where('id', $dispatchId)->first(),
            ];
        });
    }

    protected function transitionDispatch(int $businessId, int $branchId, int $dispatchId, string $toStatus, string $eventType, array $payload, ?int $actorId): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('delivery_dispatch_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'dispatch' => DB::table('delivery_dispatches')->where('id', $dispatchId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $dispatchId, $toStatus, $eventType, $payload, $actorId, $operationUlid) {
            $dispatch = DB::table('delivery_dispatches')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $dispatchId)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                return ['status_code' => 404, 'error' => 'DISPATCH_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $dispatch->dispatch_version) {
                return ['status_code' => 409, 'error' => 'STALE_DISPATCH_VERSION'];
            }

            $now = now();
            $newVer = ((int) $dispatch->dispatch_version) + 1;
            $updates = [
                'status' => $toStatus,
                'dispatch_version' => $newVer,
                'updated_at' => $now,
            ];

            if ($toStatus === 'PICKED_UP') {
                $updates['picked_up_at'] = $now;
            }
            if ($toStatus === 'DELIVERED') {
                $updates['delivered_at'] = $now;
                $updates['pod_type'] = strtoupper((string) ($payload['pod_type'] ?? 'CODE_VERIFIED'));
                $updates['pod_ref'] = trim((string) ($payload['pod_ref'] ?? 'POD-VERIFIED'));
            }
            if ($toStatus === 'FAILED_ATTEMPT') {
                $updates['attempt_count'] = ((int) $dispatch->attempt_count) + 1;
                $updates['reason_code'] = trim((string) ($payload['reason_code'] ?? 'NO_ANSWER'));
            }

            DB::table('delivery_dispatches')->where('id', $dispatchId)->update($updates);

            DB::table('delivery_dispatch_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'delivery_dispatch_id' => $dispatchId,
                'operation_ulid' => $operationUlid,
                'event_type' => $eventType,
                'from_status' => $dispatch->status,
                'to_status' => $toStatus,
                'from_courier_id' => (int) $dispatch->courier_id,
                'to_courier_id' => (int) $dispatch->courier_id,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['dispatch_version' => $newVer]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'dispatch' => DB::table('delivery_dispatches')->where('id', $dispatchId)->first(),
            ];
        });
    }
}
