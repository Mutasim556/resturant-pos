<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrintBridgeService
{
    public function getPrinters(int $businessId, int $branchId): array
    {
        $printers = DB::table('printer_assignments')
            ->where('branch_id', $branchId)
            ->orderBy('printer_code')
            ->get();

        $jobs = DB::table('print_jobs')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $audits = DB::table('print_bridge_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'printers' => $printers,
            'jobs' => $jobs,
            'audits' => $audits,
        ];
    }

    public function upsertPrinter(int $businessId, int $branchId, string $printerCode, array $payload): array
    {
        return DB::transaction(function () use ($businessId, $branchId, $printerCode, $payload) {
            $existing = DB::table('printer_assignments')
                ->where('branch_id', $branchId)
                ->where('printer_code', $printerCode)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (isset($payload['version']) && (int) $payload['version'] !== (int) $existing->version) {
                    throw new HttpResponseException(response()->json([
                        'code' => 'PRINTER_VERSION_CONFLICT',
                        'message' => 'Stale printer assignment version.',
                    ], 409));
                }

                DB::table('printer_assignments')
                    ->where('id', $existing->id)
                    ->update([
                        'label' => $payload['label'] ?? $existing->label,
                        'role' => $payload['role'] ?? $existing->role,
                        'paper_width' => $payload['paper_width'] ?? $existing->paper_width,
                        'transport_mode' => $payload['transport_mode'] ?? $existing->transport_mode,
                        'drawer_kick_enabled' => array_key_exists('drawer_kick_enabled', $payload) ? (bool) $payload['drawer_kick_enabled'] : (bool) $existing->drawer_kick_enabled,
                        'assigned_register_id' => $payload['assigned_register_id'] ?? $existing->assigned_register_id,
                        'active' => array_key_exists('active', $payload) ? (bool) $payload['active'] : (bool) $existing->active,
                        'version' => (int) $existing->version + 1,
                        'updated_at' => now(),
                    ]);

                return [
                    'printer' => DB::table('printer_assignments')->where('id', $existing->id)->first(),
                ];
            }

            $id = DB::table('printer_assignments')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'printer_code' => $printerCode,
                'label' => $payload['label'] ?? $printerCode,
                'role' => $payload['role'] ?? 'RECEIPT',
                'paper_width' => $payload['paper_width'] ?? '80mm',
                'transport_mode' => $payload['transport_mode'] ?? 'DEV_SIM_BRIDGE',
                'drawer_kick_enabled' => (bool) ($payload['drawer_kick_enabled'] ?? false),
                'assigned_register_id' => $payload['assigned_register_id'] ?? null,
                'active' => (bool) ($payload['active'] ?? true),
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'printer' => DB::table('printer_assignments')->where('id', $id)->first(),
            ];
        });
    }

    public function dispatchJob(
        int $businessId,
        int $branchId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $idempotencyKey = (string) ($payload['idempotency_key'] ?? ('prt-' . Str::ulid()));
        $printerId = (int) ($payload['printer_assignment_id'] ?? 0);
        $jobKind = strtoupper(trim((string) ($payload['job_kind'] ?? 'INITIAL_PRINT')));
        $status = strtoupper(trim((string) ($payload['status'] ?? 'DISPATCHED_DEV')));

        return DB::transaction(function () use ($businessId, $branchId, $printerId, $idempotencyKey, $jobKind, $status, $payload, $actorId, $deviceId) {
            $existing = DB::table('print_jobs')
                ->where('branch_id', $branchId)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'job' => $existing,
                ];
            }

            $printer = DB::table('printer_assignments')
                ->where('id', $printerId)
                ->where('branch_id', $branchId)
                ->first();

            if (! $printer) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Printer assignment not found for branch.',
                ], 404));
            }

            $jobUlid = (string) Str::ulid();
            $payloadHash = hash('sha256', json_encode([
                'order_id' => $payload['order_id'] ?? null,
                'order_number' => $payload['order_number'] ?? null,
                'job_kind' => $jobKind,
                'printer_code' => $printer->printer_code,
            ]));

            $jobId = DB::table('print_jobs')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'printer_assignment_id' => $printer->id,
                'order_id' => $payload['order_id'] ?? null,
                'job_ulid' => $jobUlid,
                'idempotency_key' => $idempotencyKey,
                'job_kind' => $jobKind,
                'status' => $status,
                'attempt_count' => 1,
                'max_attempts' => 3,
                'payload_hash' => $payloadHash,
                'outcome_reason' => $payload['outcome_reason'] ?? null,
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('print_bridge_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'print_job_id' => $jobId,
                'printer_assignment_id' => $printer->id,
                'event_type' => 'JOB_' . $jobKind,
                'from_status' => null,
                'to_status' => $status,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['payload_hash' => $payloadHash]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'job' => DB::table('print_jobs')->where('id', $jobId)->first(),
            ];
        });
    }

    public function retryJob(
        int $businessId,
        int $branchId,
        string $jobIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        return DB::transaction(function () use ($branchId, $jobIdentifier, $payload, $actorId, $deviceId) {
            $job = $this->lockJob($branchId, $jobIdentifier);

            if ((string) $job->status === 'UNKNOWN_OUTCOME') {
                throw new HttpResponseException(response()->json([
                    'code' => 'UNKNOWN_OUTCOME_RECONCILE_REQUIRED',
                    'message' => 'Cannot blind-retry a print job in UNKNOWN_OUTCOME; reconcile-unknown is required first.',
                ], 409));
            }

            if (isset($payload['version']) && (int) $payload['version'] !== (int) $job->version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'JOB_VERSION_CONFLICT',
                    'message' => 'Stale print job version.',
                ], 409));
            }

            $fromStatus = (string) $job->status;
            DB::table('print_jobs')->where('id', $job->id)->update([
                'status' => 'DISPATCHED_DEV',
                'attempt_count' => (int) $job->attempt_count + 1,
                'version' => (int) $job->version + 1,
                'updated_at' => now(),
            ]);

            DB::table('print_bridge_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'print_job_id' => $job->id,
                'printer_assignment_id' => $job->printer_assignment_id,
                'event_type' => 'JOB_RETRIED',
                'from_status' => $fromStatus,
                'to_status' => 'DISPATCHED_DEV',
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['attempt_count' => (int) $job->attempt_count + 1]),
                'created_at' => now(),
            ]);

            return [
                'job' => DB::table('print_jobs')->where('id', $job->id)->first(),
            ];
        });
    }

    public function reconcileUnknown(
        int $businessId,
        int $branchId,
        string $jobIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $resolution = strtoupper(trim((string) ($payload['resolution'] ?? 'CONFIRMED_PRINTED')));
        if (! in_array($resolution, ['CONFIRMED_PRINTED', 'CONFIRMED_UNPRINTED'], true)) {
            throw new HttpResponseException(response()->json([
                'message' => "Unsupported resolution '{$resolution}'.",
            ], 422));
        }

        return DB::transaction(function () use ($branchId, $jobIdentifier, $resolution, $actorId, $deviceId) {
            $job = $this->lockJob($branchId, $jobIdentifier);
            $fromStatus = (string) $job->status;

            DB::table('print_jobs')->where('id', $job->id)->update([
                'status' => 'RECONCILED',
                'outcome_reason' => $resolution,
                'version' => (int) $job->version + 1,
                'updated_at' => now(),
            ]);

            DB::table('print_bridge_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'print_job_id' => $job->id,
                'printer_assignment_id' => $job->printer_assignment_id,
                'event_type' => 'UNKNOWN_RECONCILED',
                'from_status' => $fromStatus,
                'to_status' => 'RECONCILED',
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['resolution' => $resolution]),
                'created_at' => now(),
            ]);

            return [
                'job' => DB::table('print_jobs')->where('id', $job->id)->first(),
            ];
        });
    }

    public function drawerKick(
        int $businessId,
        int $branchId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $printerId = (int) ($payload['printer_assignment_id'] ?? 0);
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));

        if ($reasonCode === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'reason_code is required for drawer kick.',
            ], 422));
        }

        $printer = DB::table('printer_assignments')
            ->where('id', $printerId)
            ->where('branch_id', $branchId)
            ->first();

        if (! $printer || ! $printer->drawer_kick_enabled) {
            throw new HttpResponseException(response()->json([
                'code' => 'DRAWER_KICK_DISABLED',
                'message' => 'Drawer kick is not enabled on this printer assignment.',
            ], 422));
        }

        if (! empty($payload['cash_shift_id'])) {
            $shift = DB::table('cash_shifts')
                ->where('id', (int) $payload['cash_shift_id'])
                ->where('branch_id', $branchId)
                ->first();
            if (! $shift || (string) $shift->status !== 'OPEN') {
                throw new HttpResponseException(response()->json([
                    'code' => 'SHIFT_NOT_OPEN',
                    'message' => 'Drawer kick requires an OPEN cash shift.',
                ], 409));
            }
        }

        DB::table('print_bridge_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'print_job_id' => null,
            'printer_assignment_id' => $printer->id,
            'event_type' => 'DRAWER_KICK',
            'from_status' => null,
            'to_status' => 'DISPATCHED_DEV',
            'actor_id' => $actorId,
            'device_id' => $deviceId,
            'metadata_json' => json_encode(['reason_code' => $reasonCode]),
            'created_at' => now(),
        ]);

        return [
            'status' => 'DISPATCHED_DEV',
            'printer_code' => $printer->printer_code,
            'reason_code' => $reasonCode,
        ];
    }

    private function lockJob(int $branchId, string $jobIdentifier): object
    {
        $query = DB::table('print_jobs');
        if (is_numeric($jobIdentifier)) {
            $query->where('id', (int) $jobIdentifier);
        } else {
            $query->where('job_ulid', $jobIdentifier);
        }

        $job = $query->lockForUpdate()->first();
        if (! $job) {
            throw new HttpResponseException(response()->json([
                'message' => 'Print job not found.',
            ], 404));
        }

        if ((int) $job->branch_id !== $branchId) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch print job access denied.',
            ], 403));
        }

        return $job;
    }
}
