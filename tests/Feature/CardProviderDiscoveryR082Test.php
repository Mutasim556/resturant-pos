<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\CardProviderDiscoveryService;
use Tests\TestCase;

class CardProviderDiscoveryR082Test extends TestCase
{
    private CardProviderDiscoveryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('card_provider_profiles')) {
            $this->artisan('migrate');
        }
        $this->service = app(CardProviderDiscoveryService::class);
    }

    public function test_r082_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('card_provider_profiles'));
        $this->assertTrue(Schema::hasTable('card_provider_discovery_audits'));

        $businessId = 9082;
        $branchId = 90821;
        $otherBranchId = 90822;

        // Clean any prior test rows for this synthetic branch
        $existingIds = DB::table('card_provider_profiles')
            ->whereIn('branch_id', [$branchId, $otherBranchId])
            ->pluck('id');
        if ($existingIds->isNotEmpty()) {
            DB::table('card_provider_discovery_audits')->whereIn('card_provider_profile_id', $existingIds)->delete();
            DB::table('card_provider_profiles')->whereIn('id', $existingIds)->delete();
        }

        // Fixture A: Sandbox discovery save
        $initial = $this->service->getOrCreateDefaultProfile($businessId, $branchId);
        $profile = $initial['profile'];
        $this->assertSame('SNG-CARD-SANDBOX-V1', $profile['profile_key']);
        $this->assertSame('SANDBOX_DEV', $profile['environment_mode']);
        $this->assertSame('SANDBOX_ONLY', $profile['merchant_status']);
        $this->assertSame('DISABLED', $profile['offline_capability']);
        $this->assertFalse($profile['live_capture_permitted']);
        $this->assertSame(1, $profile['profile_version']);
        $this->assertSame('SANDBOX_DEV_READY', $initial['gate']['gate_status']);

        // Fixture B: Live-capture bypass block (422 + GATE_BLOCKED)
        try {
            $this->service->updateProfile($businessId, $branchId, $profile['ulid'], [
                'live_capture_permitted' => true,
                'profile_version' => 1,
                'operation_ulid' => 'op-r082-b',
            ]);
            $this->fail('Expected HttpResponseException 422 for live_capture_permitted=true');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }
        $this->assertDatabaseHas('card_provider_discovery_audits', [
            'card_provider_profile_id' => $profile['id'],
            'event_type' => 'GATE_BLOCKED',
        ]);

        // Fixture C: Sensitive payload rejection (422)
        try {
            $this->service->updateProfile($businessId, $branchId, $profile['ulid'], [
                'pan' => '4111111111111111',
                'cvv' => '123',
                'profile_version' => 1,
            ]);
            $this->fail('Expected HttpResponseException 422 for sensitive payload');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Valid update bumps profile_version to 2
        $updated = $this->service->updateProfile($businessId, $branchId, $profile['ulid'], [
            'terminal_model' => 'Ingenico Move/5000 (Sandbox)',
            'profile_version' => 1,
            'operation_ulid' => 'op-r082-update-1',
        ]);
        $this->assertSame(2, $updated['profile']['profile_version']);

        // Fixture D: Stale version fence (409)
        try {
            $this->service->updateProfile($businessId, $branchId, $profile['ulid'], [
                'terminal_model' => 'Stale Update',
                'profile_version' => 1,
                'operation_ulid' => 'op-r082-stale',
            ]);
            $this->fail('Expected HttpResponseException 409 for stale profile_version');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture E: Cross-branch isolation (403)
        try {
            $this->service->updateProfile($businessId, $otherBranchId, $profile['ulid'], [
                'terminal_model' => 'Cross Branch',
                'profile_version' => 2,
            ]);
            $this->fail('Expected HttpResponseException 403 for cross-branch access');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
