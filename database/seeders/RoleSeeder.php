<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Business\Models\Permission;
use Modules\Business\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, slug: string, description: string, colour_variant: string, icon: string}>
     */
    private const SYSTEM_ROLES = [
        ['name' => 'Administrator', 'slug' => 'administrator', 'description' => 'Full restaurant administration and security authority.', 'colour_variant' => 'violet', 'icon' => 'shield-check'],
        ['name' => 'Restaurant Manager', 'slug' => 'restaurant-manager', 'description' => 'Manages daily restaurant operations, branches, and staff.', 'colour_variant' => 'sage', 'icon' => 'briefcase'],
        ['name' => 'Supervisor', 'slug' => 'supervisor', 'description' => 'Supervises floor shifts, branches, and staff.', 'colour_variant' => 'blue', 'icon' => 'user-check'],
        ['name' => 'Cashier', 'slug' => 'cashier', 'description' => 'Handles POS orders and customer payments.', 'colour_variant' => 'mint', 'icon' => 'credit-card'],
        ['name' => 'Kitchen Staff', 'slug' => 'kitchen-staff', 'description' => 'Prepares orders and views kitchen display.', 'colour_variant' => 'amber', 'icon' => 'chef-hat'],
        ['name' => 'Waiter', 'slug' => 'waiter', 'description' => 'Manages table service and dine-in orders.', 'colour_variant' => 'peach', 'icon' => 'utensils'],
        ['name' => 'Inventory Manager', 'slug' => 'inventory-manager', 'description' => 'Manages stock, ingredients, and suppliers.', 'colour_variant' => 'cyan', 'icon' => 'package'],
        ['name' => 'Accountant', 'slug' => 'accountant', 'description' => 'Reviews financial summaries, VAT, and reports.', 'colour_variant' => 'rose', 'icon' => 'calculator'],
        ['name' => 'Delivery Driver', 'slug' => 'delivery-driver', 'description' => 'Handles delivery dispatches and order handoffs.', 'colour_variant' => 'cyan', 'icon' => 'truck'],
        ['name' => 'Read-only Auditor', 'slug' => 'read-only-auditor', 'description' => 'Read-only inspection of restaurant configuration and logs.', 'colour_variant' => 'slate', 'icon' => 'eye'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::SYSTEM_ROLES as $template) {
                $role = Role::query()->whereNull('business_id')->where('slug', $template['slug'])->first();

                if ($role === null) {
                    $role = Role::query()->create([
                        'business_id' => null,
                        'name' => $template['name'],
                        'slug' => $template['slug'],
                        'description' => $template['description'],
                        'colour_variant' => $template['colour_variant'],
                        'icon' => $template['icon'],
                        'is_system_role' => true,
                        'status' => 'active',
                        'version' => 1,
                    ]);
                }

                if ($template['slug'] === 'administrator') {
                    $availablePermissionIds = Permission::query()
                        ->where('is_available', true)
                        ->pluck('id')
                        ->all();
                    $role->permissions()->syncWithoutDetaching($availablePermissionIds);

                    $adminUsers = User::query()->where('is_admin', true)->get();
                    foreach ($adminUsers as $adminUser) {
                        $role->users()->syncWithoutDetaching([
                            $adminUser->id => ['business_id' => null, 'assigned_by' => $adminUser->id],
                        ]);
                    }
                }
            }
        });
    }
}
