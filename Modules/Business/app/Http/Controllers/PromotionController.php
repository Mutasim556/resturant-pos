<?php

namespace Modules\Business\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantPromotion;
use Modules\Business\Models\RestaurantPromotionVersion;
use Modules\Business\Services\PromotionRuleValidator;

class PromotionController extends Controller
{
    public function __construct(
        private readonly PromotionRuleValidator $validator,
    ) {}

    public function index(): Response
    {
        $business = Business::query()->firstOrFail();

        $promotions = RestaurantPromotion::query()
            ->where('business_id', $business->id)
            ->with('versions')
            ->orderByDesc('id')
            ->get();

        $products = RestaurantProduct::query()
            ->where('business_id', $business->id)
            ->with(['category:id,name', 'variants:id,product_id,name,sku,price_pence'])
            ->orderBy('name')
            ->get()
            ->map(function (RestaurantProduct $p): array {
                $variants = $p->variants->map(fn ($v) => [
                    'id' => $v->id,
                    'name' => $v->name,
                    'sku' => $v->sku,
                    'price_pence' => $v->price_pence !== null ? (int) $v->price_pence : null,
                ])->values()->all();
                $prices = array_values(array_filter(array_column($variants, 'price_pence'), static fn ($v) => $v !== null));
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'category_id' => $p->category_id,
                    'category_name' => $p->category?->name ?? 'Uncategorised',
                    'base_price_pence' => count($variants) === 0 && $p->base_price_pence > 0 ? (int) $p->base_price_pence : null,
                    'variants' => $variants,
                    'variant_min_pence' => count($prices) > 0 ? min($prices) : null,
                    'variant_max_pence' => count($prices) > 0 ? max($prices) : null,
                ];
            })->values()->all();

        $categories = RestaurantCategory::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name'])
            ->get();

        $metrics = [
            'total_campaigns' => $promotions->whereNull('archived_at')->count(),
            'draft_campaigns' => $promotions->where('status', 'draft')->whereNull('archived_at')->count(),
            'structurally_validated' => $promotions->where('status', 'structurally_validated')->whereNull('archived_at')->count(),
            'validation_required' => $promotions->where('status', 'validation_required')->whereNull('archived_at')->count(),
            'archived_campaigns' => $promotions->whereNotNull('archived_at')->count(),
        ];

        return Inertia::render('Business::Pricing/Promotions', [
            'promotions' => $promotions,
            'products' => $products,
            'categories' => $categories,
            'branches' => $branches,
            'metrics' => $metrics,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:80'],
            'internal_name' => ['required', 'string', 'max:180'],
            'customer_title' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'promotion_type' => ['required', 'string', 'max:50'],
            'targets' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'rewards' => ['nullable', 'array'],
            'caps' => ['nullable', 'array'],
            'schedules' => ['nullable', 'array'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_stackable' => ['boolean'],
            'combination_policy' => ['nullable', 'string', 'in:NON_STACKABLE,STACKABLE,EXCLUSIVE'],
            'discount_basis' => ['nullable', 'string', 'in:ORIGINAL_ELIGIBLE,REMAINING_ELIGIBLE'],
            'compatible_promotion_ids' => ['nullable', 'array'],
            'compatible_group_keys' => ['nullable', 'array'],
            'stacking_group' => ['nullable', 'string', 'max:64'],
            'branch_scope' => ['nullable', 'array'],
            'channel_scope' => ['nullable', 'array'],
        ]);

        $business = Business::query()->firstOrFail();

        $validation = $this->validator->validateVersionPayload((string) $business->id, $validated);

        DB::transaction(function () use ($business, $validated, $validation, $request): void {
            $promo = RestaurantPromotion::query()->create([
                'promotion_uid' => (string) Str::ulid(),
                'business_id' => (string) $business->id,
                'code' => Str::upper(trim($validated['code'])),
                'internal_name' => $validated['internal_name'],
                'customer_title' => $validated['customer_title'] ?? null,
                'description' => $validated['description'] ?? null,
                'promotion_type' => $validated['promotion_type'],
                'status' => $validation['is_structurally_valid'] ? 'structurally_validated' : 'draft',
                'current_version_number' => 1,
                'created_by' => $request->user()?->id,
            ]);

            RestaurantPromotionVersion::query()->create([
                'version_uid' => (string) Str::ulid(),
                'promotion_id' => $promo->id,
                'business_id' => (string) $business->id,
                'version_number' => 1,
                'schema_version' => PromotionRuleValidator::SCHEMA_VERSION,
                'targets' => $validated['targets'] ?? [],
                'conditions' => $validated['conditions'] ?? [],
                'rewards' => $validated['rewards'] ?? [],
                'caps' => $validated['caps'] ?? [],
                'schedules' => $validated['schedules'] ?? [],
                'priority' => $validated['priority'] ?? 100,
                'is_stackable' => ($validated['combination_policy'] ?? 'NON_STACKABLE') === 'STACKABLE' || (bool) ($validated['is_stackable'] ?? false),
                'combination_policy' => $validated['combination_policy'] ?? (($validated['is_stackable'] ?? false) ? 'STACKABLE' : 'NON_STACKABLE'),
                'discount_basis' => $validated['discount_basis'] ?? 'REMAINING_ELIGIBLE',
                'compatible_promotion_ids' => $validated['compatible_promotion_ids'] ?? [],
                'compatible_group_keys' => $validated['compatible_group_keys'] ?? [],
                'stacking_group' => $validated['stacking_group'] ?? null,
                'branch_scope' => $validated['branch_scope'] ?? [],
                'channel_scope' => $validated['channel_scope'] ?? [],
                'validation_findings' => $validation['findings'],
                'is_structurally_valid' => $validation['is_structurally_valid'],
                'is_immutable' => false,
                'created_by' => $request->user()?->id,
            ]);
        });

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion draft saved and structurally validated.');
    }

