<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Device;
use Modules\Business\Models\DeviceCredential;
use Modules\Business\Models\DeviceRegistration;
use Modules\Business\Models\RbacAuditLog;

class DeviceRegistrationService
{
    private const PAIRING_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generateNextCode(Business $business): string
    {
        $codes = Device::query()
            ->where('business_id', $business->id)
            ->pluck('code');

        $max = 0;
        foreach ($codes as $code) {
            if (preg_match('/^DEV-(\d+)$/i', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('DEV-%03d', $max + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{device: Device, registration: DeviceRegistration, pairing_code: string}
     */
    public function createRegistration(Business $business, User $actor, array $data): array
    {
        return DB::transaction(function () use ($business, $actor, $data): array {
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

            $counterId = $data['counter_id'] ?? null;
            if ($counterId) {
                $counter = BillingCounter::query()
                    ->where('id', $counterId)
                    ->where('business_id', $business->id)
                    ->where('branch_id', $branch->id)
                    ->where('status', '!=', 'archived')
                    ->first();

                if (! $counter) {
                    throw ValidationException::withMessages([
                        'counter_id' => 'Selected counter does not belong to the chosen branch.',
                    ]);
                }
            }

            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (Device::query()->where('business_id', $business->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages([
                    'code' => 'This device code is already in use.',
                ]);
            }

            $device = Device::query()->create([
                'business_id' => $business->id,
                'branch_id' => $branch->id,
                'counter_id' => $counterId ?: null,
                'code' => $code,
                'name' => trim((string) $data['name']),
                'display_name' => $data['display_name'] ?? null,
                'device_type' => $data['device_type'] ?? 'pos_terminal',
                'description' => $data['description'] ?? null,
                'location_description' => $data['location_description'] ?? null,
                'status' => 'pending_registration',
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'version' => 1,
            ]);

            $pairingCode = $this->generatePairingCode();
            $registration = DeviceRegistration::query()->create([
                'device_id' => $device->id,
                'business_id' => $business->id,
                'pairing_code_digest' => $this->digest($pairingCode),
                'status' => 'pending',
                'expires_at' => now('UTC')->addMinutes(5),
            ]);

            $this->log($actor->id, 'device.registration_created', ['device_id' => $device->id, 'code' => $device->code]);

            return [
                'device' => $device->fresh(['branch', 'counter']),
                'registration' => $registration,
                'pairing_code' => $pairingCode,
            ];
        });
    }

    /**
     * @return array{registration: DeviceRegistration, pairing_code: string}
     */
    public function regeneratePairingCode(Device $device, User $actor): array
    {
        return DB::transaction(function () use ($device, $actor): array {
            DeviceRegistration::query()
                ->where('device_id', $device->id)
                ->whereIn('status', ['pending', 'pending_approval'])
                ->update(['status' => 'cancelled']);

            $pairingCode = $this->generatePairingCode();
            $registration = DeviceRegistration::query()->create([
                'device_id' => $device->id,
                'business_id' => $device->business_id,
                'pairing_code_digest' => $this->digest($pairingCode),
                'status' => 'pending',
                'expires_at' => now('UTC')->addMinutes(5),
            ]);

            $device->update(['status' => 'pending_registration', 'updated_by' => $actor->id]);
            $this->log($actor->id, 'device.pairing_regenerated', ['device_id' => $device->id]);

            return [
                'registration' => $registration,
                'pairing_code' => $pairingCode,
            ];
        });
    }

    /**
     * Target device submits pairing code -> transitions to pending_approval and binds client_proof.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{registration: DeviceRegistration, client_proof: string}
     */
    public function submitPairingCode(string $pairingCode, array $metadata = []): array
    {
        $normalised = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $pairingCode));
        $digest = $this->digest($normalised);

        return DB::transaction(function () use ($digest, $metadata): array {
            $registration = DeviceRegistration::query()
                ->where('pairing_code_digest', $digest)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $registration || $registration->expires_at->isPast()) {
                if ($registration && $registration->expires_at->isPast()) {
                    $registration->update(['status' => 'expired']);
                }
                throw ValidationException::withMessages([
                    'pairing_code' => 'Invalid or expired pairing code.',
                ]);
            }

            $clientProof = Str::random(64);

            $registration->update([
                'status' => 'pending_approval',
                'consumed_at' => now('UTC'),
                'requested_at' => now('UTC'),
                'requested_metadata' => $metadata,
                'client_proof_digest' => $this->digest($clientProof),
                'attempt_count' => $registration->attempt_count + 1,
            ]);

            $registration->device->update([
                'status' => 'pending_approval',
                'platform' => $metadata['platform'] ?? null,
                'browser_name' => $metadata['browser_name'] ?? null,
            ]);

            return [
                'registration' => $registration->fresh('device'),
                'client_proof' => $clientProof,
            ];
        });
    }

    public function approve(Device $device, User $actor): Device
    {
        return DB::transaction(function () use ($device, $actor): Device {
            $registration = $device->latestRegistration;
            if (! $registration || $registration->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'device' => 'Device is not awaiting approval.',
                ]);
            }

            $registration->update([
                'status' => 'approved',
                'approved_at' => now('UTC'),
                'approved_by' => $actor->id,
            ]);

            $device->update([
                'status' => 'registered',
                'approved_at' => now('UTC'),
                'approved_by' => $actor->id,
                'registered_at' => now('UTC'),
                'updated_by' => $actor->id,
                'version' => $device->version + 1,
            ]);

            $this->log($actor->id, 'device.approved', ['device_id' => $device->id]);

            return $device->fresh(['branch', 'counter']);
        });
    }

    public function reject(Device $device, User $actor): Device
    {
        return DB::transaction(function () use ($device, $actor): Device {
            $registration = $device->latestRegistration;
            if ($registration && in_array($registration->status, ['pending', 'pending_approval'], true)) {
                $registration->update([
                    'status' => 'rejected',
                    'rejected_at' => now('UTC'),
                    'rejected_by' => $actor->id,
                ]);
            }

            $device->update([
                'status' => 'revoked',
                'revoked_at' => now('UTC'),
                'revoked_by' => $actor->id,
                'updated_by' => $actor->id,
                'version' => $device->version + 1,
            ]);

            $this->log($actor->id, 'device.rejected', ['device_id' => $device->id]);

            return $device->fresh(['branch', 'counter']);
        });
    }

    /**
     * Target device completes registration using its bound client_proof cookie.
     */
    public function completeRegistration(string $registrationId, string $clientProof): string
    {
        return DB::transaction(function () use ($registrationId, $clientProof): string {
            $registration = DeviceRegistration::query()
                ->where('id', $registrationId)
                ->where('status', 'approved')
                ->lockForUpdate()
                ->first();

            if (! $registration || ! hash_equals((string) $registration->client_proof_digest, $this->digest($clientProof))) {
                throw ValidationException::withMessages([
                    'registration' => 'Unauthorised or invalid registration completion attempt.',
                ]);
            }

            $rawCredential = Str::random(64);

            DeviceCredential::query()
                ->where('device_id', $registration->device_id)
                ->where('status', 'active')
                ->update(['status' => 'rotated', 'revoked_at' => now('UTC')]);

            DeviceCredential::query()->create([
                'device_id' => $registration->device_id,
                'credential_digest' => $this->digest($rawCredential),
                'status' => 'active',
            ]);

            $registration->update(['status' => 'completed']);

            return $rawCredential;
        });
    }

    public function suspend(Device $device, User $actor): Device
    {
        $device->update([
            'status' => 'suspended',
            'suspended_at' => now('UTC'),
            'updated_by' => $actor->id,
            'version' => $device->version + 1,
        ]);
        $this->log($actor->id, 'device.suspended', ['device_id' => $device->id]);

        return $device->fresh();
    }

    public function restoreAccess(Device $device, User $actor): Device
    {
        if ($device->status !== 'suspended') {
            throw ValidationException::withMessages([
                'device' => 'Only suspended devices can be restored.',
            ]);
        }

        $device->update([
            'status' => 'registered',
            'suspended_at' => null,
            'updated_by' => $actor->id,
            'version' => $device->version + 1,
        ]);
        $this->log($actor->id, 'device.restored_access', ['device_id' => $device->id]);

        return $device->fresh();
    }

    public function revoke(Device $device, User $actor): Device
    {
        return DB::transaction(function () use ($device, $actor): Device {
            DeviceCredential::query()
                ->where('device_id', $device->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'revoked',
                    'revoked_at' => now('UTC'),
                    'revoked_by' => $actor->id,
                ]);

            DeviceRegistration::query()
                ->where('device_id', $device->id)
                ->whereIn('status', ['pending', 'pending_approval', 'approved'])
                ->update(['status' => 'cancelled']);

            $device->update([
                'status' => 'revoked',
                'revoked_at' => now('UTC'),
                'revoked_by' => $actor->id,
                'updated_by' => $actor->id,
                'version' => $device->version + 1,
            ]);

            $this->log($actor->id, 'device.revoked', ['device_id' => $device->id]);

            return $device->fresh();
        });
    }

    public function archive(Device $device, User $actor): Device
    {
        return DB::transaction(function () use ($device, $actor): Device {
            $this->revoke($device, $actor);
            $device->update([
                'status' => 'archived',
                'archived_at' => now('UTC'),
                'updated_by' => $actor->id,
                'version' => $device->version + 1,
            ]);
            $this->log($actor->id, 'device.archived', ['device_id' => $device->id]);

            return $device->fresh();
        });
    }

    public function verifyCredential(string $rawCredential): ?Device
    {
        $credential = DeviceCredential::query()
            ->where('credential_digest', $this->digest($rawCredential))
            ->where('status', 'active')
            ->first();

        if (! $credential || $credential->device?->status !== 'registered') {
            return null;
        }

        return $credential->device;
    }

    protected function generatePairingCode(): string
    {
        $alphabet = self::PAIRING_ALPHABET;
        $max = strlen($alphabet) - 1;
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }

    protected function digest(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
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
