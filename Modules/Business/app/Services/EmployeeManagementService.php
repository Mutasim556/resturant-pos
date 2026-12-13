<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;

class EmployeeManagementService
{
    public function generateNextCode(Business $business): string
    {
        $existingCodes = Employee::query()
            ->where('business_id', $business->id)
            ->pluck('employee_code');

        $maxNumber = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^EMP-(\d+)$/i', (string) $code, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return sprintf('EMP-%03d', $maxNumber + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data): Employee
    {
        return DB::transaction(function () use ($business, $actor, $data): Employee {
            $code = strtoupper(trim((string) ($data['employee_code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (Employee::query()->where('business_id', $business->id)->where('employee_code', $code)->exists()) {
                throw ValidationException::withMessages([
                    'employee_code' => 'This employee code is already in use for this business.',
                ]);
            }

            $primaryBranchId = $this->validateBranchId($business, $data['primary_branch_id'] ?? null);
            $additionalBranchIds = $this->validateBranchIds($business, $data['additional_branch_ids'] ?? []);

            $userId = null;
            if (! empty($data['create_login'])) {
                $loginEmail = strtolower(trim((string) ($data['login_email'] ?? '')));
                $password = (string) ($data['login_password'] ?? '');

                if (User::query()->where('email', $loginEmail)->exists()) {
                    throw ValidationException::withMessages([
                        'login_email' => 'A user account with this email already exists.',
                    ]);
                }

                $user = new User();
                $user->forceFill([
                    'name' => trim("{$data['first_name']} {$data['last_name']}"),
                    'email' => $loginEmail,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'is_admin' => false,
                    'status' => ($data['login_enabled'] ?? true) ? 'active' : 'disabled',
                ]);
                $user->save();
                $userId = $user->id;
            }

            $employee = Employee::query()->create([
                'business_id' => $business->id,
                'user_id' => $userId,
                'primary_branch_id' => $primaryBranchId,
                'employee_code' => $code,
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'display_name' => isset($data['display_name']) && trim((string) $data['display_name']) !== ''
                    ? trim((string) $data['display_name'])
                    : null,
                'work_email' => isset($data['work_email']) && trim((string) $data['work_email']) !== ''
                    ? strtolower(trim((string) $data['work_email']))
                    : null,
                'telephone' => $data['telephone'] ?? null,
                'secondary_telephone' => $data['secondary_telephone'] ?? null,
                'job_title' => trim((string) $data['job_title']),
                'employment_type' => $data['employment_type'] ?? 'full_time',
                'employment_status' => $data['employment_status'] ?? 'active',
                'joined_at' => $data['joined_at'] ?? null,
                'left_at' => $data['left_at'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'version' => 1,
            ]);

            $employee->branches()->sync($additionalBranchIds);

            return $employee->fresh(['primaryBranch', 'branches', 'user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Employee $employee, User $actor, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $actor, $data): Employee {
            $expectedVersion = (int) ($data['version'] ?? $employee->version);
            if ($expectedVersion !== (int) $employee->version) {
                throw ValidationException::withMessages([
                    'version' => 'This employee record was updated by another user. Please refresh and review before saving.',
                ]);
            }

            $code = strtoupper(trim((string) ($data['employee_code'] ?? $employee->employee_code)));
            if (
                Employee::query()
                    ->where('business_id', $employee->business_id)
                    ->where('employee_code', $code)
                    ->where('id', '!=', $employee->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'employee_code' => 'This employee code is already in use for this business.',
                ]);
            }

            $primaryBranchId = $this->validateBranchId($employee->business, $data['primary_branch_id'] ?? null);
            $additionalBranchIds = $this->validateBranchIds($employee->business, $data['additional_branch_ids'] ?? []);

            $employee->update([
                'primary_branch_id' => $primaryBranchId,
                'employee_code' => $code,
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'display_name' => isset($data['display_name']) && trim((string) $data['display_name']) !== ''
                    ? trim((string) $data['display_name'])
                    : null,
                'work_email' => isset($data['work_email']) && trim((string) $data['work_email']) !== ''
                    ? strtolower(trim((string) $data['work_email']))
                    : null,
                'telephone' => $data['telephone'] ?? null,
                'secondary_telephone' => $data['secondary_telephone'] ?? null,
                'job_title' => trim((string) $data['job_title']),
                'employment_type' => $data['employment_type'] ?? $employee->employment_type,
                'employment_status' => $data['employment_status'] ?? $employee->employment_status,
                'joined_at' => $data['joined_at'] ?? null,
                'left_at' => $data['left_at'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'updated_by' => $actor->id,
                'version' => $employee->version + 1,
            ]);

            $employee->branches()->sync($additionalBranchIds);

            return $employee->fresh(['primaryBranch', 'branches', 'user']);
        });
    }

    public function updateEmploymentStatus(Employee $employee, User $actor, string $status): Employee
    {
        if (! in_array($status, Employee::EMPLOYMENT_STATUSES, true)) {
            throw ValidationException::withMessages([
                'employment_status' => 'Invalid employment status.',
            ]);
        }

        $employee->update([
            'employment_status' => $status,
            'archived_at' => $status === 'archived' ? now() : null,
            'updated_by' => $actor->id,
            'version' => $employee->version + 1,
        ]);

        return $employee->fresh(['primaryBranch', 'branches', 'user']);
    }

    public function toggleAccountStatus(Employee $employee, User $actor, string $status): Employee
    {
        if (! $employee->user) {
            throw ValidationException::withMessages([
                'user_id' => 'This employee does not have a linked login account.',
            ]);
        }

        if ($status === 'disabled' && $employee->user->is_admin) {
            $activeAdminCount = User::query()
                ->where('is_admin', true)
                ->where('status', 'active')
                ->count();

            if ($activeAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot disable the final active administrator account.',
                ]);
            }
        }

        $employee->user->forceFill(['status' => $status])->save();
        $employee->update([
            'updated_by' => $actor->id,
            'version' => $employee->version + 1,
        ]);

        return $employee->fresh(['primaryBranch', 'branches', 'user']);
    }

    public function archive(Employee $employee, User $actor): Employee
    {
        if ($employee->user && $employee->user->is_admin) {
            $activeAdminCount = User::query()
                ->where('is_admin', true)
                ->where('status', 'active')
                ->count();

            if ($activeAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'employee' => 'Cannot archive the final active administrator.',
                ]);
            }
        }

        return DB::transaction(function () use ($employee, $actor): Employee {
            if ($employee->user) {
                $employee->user->forceFill(['status' => 'disabled'])->save();
            }

            $employee->update([
                'employment_status' => 'archived',
                'archived_at' => now(),
                'updated_by' => $actor->id,
                'version' => $employee->version + 1,
            ]);

            return $employee->fresh(['primaryBranch', 'branches', 'user']);
        });
    }

    public function restore(Employee $employee, User $actor): Employee
    {
        $employee->update([
            'employment_status' => 'active',
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $employee->version + 1,
        ]);

        return $employee->fresh(['primaryBranch', 'branches', 'user']);
    }

    protected function validateBranchId(Business $business, mixed $branchId): ?string
    {
        if ($branchId === null || $branchId === '') {
            return null;
        }

        $branch = Branch::query()
            ->where('id', $branchId)
            ->where('business_id', $business->id)
            ->where('status', '!=', 'archived')
            ->first();

        if (! $branch) {
            throw ValidationException::withMessages([
                'primary_branch_id' => 'Selected primary branch is invalid or archived.',
            ]);
        }

        return $branch->id;
    }

    /**
     * @param  array<int, string>  $branchIds
     * @return array<int, string>
     */
    protected function validateBranchIds(Business $business, array $branchIds): array
    {
        if ($branchIds === []) {
            return [];
        }

        $validIds = Branch::query()
            ->where('business_id', $business->id)
            ->where('status', '!=', 'archived')
            ->whereIn('id', $branchIds)
            ->pluck('id')
            ->all();

        if (count($validIds) !== count(array_unique($branchIds))) {
            throw ValidationException::withMessages([
                'additional_branch_ids' => 'One or more selected branches are invalid or archived.',
            ]);
        }

        return $validIds;
    }
}
