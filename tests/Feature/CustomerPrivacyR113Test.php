<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\CustomerPrivacyService;
use Tests\TestCase;

class CustomerPrivacyR113Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('customer_accounts')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_save_default_address(): void
    {
        $service = app(CustomerPrivacyService::class);
        $accountId = $service->ensureDemoAccount();

        $res = $this->postJson('/api/public/account/addresses', [
            'account_id' => $accountId,
            'line_1' => '10 High Street',
            'postcode' => 'SO14 7AA',
            'is_default' => true,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('addresses.0.postcode', 'SO14 7AA')
            ->assertJsonPath('addresses.0.is_default', 1);
    }

    public function test_fixture_b_cross_account_idor_returns_403(): void
    {
        $service = app(CustomerPrivacyService::class);
        $accountId = $service->ensureDemoAccount();

        $this->getJson("/api/public/account/profile?account_id={$accountId}&acting_account_id=999")
            ->assertStatus(403)
            ->assertJsonPath('error', 'CROSS_ACCOUNT_FORBIDDEN');
    }

    public function test_fixture_c_consent_grant_and_revoke_appends_immutable_rows(): void
    {
        $service = app(CustomerPrivacyService::class);
        $accountId = $service->ensureDemoAccount();

        $this->postJson('/api/public/account/consents', [
            'account_id' => $accountId,
            'consent_key' => 'PROMO_EMAIL',
            'status' => 'GRANTED',
        ])->assertStatus(201);

        $this->postJson('/api/public/account/consents', [
            'account_id' => $accountId,
            'consent_key' => 'PROMO_EMAIL',
            'status' => 'REVOKED',
        ])->assertStatus(201);

        $count = DB::table('customer_consent_logs')->where('customer_account_id', $accountId)->count();
        $this->assertSame(2, $count);
    }

    public function test_fixture_d_dsar_export_returns_scoped_payload(): void
    {
        $service = app(CustomerPrivacyService::class);
        $accountId = $service->ensureDemoAccount();

        $res = $this->postJson('/api/public/account/privacy-requests', [
            'account_id' => $accountId,
            'request_type' => 'EXPORT',
            'operation_ulid' => 'op_dsar_export_d',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('request.status', 'EXPORT_READY_DEV')
            ->assertJsonPath('export_payload.account.id', $accountId);
    }

    public function test_fixture_e_anonymisation_redacts_pii_and_is_idempotent(): void
    {
        $service = app(CustomerPrivacyService::class);
        $accountId = $service->ensureDemoAccount();

        $first = $this->postJson('/api/public/account/privacy-requests', [
            'account_id' => $accountId,
            'request_type' => 'DELETE_ANONYMISE',
            'operation_ulid' => 'op_dsar_anon_e',
        ])->assertStatus(201)
            ->assertJsonPath('request.status', 'COMPLETED_ANON');

        $replay = $this->postJson('/api/public/account/privacy-requests', [
            'account_id' => $accountId,
            'request_type' => 'DELETE_ANONYMISE',
            'operation_ulid' => 'op_dsar_anon_e',
        ])->assertStatus(200)
            ->assertJsonPath('idempotent_replay', true);

        $acct = DB::table('customer_accounts')->where('id', $accountId)->first();
        $this->assertSame('REDACTED_CUSTOMER', $acct->display_name);
        $this->assertSame('ANONYMISED', $acct->status);
    }
}
