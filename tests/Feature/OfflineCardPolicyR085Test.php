<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\OfflineCardPolicyService;
use Tests\TestCase;

class OfflineCardPolicyR085Test extends TestCase
{
    private OfflineCardPolicyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('deferred_card_records')) {
            $this->artisan('migrate');
        }
        $this->service = app(OfflineCardPolicyService::class);
    }

    public function test_r085_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('deferred_card_records'));
        $this->assertTrue(Schema::hasTable('offline_card_policy_audits'));

        $businessId = 9085;
        $branchId = 90851;

        DB::table('card_provider_profiles')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'provider_code' => 'SNG_CARD_SANDBOX',
            'profile_key' => 'SNG-CARD-SANDBOX-V1',
            'environment_mode' => 'SANDBOX_DEV',
            'merchant_status' => 'SANDBOX_ONLY',
            'offline_capability' => 'DISABLED',
            'profile_version' => 1,
            'live_capture_permitted' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Fixture A: Denied when unpermitted
        try {
            $this->service->defer($businessId, $branchId, [
                'amount_pence' => 2196,
                'reconciliation_key' => 'rec-r085-a',
            ]);
            $this->fail('Expected 422 OFFLINE_CARD_DENIED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }
        $this->assertDatabaseHas('offline_card_policy_audits', [
            'event_type' => 'OFFLINE_CARD_DENIED',
        ]);

        // Enable PROVIDER_MANAGED_ONLY
        DB::table('card_provider_profiles')
            ->where('branch_id', $branchId)
            ->update(['offline_capability' => 'PROVIDER_MANAGED_ONLY']);

        // Fixture B: Permitted provider-managed defer
        $def = $this->service->defer($businessId, $branchId, [
            'amount_pence' => 2196,
            'reconciliation_key' => 'rec-r085-b',
            'provider_ref_masked' => 'sb_def_771',
        ]);
        $this->assertFalse($def['idempotent_replay']);
        $this->assertSame('PENDING_DEFERRED_SETTLEMENT', $def['record']->status);
        $this->assertSame(2196, (int) $def['record']->amount_pence);
        $this->assertSame('sb_def_771', $def['record']->provider_ref_masked);

        // Fixture C: Later settlement & replay
        $settle1 = $this->service->resolve($businessId, $branchId, $def['record']->deferred_ulid, [
            'action' => 'SETTLE',
            'version' => 1,
        ]);
        $this->assertFalse($settle1['idempotent_replay']);
        $this->assertSame('SETTLED_DEFERRED_DEV', $settle1['record']->status);
        $this->assertSame(2196, $settle1['added_credit_pence']);

        $settle2 = $this->service->resolve($businessId, $branchId, $def['record']->deferred_ulid, [
            'action' => 'SETTLE',
        ]);
        $this->assertTrue($settle2['idempotent_replay']);
        $this->assertSame(0, $settle2['added_credit_pence']);

        // Fixture D: Later decline & manual recovery
        $def2 = $this->service->defer($businessId, $branchId, [
            'amount_pence' => 1500,
            'reconciliation_key' => 'rec-r085-d',
            'provider_ref_masked' => 'sb_def_772',
        ]);
        $declined = $this->service->resolve($businessId, $branchId, $def2['record']->deferred_ulid, [
            'action' => 'DECLINE',
            'version' => 1,
        ]);
        $this->assertSame('DECLINED_POST_DEFER', $declined['record']->status);

        $manual = $this->service->resolve($businessId, $branchId, $def2['record']->deferred_ulid, [
            'action' => 'MANUAL_RECOVERY',
            'recovery_reason' => 'Customer paid cash at counter after post-defer decline',
            'version' => 2,
        ]);
        $this->assertSame('MANUAL_RECOVERY_REQUIRED', $manual['record']->status);

        // Fixture E: Raw card data rejection (422)
        try {
            $this->service->defer($businessId, $branchId, [
                'amount_pence' => 1000,
                'pan' => '4111111111111111',
                'cvv' => '123',
            ]);
            $this->fail('Expected 422 PCI_SENSITIVE_REJECTED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }
    }
}
