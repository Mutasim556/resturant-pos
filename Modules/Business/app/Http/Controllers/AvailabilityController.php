<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAvailabilityRule;
use Modules\Business\Models\RestaurantCombo;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Services\AvailabilityService;

class AvailabilityController extends Controller
{
    public function index(Request $request, AvailabilityService $service): Response
    {
        $business = Business::query()->first();
        $branchId = $request->query('branch_id') ?: null;

        $branches = $business
            ? Branch::query()->where('business_id', $business->id)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        $products = $business
            ? RestaurantProduct::query()
                ->with(['variants:id,product_id,name,sku'])
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'sku'])
            : collect();

        $combos = $business
            ? RestaurantCombo::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantCombo::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();

        $options = $business
            ? RestaurantModifierOption::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantModifierOption::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();

        $targets = collect();
        if ($business) {
            foreach ($products as $p) {
                $res = $service->resolveAvailability($business, 'product', $p->id, $branchId);
                $targets->push([
                    'target_type' => 'product',
                    'target_id' => $p->id,
                    'name' => $p->name,
                    'code' => $p->sku,
                    'available' => $res['available'],
                    'reason_code' => $res['reason_code'],
                    'reason_label' => $res['reason_label'],
                ]);
                foreach ($p->variants as $v) {
                    $vRes = $service->resolveAvailability($business, 'variant', $v->id, $branchId);
                    $targets->push([
                        'target_type' => 'variant',
                        'target_id' => $v->id,
                        'name' => "{$p->name} — {$v->name}",
                        'code' => $v->sku,
                        'available' => $vRes['available'],
                        'reason_code' => $vRes['reason_code'],
                        'reason_label' => $vRes['reason_label'],
                    ]);
                }
            }
            foreach ($combos as $c) {
                $cRes = $service->resolveAvailability($business, 'combo', $c->id, $branchId);
                $targets->push([
                    'target_type' => 'combo',
                    'target_id' => $c->id,
                    'name' => $c->name,
                    'code' => $c->code,
                    'available' => $cRes['available'],
                    'reason_code' => $cRes['reason_code'],
                    'reason_label' => $cRes['reason_label'],
                ]);
            }
            foreach ($options as $o) {
                $oRes = $service->resolveAvailability($business, 'modifier_option', $o->id, $branchId);
                $targets->push([
                    'target_type' => 'modifier_option',
                    'target_id' => $o->id,
                    'name' => $o->name,
                    'code' => $o->code,
                    'available' => $oRes['available'],
                    'reason_code' => $oRes['reason_code'],
                    'reason_label' => $oRes['reason_label'],
                ]);
            }
        }

        $rulesCount = $business
            ? RestaurantAvailabilityRule::query()
                ->where('business_id', $business->id)
                ->where('status', RestaurantAvailabilityRule::STATUS_PUBLISHED)
                ->count()
            : 0;

        return Inertia::render('Business::Availability/Index', [
            'targets' => $targets->values(),
            'branches' => $branches,
            'selectedBranchId' => $branchId,
            'metrics' => [
                'total_targets' => $targets->count(),
                'available_count' => $targets->where('available', true)->count(),
                'sold_out_count' => $targets->where('reason_code', 'temporarily_sold_out')->count(),
                'scheduled_rules' => $rulesCount,
            ],
        ]);
    }

    public function markSoldOut(Request $request, AvailabilityService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'target_type' => ['required', 'in:product,variant,modifier_option,combo,serving_size'],
            'target_id' => ['required', 'string'],
            'branch_id' => ['nullable', 'string'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $service->markSoldOut(
            $business,
            $request->user(),
            $data['target_type'],
            $data['target_id'],
            $data['branch_id'] ?? null,
            $data['reason'] ?? null
        );

        return back()->with('success', 'Item marked as sold out.');
    }

    public function restoreAvailability(Request $request, AvailabilityService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'target_type' => ['required', 'in:product,variant,modifier_option,combo,serving_size'],
            'target_id' => ['required', 'string'],
            'branch_id' => ['nullable', 'string'],
        ]);

        $service->restoreAvailability(
            $business,
            $data['target_type'],
            $data['target_id'],
            $data['branch_id'] ?? null
        );

        return back()->with('success', 'Item availability restored.');
    }

    public function storeRule(Request $request, AvailabilityService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'target_type' => ['required', 'in:product,variant,modifier_option,combo,serving_size'],
            'target_id' => ['required', 'string'],
            'branch_id' => ['nullable', 'string'],
            'order_origin' => ['nullable', 'in:pos,website,third_party'],
            'fulfilment_method' => ['nullable', 'in:dine_in,takeaway,collection,delivery'],
            'is_available' => ['nullable', 'boolean'],
            'weekdays' => ['nullable', 'array'],
            'start_time' => ['nullable', 'string', 'max:5'],
            'end_time' => ['nullable', 'string', 'max:5'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $service->createRule($business, $request->user(), $data);

        return back()->with('success', 'Availability schedule saved.');
    }
}
