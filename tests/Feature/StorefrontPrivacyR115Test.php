<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\StorefrontPrivacyVerificationService;
use Tests\TestCase;

class StorefrontPrivacyR115Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('storefront_verification_runs')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_to_d_storefront_verification_passes_with_zero_drift(): void
    {
        $service = app(StorefrontPrivacyVerificationService::class);
        $res = $service->verifyBranch(1, 1, ['run_key' => 'r115_full_pass']);

        $this->assertFalse($res['idempotent_replay']);
        $this->assertSame('PASS', $res['run']->status);
        $this->assertSame(5, (int) $res['run']->scenario_count);
        $this->assertSame(0, (int) $res['run']->leak_count);
        $this->assertSame(0, (int) $res['run']->tamper_bypass_count);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(StorefrontPrivacyVerificationService::class);
        $first = $service->verifyBranch(1, 1, ['run_key' => 'r115_e_rep']);
        $replay = $service->verifyBranch(1, 1, ['run_key' => 'r115_e_rep']);

        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/storefront/verification/runs?branch_id=2')
            ->assertStatus(403);
    }
}
