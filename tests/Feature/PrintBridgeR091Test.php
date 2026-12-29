<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\PrintBridgeService;
use Tests\TestCase;

class PrintBridgeR091Test extends TestCase
{
    private PrintBridgeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('printer_assignments')) {
            $this->artisan('migrate');
        }
        $this->service = app(PrintBridgeService::class);
    }

    public function test_r091_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('printer_assignments'));
        $this->assertTrue(Schema::hasTable('print_jobs'));
        $this->assertTrue(Schema::hasTable('print_bridge_audits'));

        $businessId = 9091;
        $branchId = 90911;

        // Fixture A: Assignment & initial job
        $printerRes = $this->service->upsertPrinter($businessId, $branchId, 'PRT-POS02-80', [
            'label' => 'Front Counter 80mm',
            'paper_width' => '80mm',
            'drawer_kick_enabled' => true,
            'assigned_register_id' => 'REG-02',
        ]);
        $printer = $printerRes['printer'];
        $this->assertSame('PRT-POS02-80', $printer->printer_code);
        $this->assertSame(1, (int) $printer->version);

        $jobRes = $this->service->dispatchJob($businessId, $branchId, [
            'printer_assignment_id' => $printer->id,
            'order_id' => 4,
            'order_number' => 'ORD-20261220-004',
            'idempotency_key' => 'prt-r091-a',
            'job_kind' => 'INITIAL_PRINT',
        ]);
        $this->assertFalse($jobRes['idempotent_replay']);
        $this->assertNotEmpty($jobRes['job']->job_ulid);
        $this->assertNotEmpty($jobRes['job']->payload_hash);
        $this->assertSame(1, (int) $jobRes['job']->version);

        // Fixture B: Unknown outcome lock
        $unknownJob = $this->service->dispatchJob($businessId, $branchId, [
            'printer_assignment_id' => $printer->id,
            'order_id' => 5,
            'idempotency_key' => 'prt-r091-b',
            'status' => 'UNKNOWN_OUTCOME',
        ])['job'];

        try {
            $this->service->retryJob($businessId, $branchId, $unknownJob->job_ulid, []);
            $this->fail('Expected 409 UNKNOWN_OUTCOME_RECONCILE_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        $reconciled = $this->service->reconcileUnknown($businessId, $branchId, $unknownJob->job_ulid, [
            'resolution' => 'CONFIRMED_PRINTED',
        ]);
        $this->assertSame('RECONCILED', $reconciled['job']->status);

        // Fixture C: Reprint non-posting
        $reprint = $this->service->dispatchJob($businessId, $branchId, [
            'printer_assignment_id' => $printer->id,
            'order_id' => 4,
            'order_number' => 'ORD-20261220-004',
            'idempotency_key' => 'prt-r091-c-reprint',
            'job_kind' => 'REPRINT',
        ]);
        $this->assertSame('REPRINT', $reprint['job']->job_kind);

        // Fixture D: Drawer kick guard
        $disabledPrinter = $this->service->upsertPrinter($businessId, $branchId, 'PRT-KITCHEN-80', [
            'label' => 'Kitchen Printer',
            'drawer_kick_enabled' => false,
        ])['printer'];

        try {
            $this->service->drawerKick($businessId, $branchId, [
                'printer_assignment_id' => $disabledPrinter->id,
                'reason_code' => 'NO_SALE',
            ]);
            $this->fail('Expected 422 DRAWER_KICK_DISABLED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        $kick = $this->service->drawerKick($businessId, $branchId, [
            'printer_assignment_id' => $printer->id,
            'reason_code' => 'CASH_SALE',
        ]);
        $this->assertSame('DISPATCHED_DEV', $kick['status']);

        // Fixture E: Stale fence & replay
        try {
            $this->service->upsertPrinter($businessId, $branchId, 'PRT-POS02-80', [
                'label' => 'Stale Update',
                'version' => 99,
            ]);
            $this->fail('Expected 409 PRINTER_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        $replay = $this->service->dispatchJob($businessId, $branchId, [
            'printer_assignment_id' => $printer->id,
            'idempotency_key' => 'prt-r091-a',
        ]);
        $this->assertTrue($replay['idempotent_replay']);
    }
}
