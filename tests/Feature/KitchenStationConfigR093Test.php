<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenStationConfigService;
use Tests\TestCase;

class KitchenStationConfigR093Test extends TestCase
{
    private KitchenStationConfigService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_stations')) {
            $this->artisan('migrate');
        }
        $this->service = app(KitchenStationConfigService::class);
    }

    public function test_r093_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_stations'));
        $this->assertTrue(Schema::hasTable('kitchen_station_routes'));
        $this->assertTrue(Schema::hasTable('kitchen_station_audits'));

        $businessId = 9093;
        $branchId = 90931;
        $otherBranchId = 90932;

        // Fixture A: Create & route
        $created = $this->service->createStation($businessId, $branchId, [
            'operation_ulid' => 'op-r093-create',
            'station_code' => 'STN-FRYER',
            'name' => 'Main Fryer',
            'role' => 'PREP',
            'batch_size' => 6,
            'parallel_slots' => 2,
            'routes' => [
                ['target_type' => 'PRODUCT', 'target_ref' => '101', 'priority' => 1],
                ['target_type' => 'PRODUCT', 'target_ref' => '102', 'priority' => 2],
            ],
        ]);
        $station = $created['station'];
        $this->assertSame('STN-FRYER', $station->station_code);
        $this->assertSame('ILLUSTRATIVE_UNVERIFIED', $station->calibration_status);
        $this->assertSame(1, (int) $station->station_version);

        // Fixture B: Dry-run resolution
        $dry = $this->service->dryRunRoute($businessId, $branchId, [
            ['product_id' => '101'],
            ['product_id' => '102'],
            ['product_id' => '999'],
        ]);
        $this->assertSame(0, $dry['kds_tasks_created']);
        $this->assertCount(2, $dry['matched']);
        $this->assertCount(1, $dry['unrouted_warnings']);

        // Fixture C: Stale fence
        try {
            $this->service->updateStation($businessId, $branchId, $station->ulid, [
                'name' => 'Stale Update',
                'expected_version' => 99,
            ]);
            $this->fail('Expected 409 STATION_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture D: Archive safeguard
        $archived = $this->service->archiveStation($businessId, $branchId, $station->ulid);
        $this->assertFalse((bool) $archived['station']->active);
        $this->assertDatabaseHas('kitchen_station_audits', [
            'kitchen_station_id' => $station->id,
            'event_type' => 'STATION_ARCHIVED',
        ]);

        // Fixture E: Cross-branch isolation
        try {
            $this->service->updateStation($businessId, $otherBranchId, $station->ulid, [
                'name' => 'Cross Branch',
            ]);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
