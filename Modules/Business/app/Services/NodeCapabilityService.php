<?php

namespace Modules\Business\Services;

class NodeCapabilityService
{
    public const VALID_MODES = ['cloud', 'branch_local'];

    public function getMode(): string
    {
        return (string) config('restaurant-node.mode', 'cloud');
    }

    public function isValidMode(): bool
    {
        return in_array($this->getMode(), self::VALID_MODES, true);
    }

    /**
     * @return array<string, array{label: string, enabled: bool, status: string}>
     */
    public function capabilities(): array
    {
        $mode = $this->getMode();

        return [
            'central_business_admin' => [
                'label' => 'Central Business & Branch Administration',
                'enabled' => $mode === 'cloud',
                'status' => $mode === 'cloud' ? 'active' : 'unavailable_on_node',
            ],
            'local_employee_auth' => [
                'label' => 'Local Employee Authentication',
                'enabled' => in_array($mode, self::VALID_MODES, true),
                'status' => 'active',
            ],
            'local_device_auth' => [
                'label' => 'Registered Device Authentication',
                'enabled' => in_array($mode, self::VALID_MODES, true),
                'status' => 'active',
            ],
            'local_pos_transactions' => [
                'label' => 'Local POS Order & Payment Processing',
                'enabled' => false,
                'status' => 'planned',
            ],
            'cloud_sync' => [
                'label' => 'Cloud-to-Branch Synchronisation',
                'enabled' => false,
                'status' => 'planned',
            ],
        ];
    }

    public function hasCapability(string $key): bool
    {
        return $this->capabilities()[$key]['enabled'] ?? false;
    }
}
