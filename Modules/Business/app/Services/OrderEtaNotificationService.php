<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderEtaNotificationService
{
    public function formatRange(int $minSeconds, int $maxSeconds): string
    {
        $minM = (int) floor($minSeconds / 60);
        $maxM = (int) ceil($maxSeconds / 60);
        return "{$minM}–{$maxM} mins (Estimated)";
    }

    public function getEtaBoard(int $businessId, int $branchId): array
    {
        $notifications = DB::table('order_eta_notifications')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function ($n) {
                $n->display_range = $this->formatRange((int) $n->min_seconds, (int) $n->max_seconds);
                return $n;
            });

        $audits = DB::table('order_eta_notification_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'notifications' => $notifications,
            'audits' => $audits,
        ];
    }

    public function notify(int $businessId, int $branchId, int $orderId, array $payload): array
    {
        $notificationKey = (string) ($payload['notification_key'] ?? ('eta-' . Str::ulid()));
        $eventType = strtoupper(trim((string) ($payload['event_type'] ?? 'ETA_UPDATE')));
        $channel = strtoupper(trim((string) ($payload['channel'] ?? 'CUSTOMER_BOARD')));
        $minSeconds = (int) ($payload['min_seconds'] ?? 840);
        $maxSeconds = (int) ($payload['max_seconds'] ?? 1320);
        $deltaSeconds = abs((int) ($payload['delta_seconds'] ?? 180));

        return DB::transaction(function () use ($businessId, $branchId, $orderId, $notificationKey, $eventType, $channel, $minSeconds, $maxSeconds, $deltaSeconds) {
            $existing = DB::table('order_eta_notifications')
                ->where('branch_id', $branchId)
                ->where('notification_key', $notificationKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'notification' => $existing,
                    'display_range' => $this->formatRange((int) $existing->min_seconds, (int) $existing->max_seconds),
                ];
            }

            $status = ($eventType === 'ETA_UPDATE' && $deltaSeconds < 120)
                ? 'SUPPRESSED_COOLDOWN'
                : 'QUEUED_DEV_STUB';

            $id = DB::table('order_eta_notifications')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $orderId,
                'notification_key' => $notificationKey,
                'event_type' => $eventType,
                'channel' => $channel,
                'min_seconds' => $minSeconds,
                'max_seconds' => $maxSeconds,
                'delay_reason_code' => null,
                'status' => $status,
                'created_at' => now(),
            ]);

            DB::table('order_eta_notification_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'order_eta_notification_id' => $id,
                'order_id' => $orderId,
                'event_type' => $eventType,
                'status' => $status,
                'metadata_json' => json_encode(['dev_stub_only' => true, 'delta_seconds' => $deltaSeconds]),
                'created_at' => now(),
            ]);

            $row = DB::table('order_eta_notifications')->where('id', $id)->first();

            return [
                'idempotent_replay' => false,
                'notification' => $row,
                'display_range' => $this->formatRange($minSeconds, $maxSeconds),
            ];
        });
    }

    public function flagDelay(int $businessId, int $branchId, int $orderId, array $payload): array
    {
        $reasonCode = trim((string) ($payload['delay_reason_code'] ?? ''));
        if ($reasonCode === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'delay_reason_code is required when flagging a delay.',
            ], 422));
        }

        $notificationKey = (string) ($payload['notification_key'] ?? ('dly-' . Str::ulid()));
        $minSeconds = (int) ($payload['min_seconds'] ?? 1200);
        $maxSeconds = (int) ($payload['max_seconds'] ?? 1800);

        $id = DB::table('order_eta_notifications')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_id' => $orderId,
            'notification_key' => $notificationKey,
            'event_type' => 'DELAY_NOTICE',
            'channel' => 'CUSTOMER_BOARD',
            'min_seconds' => $minSeconds,
            'max_seconds' => $maxSeconds,
            'delay_reason_code' => $reasonCode,
            'status' => 'QUEUED_DEV_STUB',
            'created_at' => now(),
        ]);

        DB::table('order_eta_notification_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'order_eta_notification_id' => $id,
            'order_id' => $orderId,
            'event_type' => 'DELAY_NOTICE',
            'status' => 'QUEUED_DEV_STUB',
            'metadata_json' => json_encode(['delay_reason_code' => $reasonCode, 'dev_stub_only' => true]),
            'created_at' => now(),
        ]);

        return [
            'delay_warning' => true,
            'notification' => DB::table('order_eta_notifications')->where('id', $id)->first(),
            'display_range' => $this->formatRange($minSeconds, $maxSeconds),
        ];
    }
}
