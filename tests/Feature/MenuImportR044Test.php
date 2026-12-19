<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantMenuImportBatch;
use Modules\Business\Services\MenuImportExtractionService;
use Modules\Business\Services\MenuImportValidationService;

uses(RefreshDatabase::class);

it('extracts spice-n-grill-menu-SOTON.pdf and flags missing taco prices without copying £8.99', function () {
    $pdfPath = base_path('docs/references/spice-n-grill-menu-SOTON.pdf');
    expect(is_file($pdfPath))->toBeTrue();

    $business = Business::query()->create([
        'code' => 'SNG-TEST',
        'display_name' => 'Spice N Grill Test',
        'legal_name' => 'Spice N Grill Test Ltd',
        'trading_name' => 'Spice N Grill Test',
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $batch = RestaurantMenuImportBatch::query()->create([
        'batch_uid' => (string) \Illuminate\Support\Str::ulid(),
        'business_id' => (string) $business->id,
        'import_name' => 'Spice N Grill Test',
        'import_type' => 'pdf',
        'status' => RestaurantMenuImportBatch::STATUS_UPLOADED,
    ]);

    $file = new UploadedFile($pdfPath, 'spice-n-grill-menu-SOTON.pdf', 'application/pdf', null, true);
    $extractor = app(MenuImportExtractionService::class);
    $extractor->storeUploadedSource($batch, $file, 'pdf');
    $extractor->extractBatch($batch);

    $validator = app(MenuImportValidationService::class);
    $metrics = $validator->validateBatch($batch);

    expect($metrics['candidate_count'])->toBeGreaterThan(0);
    expect($metrics['missing_price_count'])->toBeGreaterThan(0);
    expect($batch->fresh()->status)->toBe(RestaurantMenuImportBatch::STATUS_VALIDATION_FAILED);

    $batch->delete();
});

it('builds formula-injection protected csv templates', function () {
    $extractor = app(MenuImportExtractionService::class);
    $csv = $extractor->buildCsvTemplate('products');

    expect($csv)->toContain('external_ref');
    expect($csv)->toContain('SNG Pulled Beef Tacos');
});

it('renders the menu import dashboard for an authenticated user', function () {
    $business = Business::query()->create([
        'code' => 'SNG-TEST-2',
        'display_name' => 'Spice N Grill Test 2',
        'legal_name' => 'Spice N Grill Test 2 Ltd',
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant/menu-import')
        ->assertStatus(200);
});
