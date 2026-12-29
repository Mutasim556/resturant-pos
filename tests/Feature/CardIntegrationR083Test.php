<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\CardWebhookService;
use Modules\Business\Services\SandboxCardGatewayService;
use Tests\TestCase;

class CardIntegrationR083Test extends TestCase
{
    private SandboxCardGatewayService $gateway;
    private CardWebhookService $webhook;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('card_payment_operations')) {
            $this->artisan('migrate');
        }
        $this->gateway = app(SandboxCardGatewayService::class);
        $this->webhook = app(CardWebhookService::class);
    }

    public function test_r083_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('card_payment_operations'));
        $this->assertTrue(Schema::hasTable('card_webhook_events'));
        $this->assertTrue(Schema::hasTable('card_integration_audits'));

        $businessId = 9083;
        $branchId = 90831;
        $otherBranchId = 90832;

        $attemptUlid = (string) Str::ulid();
        $attemptId = DB::table('payment_attempts')->insertGetId([
            'attempt_ulid' => $attemptUlid,
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_ulid' => (string) Str::ulid(),
            'tender_code' => 'CARD',
            'amount_pence' => 2196,
            'currency' => 'GBP',
            'status' => 'CREATED',
            'attempt_key' => 'r083-attempt-1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Fixture A: Authorize + single capture
        $auth = $this->gateway->authorize($businessId, $branchId, $attemptUlid, [
            'idempotency_key' => 'auth-r083-1',
            'provider_ref_masked' => 'sb_pi_99182',
            'amount_pence' => 2196,
        ]);
        $this->assertSame('AUTHORIZED_SANDBOX', $auth['attempt']->status);
        $this->assertSame('sb_pi_99182', $auth['operation']->provider_ref_masked);

        $cap = $this->gateway->capture($businessId, $branchId, $attemptUlid, [
            'capture_key' => 'cap-r083-1',
        ]);
        $this->assertSame('CAPTURED_SANDBOX', $cap['attempt']->status);
        $this->assertSame(2196, $cap['captured_total_pence']);

        // Fixture B: Double-capture prevention
        try {
            $this->gateway->capture($businessId, $branchId, $attemptUlid, [
                'capture_key' => 'cap-r083-2-different-key',
            ]);
            $this->fail('Expected 409 DOUBLE_CAPTURE_PREVENTED');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture C: Decline & Timeout/Unknown
        $attempt2Ulid = (string) Str::ulid();
        DB::table('payment_attempts')->insert([
            'attempt_ulid' => $attempt2Ulid,
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_ulid' => (string) Str::ulid(),
            'tender_code' => 'CARD',
            'amount_pence' => 1500,
            'currency' => 'GBP',
            'status' => 'CREATED',
            'attempt_key' => 'r083-attempt-2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $declined = $this->gateway->simulateOutcome($businessId, $branchId, $attempt2Ulid, 'DECLINED');
        $this->assertSame('DECLINED', $declined['status']);

        $timeout = $this->gateway->simulateOutcome($businessId, $branchId, $attempt2Ulid, 'TIMEOUT');
        $this->assertSame('RECONCILE_REQUIRED', $timeout['status']);

        // Fixture D: Webhook signature & replay
        $rawPayload = json_encode(['event' => 'payment_intent.succeeded', 'attempt' => $attemptUlid]);
        $secret = 'test-sandbox-secret';
        try {
            $this->webhook->handleWebhook($businessId, $branchId, 'SNG_CARD_SANDBOX', 'evt_r083_1', 'invalid-sig', $rawPayload, $attemptId, $secret);
            $this->fail('Expected 401 WEBHOOK_SIG_INVALID');
        } catch (HttpResponseException $e) {
            $this->assertSame(401, $e->getResponse()->getStatusCode());
        }

        $validSig = hash_hmac('sha256', $rawPayload, $secret);
        $first = $this->webhook->handleWebhook($businessId, $branchId, 'SNG_CARD_SANDBOX', 'evt_r083_1', $validSig, $rawPayload, $attemptId, $secret);
        $this->assertSame('APPLIED', $first['status']);

        $dup = $this->webhook->handleWebhook($businessId, $branchId, 'SNG_CARD_SANDBOX', 'evt_r083_1', $validSig, $rawPayload, $attemptId, $secret);
        $this->assertSame('DUPLICATE_SKIPPED', $dup['status']);

        // Fixture E: Cross-branch isolation
        try {
            $this->gateway->capture($businessId, $otherBranchId, $attemptUlid, [
                'capture_key' => 'cap-cross-branch',
            ]);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
