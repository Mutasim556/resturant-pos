<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantMenuImportBatch;
use Modules\Business\Models\RestaurantMenuImportCandidate;
use Modules\Business\Models\RestaurantMenuImportIssue;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class SpiceNGrillImportService
{
    public function importFromPackage(Business $business, ?string $jsonPath = null): array
    {
        $path = $jsonPath ?? base_path('imports/spice-n-grill/SPICE_N_GRILL_MENU_CANDIDATES.json');
        $data = json_decode((string) file_get_contents($path), true);

        return DB::transaction(function () use ($business, $data): array {
            $batch = RestaurantMenuImportBatch::query()->firstOrCreate(
                [
                    'business_id' => (string) $business->id,
                    'import_name' => 'Spice N Grill Southampton Menu (R044.1)',
                ],
                [
                    'batch_uid' => (string) Str::ulid(),
                    'import_type' => 'pdf',
                    'status' => RestaurantMenuImportBatch::STATUS_VALIDATION_FAILED,
                ]
            );

            $stats = [
                'batch_uid' => $batch->batch_uid,
                'categories_created' => 0,
                'categories_matched' => 0,
                'products_created' => 0,
                'products_matched' => 0,
                'variants_created' => 0,
                'modifier_groups_created' => 0,
                'modifier_options_created' => 0,
                'missing_prices' => 0,
            ];

            $categoryMap = [];
            foreach ($data['categories'] ?? [] as $idx => $cat) {
                $existing = RestaurantCategory::query()
                    ->where('business_id', $business->id)
                    ->where('name', $cat['name'])
                    ->first();

                if ($existing) {
                    $stats['categories_matched']++;
                    $categoryMap[$cat['key']] = $existing->id;
                } else {
                    $created = RestaurantCategory::query()->create([
                        'business_id' => (string) $business->id,
                        'name' => $cat['name'],
                        'slug' => Str::slug($cat['name']),
                        'code' => Str::upper(Str::slug($cat['key'], '_')),
                        'is_visible' => false,
                    ]);
                    $stats['categories_created']++;
                    $categoryMap[$cat['key']] = $created->id;
                }
            }

            $batch->issues()->delete();
            $batch->candidates()->delete();
            $order = 1;

            foreach ($data['products'] ?? [] as $prod) {
                $catId = $categoryMap[$prod['category_key'] ?? ''] ?? null;
                $variants = $prod['variants'] ?? [];
                $isVariable = count($variants) > 0;
                $basePricePence = $prod['price_pence'] ?? null;

                $existingProd = RestaurantProduct::query()
                    ->where('business_id', $business->id)
                    ->where('name', $prod['name'])
                    ->first();

                if ($existingProd) {
                    $stats['products_matched']++;
                    $productModel = $existingProd;
                } else {
                    $sku = 'SNG-' . Str::upper(Str::substr(Str::slug($prod['name'], '-'), 0, 32)) . '-' . ($order);
                    $productModel = RestaurantProduct::query()->create([
                        'business_id' => (string) $business->id,
                        'category_id' => $catId,
                        'name' => $prod['name'],
                        'slug' => Str::slug($prod['name']),
                        'sku' => $sku,
                        'short_description' => $prod['description'] ?? null,
                        'product_type' => $isVariable ? 'variable' : 'simple',
                        'base_price_pence' => $basePricePence ?? 0,
                        'status' => 'draft',
                    ]);
                    $stats['products_created']++;
                }

                foreach ($variants as $v) {
                    $vSku = $productModel->sku . '-' . Str::upper(Str::slug($v['name'], '-'));
                    $existsVar = RestaurantProductVariant::query()
                        ->where('product_id', $productModel->id)
                        ->where('name', $v['name'])
                        ->exists();
                    if (! $existsVar) {
                        RestaurantProductVariant::query()->create([
                            'business_id' => (string) $business->id,
                            'product_id' => $productModel->id,
                            'name' => $v['name'],
                            'sku' => Str::substr($vSku, 0, 60),
                            'price_pence' => (int) ($v['price_pence'] ?? 0),
                            'is_default' => false,
                            'is_available' => false,
                        ]);
                        $stats['variants_created']++;
                    }
                }

                $candidate = RestaurantMenuImportCandidate::query()->create([
                    'batch_id' => $batch->id,
                    'business_id' => (string) $business->id,
                    'candidate_uid' => (string) Str::ulid(),
                    'entity_type' => 'product',
                    'external_ref' => $prod['key'] ?? null,
                    'source_page' => $prod['source_page'] ?? 1,
                    'extracted_data' => $prod,
                    'effective_data' => [
                        'name' => $prod['name'],
                        'price_pence' => $basePricePence,
                    ],
                    'mapped_entity_id' => (string) $productModel->id,
                    'mapped_entity_type' => RestaurantProduct::class,
                    'applied_entity_id' => (string) $productModel->id,
                    'validation_status' => (! $isVariable && $basePricePence === null) ? 'error' : 'valid',
                    'display_order' => $order++,
                ]);

                if (! $isVariable && $basePricePence === null) {
                    $stats['missing_prices']++;
                    RestaurantMenuImportIssue::query()->create([
                        'batch_id' => $batch->id,
                        'candidate_id' => $candidate->id,
                        'business_id' => (string) $business->id,
                        'severity' => 'error',
                        'issue_code' => 'MISSING_PRICE',
                        'field_name' => 'price_pence',
                        'message' => "Missing price for '{$prod['name']}'. Do not assume £0.00 or copy £8.99.",
                        'corrective_action' => 'Obtain verified price from restaurant before publication.',
                        'source_reference' => 'Page ' . ($prod['source_page'] ?? 1),
                    ]);
                }
            }

            foreach ($data['modifier_groups'] ?? [] as $mg) {
                $group = RestaurantModifierGroup::query()->firstOrCreate(
                    [
                        'business_id' => (string) $business->id,
                        'name' => $mg['name'],
                    ],
                    [
                        'code' => Str::upper(Str::slug($mg['key'] ?? $mg['name'], '_')),
                        'selection_type' => $mg['selection_type'] ?? 'single',
                    ]
                );
                if ($group->wasRecentlyCreated) {
                    $stats['modifier_groups_created']++;
                }

                foreach ($mg['options'] ?? [] as $opt) {
                    $optName = is_array($opt) ? ($opt['name'] ?? 'Option') : (string) $opt;
                    $optPrice = is_array($opt) ? (int) ($opt['price_pence'] ?? 0) : 0;
                    $option = RestaurantModifierOption::query()->firstOrCreate(
                        [
                            'business_id' => (string) $business->id,
                            'modifier_group_id' => $group->id,
                            'name' => $optName,
                        ],
                        [
                            'code' => Str::substr($group->code, 0, 12) . '_' . Str::upper(Str::slug($optName, '_')),
                            'price_pence' => $optPrice,
                            'is_default' => false,
                        ]
                    );
                    if ($option->wasRecentlyCreated) {
                        $stats['modifier_options_created']++;
                    }
                }
            }

            $batch->update([
                'status' => $stats['missing_prices'] > 0
                    ? RestaurantMenuImportBatch::STATUS_VALIDATION_FAILED
                    : RestaurantMenuImportBatch::STATUS_APPLIED_TO_DRAFT_CATALOGUE,
                'summary_metrics' => [
                    'candidate_count' => count($data['products'] ?? []),
                    'error_count' => $stats['missing_prices'],
                    'warning_count' => 0,
                    'missing_price_count' => $stats['missing_prices'],
                ],
            ]);

            return $stats;
        });
    }

    public function activateEligibleDrafts(Business $business): array
    {
        $activated = 0;
        $keptDraft = 0;

        $products = RestaurantProduct::query()
            ->where('business_id', $business->id)
            ->where('sku', 'like', 'SNG-%')
            ->with('variants')
            ->get();

        foreach ($products as $p) {
            $hasPrice = ($p->base_price_pence > 0) || $p->variants->where('price_pence', '>', 0)->count() > 0;
            if ($hasPrice) {
                $p->update(['status' => 'active']);
                $activated++;
            } else {
                $p->update(['status' => 'draft']);
                $keptDraft++;
            }
        }

        return [
            'activated' => $activated,
            'kept_draft' => $keptDraft,
            'total_active' => RestaurantProduct::query()->where('business_id', $business->id)->where('status', 'active')->count(),
            'total_draft' => RestaurantProduct::query()->where('business_id', $business->id)->where('status', 'draft')->count(),
        ];
    }
}
