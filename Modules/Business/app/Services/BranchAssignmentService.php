<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Employee;
use Modules\Business\Models\EmployeeBranchAssignment;
use Modules\Business\Models\RbacAuditLog;

class BranchAssignmentService
{
    public function __construct(
        protected EffectivePermissionService $effectivePermissions
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, EmployeeBranchAssignment>
     */
    public function assign(Employee $employee, User $actor, array $data): array
    {
        return DB::transaction(function () use ($employee, $actor, $data): array {
            $branchIds = array_values(array_unique($data['branch_ids'] ?? []));
            if ($branchIds === []) {
                throw ValidationException::withMessages([
                    'branch_ids' => 'Select at least one branch.',
                ]);
            }

            $branches = Branch::query()
                ->where('business_id', $employee->business_id)
                ->where('status', '!=', 'archived')
                ->whereIn('id', $branchIds)
                ->get();

            if ($branches->count() !== count($branchIds)) {
                throw ValidationException::withMessages([
                    'branch_ids' => 'One or more selected branches are invalid, archived, or belong to another business.',
                ]);
            }

            $type = $data['assignment_type'] ?? 'permanent';
            $startsAt = isset($data['starts_at']) && $data['starts_at'] !== '' ? Carbon::parse($data['starts_at'])->utc() : null;
            $endsAt = isset($data['ends_at']) && $data['ends_at'] !== '' ? Carbon::parse($data['ends_at'])->utc() : null;

            if ($type === 'temporary') {
                if (! $startsAt || ! $endsAt || $endsAt->lte($startsAt)) {
                    throw ValidationException::withMessages([
                        'ends_at' => 'Temporary assignments require a valid end date/time after the start date/time.',
                    ]);
                }
            }

            $primaryBranchId = $data['primary_branch_id'] ?? null;
            if ($primaryBranchId && ! in_array($primaryBranchId, $branchIds, true)) {
                $hasExisting = EmployeeBranchAssignment::query()
                    ->where('employee_id', $employee->id)
                    ->where('branch_id', $primaryBranchId)
                    ->where('status', 'active')
                    ->exists();
                if (! $hasExisting) {
                    throw ValidationException::withMessages([
                        'primary_branch_id' => 'Primary branch must be one of the employee\'s assigned branches.',
                    ]);
                }
            }

            if ($primaryBranchId) {
                EmployeeBranchAssignment::query()
                    ->where('employee_id', $employee->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);

                $employee->update(['primary_branch_id' => $primaryBranchId]);
            }

            $created = [];
            foreach ($branchIds as $branchId) {
                $existing = EmployeeBranchAssignment::query()
                    ->where('employee_id', $employee->id)
                    ->where('branch_id', $branchId)
                    ->where('status', 'active')
                    ->first();

                if ($existing) {
                    if ($primaryBranchId === $branchId && ! $existing->is_primary) {
                        $existing->update(['is_primary' => true, 'version' => $existing->version + 1]);
                    }
                    $created[] = $existing;
                    continue;
                }

                $assignment = EmployeeBranchAssignment::query()->create([
                    'business_id' => $employee->business_id,
                    'employee_id' => $employee->id,
                    'branch_id' => $branchId,
                    'assignment_type' => $type,
                    'is_primary' => $primaryBranchId === $branchId,
                    'status' => 'active',
                    'starts_at' => $type === 'temporary' ? $startsAt : null,
                    'ends_at' => $type === 'temporary' ? $endsAt : null,
                    'assigned_by' => $actor->id,
                    'assignment_reason' => $data['assignment_reason'] ?? null,
                    'version' => 1,
                ]);

                $created[] = $assignment;
            }

            if ($employee->user_id) {
                $this->effectivePermissions->invalidateForUser($employee->user_id);
            }

            RbacAuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'branch.assigned',
                'target_user_id' => $employee->user_id,
                'new_state' => [
                    'employee_id' => $employee->id,
                    'branch_ids' => $branchIds,
                    'primary_branch_id' => $primaryBranchId,
                    'assignment_type' => $type,
                ],
                'created_at' => now(),
            ]);

            return $created;
        });
    }

    public function transferPrimary(Employee $employee, Branch $destination, User $actor, bool $keepPreviousAccess, ?string $reason = null): void
    {
        if ($destination->business_id !== $employee->business_id || $destination->status === 'archived') {
            throw ValidationException::withMessages([
                'branch_id' => 'Destination branch is invalid or archived.',
            ]);
        }

        DB::transaction(function () use ($employee, $destination, $actor, $keepPreviousAccess, $reason): void {
            $previousPrimaryId = $employee->primary_branch_id;

            if (! $keepPreviousAccess && $previousPrimaryId && $previousPrimaryId !== $destination->id) {
                EmployeeBranchAssignment::query()
                    ->where('employee_id', $employee->id)
                    ->where('branch_id', $previousPrimaryId)
                    ->where('status', 'active')
                    ->update([
                        'status' => 'revoked',
                        'is_primary' => false,
                        'revoked_by' => $actor->id,
                        'revoked_at' => now(),
                        'revocation_reason' => $reason ?: 'Revoked during primary branch transfer',
                    ]);
            }

            EmployeeBranchAssignment::query()
                ->where('employee_id', $employee->id)
                ->where('is_primary', true)
                ->update(['is_primary' => false]);

            $destAssignment = EmployeeBranchAssignment::query()
                ->where('employee_id', $employee->id)
                ->where('branch_id', $destination->id)
                ->where('status', 'active')
                ->first();

            if ($destAssignment) {
                $destAssignment->update(['is_primary' => true, 'version' => $destAssignment->version + 1]);
            } else {
                EmployeeBranchAssignment::query()->create([
                    'business_id' => $employee->business_id,
                    'employee_id' => $employee->id,
                    'branch_id' => $destination->id,
                    'assignment_type' => 'permanent',
                    'is_primary' => true,
                    'status' => 'active',
                    'assigned_by' => $actor->id,
                    'assignment_reason' => $reason ?: 'Primary branch transfer',
                    'version' => 1,
                ]);
            }

            $employee->update(['primary_branch_id' => $destination->id]);

            if ($employee->user_id) {
                $this->effectivePermissions->invalidateForUser($employee->user_id);
            }

            RbacAuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'branch.transferred',
                'target_user_id' => $employee->user_id,
                'previous_state' => ['primary_branch_id' => $previousPrimaryId],
                'new_state' => [
                    'primary_branch_id' => $destination->id,
                    'keep_previous_access' => $keepPreviousAccess,
                    'reason' => $reason,
                ],
                'created_at' => now(),
            ]);
        });
    }

    public function revoke(EmployeeBranchAssignment $assignment, User $actor, ?string $reason = null): EmployeeBranchAssignment
    {
        return DB::transaction(function () use ($assignment, $actor, $reason): EmployeeBranchAssignment {
            $assignment->update([
                'status' => 'revoked',
                'is_primary' => false,
                'revoked_by' => $actor->id,
                'revoked_at' => now(),
                'revocation_reason' => $reason,
                'version' => $assignment->version + 1,
            ]);

            if ($assignment->employee && $assignment->employee->primary_branch_id === $assignment->branch_id) {
                $fallback = EmployeeBranchAssignment::query()
                    ->where('employee_id', $assignment->employee_id)
                    ->where('status', 'active')
                    ->first();

                $assignment->employee->update(['primary_branch_id' => $fallback?->branch_id]);
                if ($fallback) {
                    $fallback->update(['is_primary' => true]);
                }
            }

            if ($assignment->employee?->user_id) {
                $this->effectivePermissions->invalidateForUser($assignment->employee->user_id);
            }

            RbacAuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'branch.revoked',
                'target_user_id' => $assignment->employee?->user_id,
                'previous_state' => ['branch_id' => $assignment->branch_id, 'assignment_id' => $assignment->id],
                'new_state' => ['reason' => $reason],
                'created_at' => now(),
            ]);

            return $assignment->fresh(['branch', 'employee']);
        });
    }
}
