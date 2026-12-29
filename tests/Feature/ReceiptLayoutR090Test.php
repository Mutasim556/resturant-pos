<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\ReceiptLayoutService;
use Tests\TestCase;

class ReceiptLayoutR090Test extends TestCase
{
    private ReceiptLayoutService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('receipt_reprint_audits')) {
            $this->artisan('migrate');
        }
        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function ($table) {
                $table->id();
                $table->string('order_ulid', 26)->unique();
                $table->unsignedBigInteger('business_id');
                $table->unsignedBigInteger('branch_id');
                $table->string('order_number', 64);
                $table->unsignedBigInteger('subtotal_pence')->default(0);
                $table->unsignedBigInteger('discount_pence')->default(0);
                $table->unsignedBigInteger('tax_pence')->default(0);
                $table->unsignedBigInteger('total_pence')->default(0);
                $table->unsignedInteger('reprint_count')->default(0);
                $table->timestamps();
            });
        }
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'reprint_count')) {
            Schema::table('orders', function ($table) {
                $table->unsignedInteger('reprint_count')->default(0);
            });
        }
        $this->service = app(ReceiptLayoutService::class);
    }

    public function test_r090_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('receipt_reprint_audits'));
        $this->assertTrue(Schema::hasColumn('orders', 'reprint_count'));

        $businessId = 9090;
        $branchId = 90901;
        $otherBranchId = 90902;

        $orderId = DB::table('orders')->insertGetId([
            'order_ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_number' => 'ORD-2026-9090',
            'subtotal_pence' => 2396,
            'discount_pence' => 200,
            'tax_pence' => 0,
            'total_pence' => 2196,
            'reprint_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Fixture A + D: Multi-format render & unresolved VAT guard
        foreach (['58mm', '80mm', 'A4'] as $format) {
            $r = $this->service->buildReceipt($businessId, $branchId, $orderId, $format);
            $this->assertSame($format, $r['format']);
            $this->assertSame('ORD-2026-9090', $r['order_number']);
            $this->assertSame(2196, $r['totals']['payable_pence']);
            $this->assertSame('ETA_PLACEHOLDER', $r['eta_mode']);
            $this->assertSame('DRAFT_CONFIGURED', $r['vat_status']);
            $this->assertSame('ORIGINAL', $r['reprint_indicator']);
        }

        // Fixture B: Reprint no-posting invariant (0 -> 2)
        $rep1 = $this->service->reprint($businessId, $branchId, $orderId, [
            'operation_ulid' => 'op-r090-1',
            'format' => '80mm',
            'reason_code' => 'CUSTOMER_COPY',
        ]);
        $this->assertTrue($rep1['non_posting_verified']);
        $this->assertSame(1, $rep1['receipt']['reprint_count']);
        $this->assertSame('REPRINT #1', $rep1['receipt']['reprint_indicator']);

        $rep2 = $this->service->reprint($businessId, $branchId, $orderId, [
            'operation_ulid' => 'op-r090-2',
            'format' => '58mm',
            'reason_code' => 'KITCHEN_COPY',
        ]);
        $this->assertSame(2, $rep2['receipt']['reprint_count']);
        $this->assertSame('REPRINT #2', $rep2['receipt']['reprint_indicator']);

        // Fixture C: Idempotent replay
        $replay = $this->service->reprint($businessId, $branchId, $orderId, [
            'operation_ulid' => 'op-r090-2',
            'format' => '58mm',
        ]);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame(2, $replay['receipt']['reprint_count']);

        // Fixture E: Cross-branch isolation (403)
        try {
            $this->service->buildReceipt($businessId, $otherBranchId, $orderId, '80mm');
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
