<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\EmployeeCounterAssignment;
use Modules\Business\Models\RbacAuditLog;

class BillingCounterService
{
    public function generateNextCode(Business $business, Branch $branch): string
    {
        $codes = BillingCounter::query()
            ->where('business_id', $business->id)
            ->where('branch_id', $branch->id)
            ->pluck('code');

        $max = 0;
        foreach ($codes as $code) {
            if (preg_match('/^CTR-(\d+)$/i', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('CTR-%03d', $max + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data): BillingCounter
    {
        return DB::transaction(function () use ($business, $actor, $data): BillingCounter {
            $branch = Branch::query()
                ->where('id', $data['branch_id'] ?? '')
                ->where('business_id', $business->id)
                ->where('status', '!=', 'archived')
                ->first();

            if (! $branch) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Selected branch is invalid, archived, or belongs to another business.',
                ]);
            }

            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business, $branch);
            }

            if (
                BillingCounter::query()
                    ->where('business_id', $business->id)
                    ->where('branch_id', $branch->id)
                    ->where('code', $code)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'code' => 'This counter code is already in use for this branch.',
                ]);
            }

            $isDefault = (bool) ($data['is_default'] ?? false);
            if ($isDefault) {
                BillingCounter::query()
                    ->where('branch_id', $branch->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $counter = BillingCounter::query()->create([
                'business_id' => $business->id,
                'branch_id' => $branch->id,
                'code' => $code,
                'name' => trim((string) $data['name']),
                'display_name' => $data['display_name'] ?? null,
                'description' => $data['description'] ?? null,
                'counter_type' => $data['counter_type'] ?? 'main_billing',
                'location_description' => $data['location_description'] ?? null,
                'status' => $data['status'] ?? 'active',
                'is_default' => $isDefault,
                'colour_variant' => $data['colour_variant'] ?? 'sage',
                'settings' => $data['settings'] ?? [],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'version' => 1,
            ]);

            if (! empty($data['employee_ids']) && is_array($data['employee_ids'])) {
                $this->syncEmployees($counter, $actor, $data['employee_ids']);
            }

            $this->log($actor->id, 'counter.created', ['counter_id' => $counter->id, 'code' => $counter->code, 'branch_id' => $branch->id]);

            return $counter->fresh(['branch', 'employeeAssignments.employee']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BillingCounter $counter, User $actor, array $data): BillingCounter
    {
        return DB::transaction(function () use ($counter, $actor, $data): BillingCounter {
            $expectedVersion = (int) ($data['version'] ?? $counter->version);
            if ($expectedVersion !== (int) $counter->version) {
                throw ValidationException::withMessages([
                    'version' => 'This counter was updated by another user. Please refresh before saving.',
                ]);
            }

            $code = strtoupper(trim((string) ($data['code'] ?? $counter->code)));
            if (
                BillingCounter::query()
                    ->where('business_id', $counter->business_id)
                    ->where('branch_id', $counter->branch_id)
                    ->where('code', $code)
                    ->where('id', '!=', $counter->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'code' => 'This counter code is already in use for this branch.',
                ]);
            }

            $isDefault = (bool) ($data['is_default'] ?? $counter->is_default);
            if ($isDefault && ! $counter->is_default) {
                BillingCounter::query()
                    ->where('branch_id', $counter->branch_id)
                    ->where('id', '!=', $counter->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $counter->update([
                'code' => $code,
                'name' => trim((string) $data['name']),
                'display_name' => $data['display_name'] ?? null,
                'description' => $data['description'] ?? null,
                'counter_type' => $data['counter_type'] ?? $counter->counter_type,
                'location_description' => $data['location_description'] ?? null,
                'status' => $data['status'] ?? $counter->status,
                'is_default' => $isDefault,
                'colour_variant' => $data['colour_variant'] ?? $counter->colour_variant,
                'settings' => $data['settings'] ?? $counter->settings,
                'updated_by' => $actor->id,
                'version' => $counter->version + 1,
            ]);

            if (array_key_exists('employee_ids', $data) && is_array($data['employee_ids'])) {
                $this->syncEmployees($counter, $actor, $data['employee_ids']);
            }

            $this->log($actor->id, 'counter.updated', ['counter_id' => $counter->id, 'code' => $counter->code]);

            app(TransactionalOutboxService::class)->record(
                eventType: 'infrastructure.counter.updated',
                businessId: (string) $counter->business_id,
                branchId: (string) $counter->branch_id,
                aggregateId: (string) $counter->id,
                aggregateVersion: (int) $counter->version,
                payload: [
                    'counter_id' => (string) $counter->id,
                    'code' => (string) $counter->code,
                    'name' => (string) $counter->name,
                    'counter_type' => (string) $counter->counter_type,
                    'status' => (string) $counter->status,
                    'is_default' => (bool) $counter->is_default,
                ],
                previousVersion: $expectedVersion,
            );

            return $counter->fresh(['branch', 'employeeAssignments.employee']);
        });
    }

    public function setDefault(BillingCounter $counter, User $actor): BillingCounter
    {
        if ($counter->status !== 'active') {
            throw ValidationException::withMessages([
                'counter' => 'Only an active counter can be set as default.',
            ]);
        }

        return DB::transaction(function () use ($counter, $actor): BillingCounter {
            BillingCounter::query()
                ->where('branch_id', $counter->branch_id)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $counter->update([
                'is_default' => true,
                'updated_by' => $actor->id,
                'version' => $counter->version + 1,
            ]);

            $this->log($actor->id, 'counter.default_changed', ['counter_id' => $counter->id, 'branch_id' => $counter->branch_id]);

            return $counter->fresh('branch');
        });
    }

    public function updateStatus(BillingCounter $counter, User $actor, string $status): BillingCounter
    {
        return DB::transaction(function () use ($counter, $actor, $status): BillingCounter {
            $counter->update([
                'status' => $status,
                'is_default' => $status === 'active' ? $counter->is_default : false,
                'archived_at' => $status === 'archived' ? now() : null,
                'updated_by' => $actor->id,
                'version' => $counter->version + 1,
            ]);

            $this->log($actor->id, "counter.{$status}", ['counter_id' => $counter->id]);

            return $counter->fresh('branch');
        });
    }

    /**
     * @param  array<int, string>  $employeeIds
     */
    public function syncEmployees(BillingCounter $counter, User $actor, array $employeeIds): void
    {
        $validIds = Employee::query()
            ->where('business_id', $counter->business_id)
            ->where('employment_status', '!=', 'archived')
            ->whereIn('id', $employeeIds)
            ->pluck('id')
            ->all();

        EmployeeCounterAssignment::query()
            ->where('counter_id', $counter->id)
            ->where('status', 'active')
            ->whereNotIn('employee_id', $validIds)
            ->update(['status' => 'revoked', 'revoked_at' => now()]);

        foreach ($validIds as $empId) {
            $exists = EmployeeCounterAssignment::query()
                ->where('counter_id', $counter->id)
                ->where('employee_id', $empId)
                ->where('status', 'active')
                ->exists();

            if (! $exists) {
                EmployeeCounterAssignment::query()->create([
                    'business_id' => $counter->business_id,
                    'branch_id' => $counter->branch_id,
                    'employee_id' => $empId,
                    'counter_id' => $counter->id,
                    'status' => 'active',
                    'assigned_by' => $actor->id,
                ]);
            }
        }
    }

    protected function log(int $actorId, string $action, array $newState): void
    {
        RbacAuditLog::query()->create([
            'actor_id' => $actorId,
            'action' => $action,
            'new_state' => $newState,
            'created_at' => now(),
        ]);
    }
}
