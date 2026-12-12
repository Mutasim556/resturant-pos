<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;

class BranchManagementService
{
    public function create(Business $business, array $data, ?int $userId): Branch
    {
        return DB::transaction(function () use ($business, $data, $userId): Branch {
            $isFirst = ! Branch::query()->where('business_id', $business->id)->exists();
            $isMain = $isFirst || (bool) ($data['is_main_branch'] ?? false);

            if ($isMain) {
                Branch::query()
                    ->where('business_id', $business->id)
                    ->where('is_main_branch', true)
                    ->lockForUpdate()
                    ->update(['is_main_branch' => false]);
            }

            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $prefix = strtoupper(Str::substr(preg_replace('/[^A-Za-z]/', '', $data['name']), 0, 3) ?: 'BRN');
                $count = Branch::query()->where('business_id', $business->id)->count() + 1;
                $code = sprintf('%s-%03d', $prefix, $count);
            }

            return Branch::query()->create([
                ...$data,
                'business_id' => $business->id,
                'code' => $code,
                'is_main_branch' => $isMain,
                'status' => $data['status'] ?? 'active',
                'country' => $data['country'] ?? 'United Kingdom',
                'timezone' => $data['timezone'] ?? 'Europe/London',
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        });
    }

    public function setMainBranch(Branch $branch, ?int $userId): Branch
    {
        return DB::transaction(function () use ($branch, $userId): Branch {
            Branch::query()
                ->where('business_id', $branch->business_id)
                ->where('is_main_branch', true)
                ->lockForUpdate()
                ->update(['is_main_branch' => false]);

            $branch->is_main_branch = true;
            $branch->version = $branch->version + 1;
            $branch->updated_by = $userId;
            $branch->save();

            return $branch;
        });
    }
}
