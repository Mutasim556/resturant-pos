<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Device;
use Modules\Business\Models\RbacAuditLog;
use Modules\Business\Models\RestaurantSetting;

class EffectiveSettingsService
{
    /**
     * @return array<string, array{value: mixed, source: string, is_override: bool, version: int}>
     */
    public function resolveAll(Business $business, string $scopeType = 'business', ?string $scopeId = null): array
    {
        $resolvedScopeId = $scopeId ?: $business->id;

        return Cache::remember(
            $this->cacheKey($business->id, $scopeType, $resolvedScopeId),
            now()->addMinutes(15),
            function () use ($business, $scopeType, $resolvedScopeId): array {
                $chain = $this->buildScopeChain($business, $scopeType, $resolvedScopeId);
                $rows = RestaurantSetting::query()
                    ->where('business_id', $business->id)
                    ->get()
                    ->groupBy(fn ($r) => "{$r->scope_type}:{$r->scope_id}");

                $result = [];
                foreach (SettingsRegistry::all() as $key => $def) {
                    $effectiveValue = $def['default'];
                    $source = 'Application Default';
                    $isOverride = false;
                    $version = 1;

                    foreach ($chain as $step) {
                        $bucket = $rows->get("{$step['type']}:{$step['id']}");
                        $match = $bucket?->firstWhere('setting_key', $key);
                        if ($match !== null) {
                            $effectiveValue = $match->value['v'] ?? $def['default'];
                            $source = $step['label'];
                            $isOverride = ($step['type'] === $scopeType && $step['id'] === $resolvedScopeId && $scopeType !== 'business');
                            $version = $match->version;
                        }
                    }

                    $result[$key] = [
                        'value' => $effectiveValue,
                        'source' => $source,
                        'is_override' => $isOverride,
                        'version' => $version,
                    ];
                }

                return $result;
            }
        );
    }

    public function updateSetting(Business $business, User $actor, string $scopeType, string $scopeId, string $key, mixed $value): RestaurantSetting
    {
        $def = SettingsRegistry::get($key);
        if (! $def) {
            throw ValidationException::withMessages(['setting_key' => "Unknown setting key [{$key}]."]);
        }

        if ($def['availability'] !== 'active') {
            throw ValidationException::withMessages(['setting_key' => "Setting [{$key}] is planned and not yet active."]);
        }

        if (! in_array($scopeType, $def['scopes'], true)) {
            throw ValidationException::withMessages(['scope_type' => "Scope [{$scopeType}] is not permitted for [{$key}]."]);
        }

        $typedValue = $this->validateValue($def, $value);

        if (! empty($def['restrictive']) && $typedValue === true && $scopeType !== 'business') {
            $parentScope = $this->getParentScope($business, $scopeType, $scopeId);
            if ($parentScope) {
                $parentResolved = $this->resolveAll($business, $parentScope['type'], $parentScope['id']);
                if (($parentResolved[$key]['value'] ?? true) === false) {
                    throw ValidationException::withMessages([
                        'value' => "Cannot enable [{$def['display_name']}] because it is disabled at the parent {$parentScope['type']} level.",
                    ]);
                }
            }
        }

        return DB::transaction(function () use ($business, $actor, $scopeType, $scopeId, $key, $typedValue): RestaurantSetting {
            $existing = RestaurantSetting::query()
                ->where('business_id', $business->id)
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->where('setting_key', $key)
                ->first();

            $prev = $existing?->value['v'] ?? null;

            if ($existing) {
                $existing->update([
                    'value' => ['v' => $typedValue],
                    'version' => $existing->version + 1,
                    'updated_by' => $actor->id,
                ]);
                $record = $existing;
            } else {
                $record = RestaurantSetting::query()->create([
                    'business_id' => $business->id,
                    'scope_type' => $scopeType,
                    'scope_id' => $scopeId,
                    'setting_key' => $key,
                    'value' => ['v' => $typedValue],
                    'version' => 1,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            }

            $this->invalidate($business->id, $scopeType, $scopeId);

            RbacAuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'settings.updated',
                'previous_state' => ['key' => $key, 'scope' => "{$scopeType}:{$scopeId}", 'value' => $prev],
                'new_state' => ['key' => $key, 'scope' => "{$scopeType}:{$scopeId}", 'value' => $typedValue],
                'created_at' => now(),
            ]);

            return $record;
        });
    }