    public function duplicate(Request $request, RestaurantPromotion $promotion): RedirectResponse
    {
        $latest = $promotion->versions()->first();
        $newCode = $promotion->code . '-COPY-' . strtoupper(Str::random(4));

        DB::transaction(function () use ($promotion, $latest, $newCode, $request): void {
            $copy = RestaurantPromotion::query()->create([
                'promotion_uid' => (string) Str::ulid(),
                'business_id' => $promotion->business_id,
                'code' => $newCode,
                'internal_name' => $promotion->internal_name . ' (Copy)',
                'customer_title' => $promotion->customer_title,
                'description' => $promotion->description,
                'promotion_type' => $promotion->promotion_type,
                'status' => 'draft',
                'current_version_number' => 1,
                'created_by' => $request->user()?->id,
            ]);

            if ($latest) {
                RestaurantPromotionVersion::query()->create([
                    'version_uid' => (string) Str::ulid(),
                    'promotion_id' => $copy->id,
                    'business_id' => $promotion->business_id,
                    'version_number' => 1,
                    'schema_version' => $latest->schema_version,
                    'targets' => $latest->targets,
                    'exclusions' => $latest->exclusions,
                    'conditions' => $latest->conditions,
                    'rewards' => $latest->rewards,
                    'caps' => $latest->caps,
                    'schedules' => $latest->schedules,
                    'limits' => $latest->limits,
                    'priority' => $latest->priority,
                    'is_stackable' => $latest->is_stackable,
                    'branch_scope' => $latest->branch_scope,
                    'channel_scope' => $latest->channel_scope,
                    'is_structurally_valid' => false,
                    'is_immutable' => false,
                    'created_by' => $request->user()?->id,
                ]);
            }
        });

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion duplicated as a new draft.');
    }

    public function archive(RestaurantPromotion $promotion): RedirectResponse
    {
        $promotion->update([
            'status' => 'archived',
            'archived_at' => now('UTC'),
        ]);

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion archived.');
    }

    public function restore(RestaurantPromotion $promotion): RedirectResponse
    {
        $promotion->update([
            'status' => 'draft',
            'archived_at' => null,
        ]);

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion restored as draft.');
    }

    public function publish(Request $request, RestaurantPromotion $promotion): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'Only authorised administrators can publish promotions.');
        }

        $latest = $promotion->versions()->firstOrFail();
        $this->validator->validateVersionPayload((string) $promotion->business_id, [
            'schema_version' => $latest->schema_version,
            'promotion_id' => $promotion->id,
            'targets' => $latest->targets ?? [],
            'conditions' => $latest->conditions ?? [],
            'rewards' => $latest->rewards ?? [],
            'caps' => $latest->caps ?? [],
            'priority' => $latest->priority,
            'combination_policy' => $latest->combination_policy ?? 'NON_STACKABLE',
            'discount_basis' => $latest->discount_basis ?? 'REMAINING_ELIGIBLE',
            'compatible_promotion_ids' => $latest->compatible_promotion_ids ?? [],
        ]);

        DB::transaction(function () use ($promotion, $latest): void {
            $latest->update(['is_immutable' => true, 'is_structurally_valid' => true]);
            $promotion->update([
                'status' => 'active',
                'published_version_number' => $latest->version_number,
            ]);
        });

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion published.');
    }

    public function pause(Request $request, RestaurantPromotion $promotion): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'Only authorised administrators can pause promotions.');
        }

        $promotion->update(['status' => 'paused']);

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion paused.');
    }

    public function resume(Request $request, RestaurantPromotion $promotion): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'Only authorised administrators can resume promotions.');
        }

        $promotion->update(['status' => 'active']);

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', 'Promotion resumed.');
    }

    public function createRevision(Request $request, RestaurantPromotion $promotion): RedirectResponse
    {
        $latest = $promotion->versions()->firstOrFail();
        $nextVersion = (int) $promotion->current_version_number + 1;

        DB::transaction(function () use ($promotion, $latest, $nextVersion, $request): void {
            RestaurantPromotionVersion::query()->create([
                'version_uid' => (string) Str::ulid(),
                'promotion_id' => $promotion->id,
                'business_id' => $promotion->business_id,
                'version_number' => $nextVersion,
                'schema_version' => $latest->schema_version,
                'targets' => $latest->targets ?? [],
                'exclusions' => $latest->exclusions ?? [],
                'conditions' => $latest->conditions ?? [],
                'rewards' => $latest->rewards ?? [],
                'caps' => $latest->caps ?? [],
                'schedules' => $latest->schedules ?? [],
                'limits' => $latest->limits ?? [],
                'priority' => $latest->priority,
                'is_stackable' => $latest->is_stackable,
                'combination_policy' => $latest->combination_policy ?? 'NON_STACKABLE',
                'discount_basis' => $latest->discount_basis ?? 'REMAINING_ELIGIBLE',
                'compatible_promotion_ids' => $latest->compatible_promotion_ids ?? [],
                'compatible_group_keys' => $latest->compatible_group_keys ?? [],
                'stacking_group' => $latest->stacking_group,
                'branch_scope' => $latest->branch_scope ?? [],
                'channel_scope' => $latest->channel_scope ?? [],
                'validation_findings' => [],
                'is_structurally_valid' => $latest->is_structurally_valid,
                'is_immutable' => false,
                'created_by' => $request->user()?->id,
            ]);

            $promotion->update(['current_version_number' => $nextVersion]);
        });

        return redirect()->route('restaurant.pricing.promotions.index')
            ->with('success', "Draft revision v{$nextVersion} created.");
    }
}
