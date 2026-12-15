<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DeploymentReadinessService
{
    public function __construct(
        protected NodeCapabilityService $capabilities
    ) {}

    /**
     * @return array{
     *   ready: bool,
     *   mode: string,
     *   node_id: string,
     *   node_name: string,
     *   app_version: string,
     *   schema_version: string,
     *   checks: array<string, array{ok: bool, message: string}>,
     *   capabilities: array<string, array{label: string, enabled: bool, status: string}>
     * }
     */
    public function evaluate(): array
    {
        $mode = $this->capabilities->getMode();
        $checks = [];

        $checks['node_mode'] = [
            'ok' => $this->capabilities->isValidMode(),
            'message' => $this->capabilities->isValidMode()
                ? "Valid mode: {$mode}"
                : "Invalid RESTAURANT_NODE_MODE [{$mode}]. Expected cloud or branch_local.",
        ];

        $branchId = config('restaurant-node.branch_id');
        if ($mode === 'branch_local') {
            $checks['branch_context'] = [
                'ok' => is_string($branchId) && trim($branchId) !== '',
                'message' => is_string($branchId) && trim($branchId) !== ''
                    ? "Branch ID configured ({$branchId})"
                    : 'RESTAURANT_BRANCH_ID is required in branch_local mode.',
            ];
        } else {
            $checks['branch_context'] = [
                'ok' => true,
                'message' => 'Cloud mode (multi-branch central administration)',
            ];
        }

        try {
            DB::connection()->getPdo();
            $hasMigrations = Schema::hasTable('migrations');
            $checks['database'] = [
                'ok' => $hasMigrations,
                'message' => $hasMigrations ? 'Database connected and migrations table present' : 'Database connected but migrations table missing',
            ];
        } catch (Throwable $e) {
            $checks['database'] = [
                'ok' => false,
                'message' => 'Database connection failed',
            ];
        }

        $storageWritable = is_writable(storage_path());
        $checks['storage'] = [
            'ok' => $storageWritable,
            'message' => $storageWritable ? 'Storage directory is writable' : 'Storage directory is not writable',
        ];

        $ready = collect($checks)->every(fn (array $c) => $c['ok'] === true);

        return [
            'ready' => $ready,
            'mode' => $mode,
            'node_id' => (string) config('restaurant-node.node_id'),
            'node_name' => (string) config('restaurant-node.node_name'),
            'app_version' => (string) config('restaurant-node.app_version'),
            'schema_version' => (string) config('restaurant-node.schema_version'),
            'checks' => $checks,
            'capabilities' => $this->capabilities->capabilities(),
        ];
    }
}
