<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Business\Models\Permission;
use Modules\Business\Services\PermissionRegistry;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionRegistry::all() as $definition) {
            Permission::query()->updateOrCreate(
                ['name' => $definition['name']],
                [
                    'display_name' => $definition['display_name'],
                    'description' => $definition['description'],
                    'module' => $definition['module'],
                    'group' => $definition['group'],
                    'risk_level' => $definition['risk_level'],
                    'is_available' => $definition['is_available'],
                ]
            );
        }
    }
}
