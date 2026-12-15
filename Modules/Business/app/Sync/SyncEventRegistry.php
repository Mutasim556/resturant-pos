<?php

namespace Modules\Business\Sync;

class SyncEventRegistry
{
    public const SUPPORTED_ENVELOPE_VERSIONS = [1];

    /**
     * @return array<string, array{aggregate_type: string, direction: SyncDirection, payload_versions: array<int, int>, available: bool}>
     */
    public static function all(): array
    {
        return [
            'business.profile.updated' => ['aggregate_type' => 'business', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'business.branch.created' => ['aggregate_type' => 'branch', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'business.branch.updated' => ['aggregate_type' => 'branch', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'identity.employee.created' => ['aggregate_type' => 'employee', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'identity.employee.updated' => ['aggregate_type' => 'employee', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'identity.role.permissions_changed' => ['aggregate_type' => 'role', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'identity.branch_access.revoked' => ['aggregate_type' => 'branch_assignment', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'infrastructure.counter.updated' => ['aggregate_type' => 'billing_counter', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'infrastructure.device.revoked' => ['aggregate_type' => 'device', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'configuration.setting.updated' => ['aggregate_type' => 'restaurant_setting', 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'payload_versions' => [1], 'available' => true],
            'pos.order.created' => ['aggregate_type' => 'pos_order', 'direction' => SyncDirection::BRANCH_TO_CLOUD, 'payload_versions' => [1], 'available' => false],
            'payments.payment.recorded' => ['aggregate_type' => 'payment', 'direction' => SyncDirection::BRANCH_TO_CLOUD, 'payload_versions' => [1], 'available' => false],
        ];
    }

    public static function get(string $eventType): ?array
    {
        return self::all()[$eventType] ?? null;
    }
}
