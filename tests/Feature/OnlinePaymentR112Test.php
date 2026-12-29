<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\OnlineSandboxPaymentService;
use Tests\TestCase;

class OnlinePaymentR112Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('online_payment_intents')) {
            $this->artisan('migrate');
        }
    }

    protected function createSandboxOrder(): string
    {
        $add = $this->postJson('/api/public/branches/southampton/cart/items', [
            'menu_item_id' => 1,
            'quantity' => 2,
        ])->assertStatus(201);

        $sub = $this->postJson('/api/public/branches/southampton/cart/submit', [
            'cart_ulid' => $add->json('cart.cart_ulid'),
            'operation_ulid' => 'op_r112_' . uniqid(),
        ])->assertStatus(201);

        return $sub->json('order.order_ulid');
    }

    public function test_fixture_a_valid_webhook_transitions_to_sandbox_paid(): void
    {
        $orderUlid = $this->createSandboxOrder();
        $this->postJson("/api/public/branches/southampton/orders/{$orderUlid}/payment-intent", [
            'operation_ulid' => 'op_intent_a',
        ])->assertStatus(201);

        $payload = [
            'branch_id' => 1,
            'order_ulid' => $orderUlid,
            'webhook_event_id' => 'evt_valid_a',
            'status' => 'SANDBOX_PAID',
        ];
        $sig = app(OnlineSandboxPaymentService::class)->signPayload($payload);

        $this->withHeaders(['X-Sandbox-Signature' => $sig])
            ->postJson('/api/webhooks/online-payment/sandbox', $payload)
            ->assertStatus(200)
            ->assertJsonPath('processing_status', 'PROCESSED');

        $this->getJson("/api/public/branches/southampton/orders/{$orderUlid}/confirmation")
            ->assertStatus(200)
            ->assertJsonPath('confirmation_status', 'SANDBOX_PAID')
            ->assertJsonPath('notification_status', 'QUEUED_DEV_STUB')
            ->assertJsonPath('non_posting_receipt', true);
    }

    public function test_fixture_b_invalid_webhook_signature_returns_401(): void
    {
        $orderUlid = $this->createSandboxOrder();
        $this->withHeaders(['X-Sandbox-Signature' => 'bad_sig'])
            ->postJson('/api/webhooks/online-payment/sandbox', [
                'branch_id' => 1,
                'order_ulid' => $orderUlid,
                'webhook_event_id' => 'evt_bad_sig',
                'status' => 'SANDBOX_PAID',
            ])
            ->assertStatus(401)
            ->assertJsonPath('error', 'INVALID_WEBHOOK_SIGNATURE');

        $wh = DB::table('online_payment_webhooks')->where('webhook_event_id', 'evt_bad_sig')->first();
        $this->assertSame('REJECTED_SIGNATURE', $wh->processing_status);
    }

    public function test_fixture_c_duplicate_webhook_event_is_ignored(): void
    {
        $orderUlid = $this->createSandboxOrder();
        $this->postJson("/api/public/branches/southampton/orders/{$orderUlid}/payment-intent", [
            'operation_ulid' => 'op_intent_c',
        ])->assertStatus(201);

        $payload = [
            'branch_id' => 1,
            'order_ulid' => $orderUlid,
            'webhook_event_id' => 'evt_dup_c',
            'status' => 'SANDBOX_PAID',
        ];
        $sig = app(OnlineSandboxPaymentService::class)->signPayload($payload);

        $this->withHeaders(['X-Sandbox-Signature' => $sig])
            ->postJson('/api/webhooks/online-payment/sandbox', $payload)
            ->assertStatus(200)
            ->assertJsonPath('processing_status', 'PROCESSED');

        $this->withHeaders(['X-Sandbox-Signature' => $sig])
            ->postJson('/api/webhooks/online-payment/sandbox', $payload)
            ->assertStatus(200)
            ->assertJsonPath('processing_status', 'DUPLICATE_IGNORED');
    }

    public function test_fixture_d_pending_and_failed_states_never_fake_paid(): void
    {
        $orderUlid = $this->createSandboxOrder();
        $this->postJson("/api/public/branches/southampton/orders/{$orderUlid}/payment-intent", [
            'operation_ulid' => 'op_intent_d',
        ])->assertStatus(201);

        $payload = [
            'branch_id' => 1,
            'order_ulid' => $orderUlid,
            'webhook_event_id' => 'evt_pending_d',
            'status' => 'PENDING',
        ];
        $sig = app(OnlineSandboxPaymentService::class)->signPayload($payload);

        $this->withHeaders(['X-Sandbox-Signature' => $sig])
            ->postJson('/api/webhooks/online-payment/sandbox', $payload)
            ->assertStatus(200);

        $this->getJson("/api/public/branches/southampton/orders/{$orderUlid}/confirmation")
            ->assertStatus(200)
            ->assertJsonPath('confirmation_status', 'PENDING_VERIFICATION');
    }

    public function test_fixture_e_ignores_client_tampered_amount_pence(): void
    {
        $orderUlid = $this->createSandboxOrder();
        $res = $this->postJson("/api/public/branches/southampton/orders/{$orderUlid}/payment-intent", [
            'amount_pence' => 1,
            'operation_ulid' => 'op_intent_e',
        ])->assertStatus(201);

        $this->assertSame(1598, (int) $res->json('intent.amount_pence'));
    }
}
