<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Services\DeploymentReadinessService;

class RestaurantNodeCheckCommand extends Command
{
    protected $signature = 'restaurant:node-check';

    protected $description = 'Validate deployment mode, database readiness, storage, and node capabilities';

    public function handle(DeploymentReadinessService $readiness): int
    {
        $report = $readiness->evaluate();

        $this->info("Node: {$report['node_name']} ({$report['node_id']})");
        $this->line("Mode: {$report['mode']} | App: {$report['app_version']} | Schema: {$report['schema_version']}");
        $this->newLine();

        foreach ($report['checks'] as $name => $check) {
            $status = $check['ok'] ? 'PASS' : 'FAIL';
            $this->line("[{$status}] {$name}: {$check['message']}");
        }

        return $report['ready'] ? self::SUCCESS : self::FAILURE;
    }
}
