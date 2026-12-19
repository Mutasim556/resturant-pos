<?php

namespace Modules\Business\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Business\Models\AuditEvent;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Device;
use Modules\Business\Models\RestaurantSetting;
use Modules\Business\Models\Employee;
use Modules\Business\Models\EmployeeBranchAssignment;
use Modules\Business\Models\Role;
use Modules\Business\Policies\AuditPolicy;
use Modules\Business\Policies\BillingCounterPolicy;
use Modules\Business\Policies\BranchAssignmentPolicy;
use Modules\Business\Policies\BranchPolicy;
use Modules\Business\Policies\BusinessPolicy;
use Modules\Business\Policies\DevicePolicy;
use Modules\Business\Policies\SettingsPolicy;
use Modules\Business\Policies\EmployeePolicy;
use Modules\Business\Policies\RolePolicy;

class BusinessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../../routes/api.php');

        Gate::policy(Business::class, BusinessPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(EmployeeBranchAssignment::class, BranchAssignmentPolicy::class);
        Gate::policy(BillingCounter::class, BillingCounterPolicy::class);
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(RestaurantSetting::class, SettingsPolicy::class);
        Gate::policy(AuditEvent::class, AuditPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\Business\Console\Commands\OutboxStatusCommand::class,
                \Modules\Business\Console\Commands\OutboxRecoverCommand::class,
                \Modules\Business\Console\Commands\InboxStatusCommand::class,
                \Modules\Business\Console\Commands\InboxRecoverCommand::class,
                \Modules\Business\Console\Commands\SyncStatusCommand::class,
                \Modules\Business\Console\Commands\SnapshotStatusCommand::class,
            ]);
        }
    }
}
