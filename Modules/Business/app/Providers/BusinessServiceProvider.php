<?php

namespace Modules\Business\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Policies\BranchPolicy;
use Modules\Business\Policies\BusinessPolicy;

class BusinessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        Gate::policy(Business::class, BusinessPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
    }
}