    public function resetToInherited(Business $business, User $actor, string $scopeType, string $scopeId, string $key): void
    {
        RestaurantSetting::query()
            ->where('business_id', $business->id)
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->where('setting_key', $key)
            ->delete();

        $this->invalidate($business->id, $scopeType, $scopeId);

        RbacAuditLog::query()->create([
            'actor_id' => $actor->id,
            'action' => 'settings.reset',
            'new_state' => ['key' => $key, 'scope' => "{$scopeType}:{$scopeId}"],
            'created_at' => now(),
        ]);
    }

    public function invalidate(string $businessId, string $scopeType, string $scopeId): void
    {
        Cache::forget($this->cacheKey($businessId, $scopeType, $scopeId));
        if ($scopeType === 'business') {
            foreach (Branch::query()->where('business_id', $businessId)->pluck('id') as $branchId) {
                Cache::forget($this->cacheKey($businessId, 'branch', $branchId));
            }
            foreach (BillingCounter::query()->where('business_id', $businessId)->pluck('id') as $counterId) {
                Cache::forget($this->cacheKey($businessId, 'counter', $counterId));
            }
            foreach (Device::query()->where('business_id', $businessId)->pluck('id') as $deviceId) {
                Cache::forget($this->cacheKey($businessId, 'device', $deviceId));
            }
        }
    }

    protected function validateValue(array $def, mixed $value): mixed
    {
        return match ($def['type']) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? throw ValidationException::withMessages(['value' => 'Must be a boolean.']),
            'integer' => is_numeric($value) ? (int) $value : throw ValidationException::withMessages(['value' => 'Must be an integer.']),
            'enum' => in_array((string) $value, $def['options'] ?? [], true) ? (string) $value : throw ValidationException::withMessages(['value' => 'Invalid option selected.']),
            default => (string) $value,
        };
    }

    /**
     * @return array<int, array{type: string, id: string, label: string}>
     */
    protected function buildScopeChain(Business $business, string $scopeType, string $scopeId): array
    {
        $chain = [['type' => 'business', 'id' => $business->id, 'label' => 'Business']];

        if ($scopeType === 'branch') {
            $chain[] = ['type' => 'branch', 'id' => $scopeId, 'label' => 'Branch Override'];
        } elseif ($scopeType === 'counter') {
            $counter = BillingCounter::query()->find($scopeId);
            if ($counter) {
                $chain[] = ['type' => 'branch', 'id' => $counter->branch_id, 'label' => 'Inherited from Branch'];
                $chain[] = ['type' => 'counter', 'id' => $counter->id, 'label' => 'Counter Override'];
            }
        } elseif ($scopeType === 'device') {
            $device = Device::query()->find($scopeId);
            if ($device) {
                $chain[] = ['type' => 'branch', 'id' => $device->branch_id, 'label' => 'Inherited from Branch'];
                if ($device->counter_id) {
                    $chain[] = ['type' => 'counter', 'id' => $device->counter_id, 'label' => 'Inherited from Counter'];
                }
                $chain[] = ['type' => 'device', 'id' => $device->id, 'label' => 'Device Preference'];
            }
        }

        return $chain;
    }

    protected function getParentScope(Business $business, string $scopeType, string $scopeId): ?array
    {
        if ($scopeType === 'branch') {
            return ['type' => 'business', 'id' => $business->id];
        }
        if ($scopeType === 'counter') {
            $counter = BillingCounter::query()->find($scopeId);
            return $counter ? ['type' => 'branch', 'id' => $counter->branch_id] : null;
        }
        if ($scopeType === 'device') {
            $device = Device::query()->find($scopeId);
            if (! $device) {
                return null;
            }
            return $device->counter_id
                ? ['type' => 'counter', 'id' => $device->counter_id]
                : ['type' => 'branch', 'id' => $device->branch_id];
        }

        return null;
    }

    protected function cacheKey(string $businessId, string $scopeType, string $scopeId): string
    {
        return "settings:{$businessId}:{$scopeType}:{$scopeId}";
    }
}
