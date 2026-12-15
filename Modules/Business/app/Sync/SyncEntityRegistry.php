<?php

namespace Modules\Business\Sync;

class SyncEntityRegistry
{
    /**
     * @return array<string, array{ownership: SyncOwnership, direction: ?SyncDirection, requires_branch: bool}>
     */
    public static function all(): array
    {
        return [
            'business' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => false],
            'branch' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => true],
            'employee' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => false],
            'role' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => false],
            'branch_assignment' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => true],
            'billing_counter' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => true],
            'device' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => true],
            'restaurant_setting' => ['ownership' => SyncOwnership::CLOUD_OWNED, 'direction' => SyncDirection::CLOUD_TO_BRANCH, 'requires_branch' => false],
            'device_credential' => ['ownership' => SyncOwnership::NOT_SYNCHRONISED, 'direction' => null, 'requires_branch' => false],
            'node_credential' => ['ownership' => SyncOwnership::NOT_SYNCHRONISED, 'direction' => null, 'requires_branch' => false],
            'pos_order' => ['ownership' => SyncOwnership::BRANCH_OWNED, 'direction' => SyncDirection::BRANCH_TO_CLOUD, 'requires_branch' => true],
            'payment' => ['ownership' => SyncOwnership::BRANCH_OWNED, 'direction' => SyncDirection::BRANCH_TO_CLOUD, 'requires_branch' => true],
            'audit_event' => ['ownership' => SyncOwnership::BRANCH_OWNED, 'direction' => SyncDirection::BRANCH_TO_CLOUD, 'requires_branch' => false],
        ];
    }

    public static function get(string $entity): ?array
    {
        return self::all()[$entity] ?? null;
    }
}
