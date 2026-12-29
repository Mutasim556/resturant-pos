<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StorefrontCatalogService
{
    public function getPublicBranches(): array
    {
        return [
            [
                'id' => 1,
                'branch_code' => 'SNG-SOTON-01',
                'slug' => 'southampton',
                'display_name' => 'Spice N Grill — Southampton',
                'opening_hours_summary' => 'Daily 12:00 – 23:00',
                'timezone' => 'Europe/London',
            ],
        ];
    }

    public function resolveBranch(string $slug): ?array
    {
        foreach ($this->getPublicBranches() as $branch) {
            if (strtolower($branch['slug']) === strtolower(trim($slug)) || strtolower($branch['branch_code']) === strtolower(trim($slug))) {
                return $branch;
            }
        }

        return null;
    }

    public function getBranchMenu(string $branchSlug): ?array
    {
        $branch = $this->resolveBranch($branchSlug);
        if (! $branch) {
            return null;
        }

        $categories = [];
        $items = [];

        if (Schema::hasTable('menu_categories')) {
            $categories = DB::table('menu_categories')
                ->where('business_id', 1)
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'name'])
                ->map(fn ($c) => ['id' => (int) $c->id, 'name' => (string) $c->name])
                ->all();
        }

        if (Schema::hasTable('menu_items')) {
            $query = DB::table('menu_items as mi')
                ->leftJoin('menu_categories as mc', 'mc.id', '=', 'mi.category_id')
                ->where('mi.business_id', 1)
                ->where('mi.is_active', 1);

            if (Schema::hasColumn('menu_items', 'is_published')) {
                $query->where('mi.is_published', 1);
            }

            $rows = $query->orderBy('mi.id')
                ->limit(80)
                ->get([
                    'mi.id',
                    'mi.name',
                    'mi.category_id',
                    'mc.name as category_name',
                    'mi.price_pence',
                    'mi.description',
                ]);

            foreach ($rows as $row) {
                $items[] = [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'category_id' => $row->category_id ? (int) $row->category_id : null,
                    'category_name' => $row->category_name ? (string) $row->category_name : 'Menu',
                    'price_pence' => (int) ($row->price_pence ?? 0),
                    'description' => $row->description ? (string) $row->description : null,
                    'allergen_status' => 'UNVERIFIED_SNAP',
                ];
            }
        }

        if (empty($categories)) {
            $categories = [
                ['id' => 1, 'name' => 'Grill & Kebabs'],
                ['id' => 2, 'name' => 'Desserts'],
            ];
        }

        if (empty($items)) {
            $items = [
                [
                    'id' => 1,
                    'name' => 'Grilled Mixed Donner',
                    'category_id' => 1,
                    'category_name' => 'Grill & Kebabs',
                    'price_pence' => 799,
                    'description' => 'Chargrilled lamb & chicken donner.',
                    'allergen_status' => 'UNVERIFIED_SNAP',
                ],
                [
                    'id' => 2,
                    'name' => 'Chocolate Fudge Cake',
                    'category_id' => 2,
                    'category_name' => 'Desserts',
                    'price_pence' => 299,
                    'description' => 'Rich chocolate sponge.',
                    'allergen_status' => 'UNVERIFIED_SNAP',
                ],
            ];
        }

        return [
            'branch' => $branch,
            'branches' => $this->getPublicBranches(),
            'categories' => $categories,
            'items' => $items,
            'dev_preview' => true,
            'robots' => 'noindex, nofollow',
        ];
    }
}
