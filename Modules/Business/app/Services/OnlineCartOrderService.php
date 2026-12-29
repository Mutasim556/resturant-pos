<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnlineCartOrderService
{
    public function getOrCreateCart(string $branchSlug, ?string $cartUlid = null): ?array
    {
        $catalog = app(StorefrontCatalogService::class);
        $branch = $catalog->resolveBranch($branchSlug);
        if (! $branch) {
            return null;
        }

        $branchId = (int) $branch['id'];
        $cart = $cartUlid
            ? DB::table('online_carts')->where('branch_id', $branchId)->where('cart_ulid', $cartUlid)->first()
            : null;

        if (! $cart) {
            $now = now();
            $newUlid = $cartUlid ?: ('crt_' . Str::ulid());
            $id = DB::table('online_carts')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => $branchId,
                'cart_ulid' => $newUlid,
                'fulfilment_mode' => 'PICKUP',
                'cart_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $cart = DB::table('online_carts')->where('id', $id)->first();
        }

        return $this->buildCartResponse($branch, $cart);
    }

    public function addItem(string $branchSlug, array $payload): array
    {
        $catalog = app(StorefrontCatalogService::class);
        $menu = $catalog->getBranchMenu($branchSlug);
        if (! $menu) {
            return ['status_code' => 404, 'error' => 'BRANCH_NOT_FOUND'];
        }

        $menuItemId = (int) ($payload['menu_item_id'] ?? 0);
        $authItem = collect($menu['items'])->firstWhere('id', $menuItemId);
        if (! $authItem) {
            return ['status_code' => 422, 'error' => 'ITEM_NOT_PUBLISHED'];
        }

        $cartState = $this->getOrCreateCart($branchSlug, $payload['cart_ulid'] ?? null);
        $cart = $cartState['cart'];
        $qty = max(1, (int) ($payload['quantity'] ?? 1));
        $now = now();

        // Always use authoritative server price_pence; ignore any client-sent unit_price_pence
        DB::table('online_cart_items')->insert([
            'ulid' => (string) Str::ulid(),
            'online_cart_id' => $cart->id,
            'menu_item_id' => $authItem['id'],
            'item_name' => $authItem['name'],
            'quantity' => $qty,
            'unit_price_pence' => (int) $authItem['price_pence'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'status_code' => 201,
            ...$this->getOrCreateCart($branchSlug, $cart->cart_ulid),
        ];
    }

    public function updateItem(string $branchSlug, int $itemId, int $quantity, ?string $cartUlid = null): array
    {
        $cartState = $this->getOrCreateCart($branchSlug, $cartUlid);
        if (! $cartState) {
            return ['status_code' => 404, 'error' => 'BRANCH_NOT_FOUND'];
        }

        if ($quantity <= 0) {
            DB::table('online_cart_items')->where('id', $itemId)->where('online_cart_id', $cartState['cart']->id)->delete();
        } else {
            DB::table('online_cart_items')
                ->where('id', $itemId)
                ->where('online_cart_id', $cartState['cart']->id)
                ->update(['quantity' => $quantity, 'updated_at' => now()]);
        }

        return ['status_code' => 200, ...$this->getOrCreateCart($branchSlug, $cartState['cart']->cart_ulid)];
    }

    public function removeItem(string $branchSlug, int $itemId, ?string $cartUlid = null): array
    {
        return $this->updateItem($branchSlug, $itemId, 0, $cartUlid);
    }

    public function setFulfilment(string $branchSlug, array $payload): array
    {
        $cartState = $this->getOrCreateCart($branchSlug, $payload['cart_ulid'] ?? null);
        if (! $cartState) {
            return ['status_code' => 404, 'error' => 'BRANCH_NOT_FOUND'];
        }

        $branchId = (int) $cartState['branch']['id'];
        $mode = strtoupper(trim((string) ($payload['fulfilment_mode'] ?? 'PICKUP')));
        $slotId = isset($payload['pickup_slot_id']) && $payload['pickup_slot_id'] !== '' ? (int) $payload['pickup_slot_id'] : null;
        $postcode = isset($payload['delivery_postcode']) ? strtoupper(trim((string) $payload['delivery_postcode'])) : null;

        if ($mode === 'PICKUP' && $slotId !== null) {
            $slot = DB::table('pickup_slots')->where('branch_id', $branchId)->where('id', $slotId)->first();
            if (! $slot) {
                return ['status_code' => 404, 'error' => 'SLOT_NOT_FOUND'];
            }
            if ((int) $slot->booked_orders >= (int) $slot->max_orders) {
                return ['status_code' => 422, 'error' => 'SLOT_CAPACITY_FULL', 'message' => 'Selected pickup slot is full.'];
            }
        }

        if ($mode === 'DELIVERY') {
            $elig = app(DeliveryZoneService::class)->evaluateEligibility(1, $branchId, [
                'postcode' => $postcode ?? '',
                'cart_total_pence' => $cartState['subtotal_pence'],
            ]);
            if (! ($elig['eligible'] ?? false)) {
                return $elig;
            }
        }

        DB::table('online_carts')->where('id', $cartState['cart']->id)->update([
            'fulfilment_mode' => $mode,
            'pickup_slot_id' => $slotId,
            'delivery_postcode' => $postcode,
            'cart_version' => ((int) $cartState['cart']->cart_version) + 1,
            'updated_at' => now(),
        ]);

        return ['status_code' => 200, ...$this->getOrCreateCart($branchSlug, $cartState['cart']->cart_ulid)];
    }

    public function submitOrder(string $branchSlug, array $payload): array
    {
        $cartState = $this->getOrCreateCart($branchSlug, $payload['cart_ulid'] ?? null);
        if (! $cartState) {
            return ['status_code' => 404, 'error' => 'BRANCH_NOT_FOUND'];
        }

        $branchId = (int) $cartState['branch']['id'];
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());

        $existing = DB::table('online_order_submissions')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'order' => json_decode($existing->response_json, true),
            ];
        }

        if (count($cartState['items']) === 0) {
            return ['status_code' => 422, 'error' => 'EMPTY_CART'];
        }

        $cart = $cartState['cart'];

        return DB::transaction(function () use ($branchId, $cart, $cartState, $operationUlid) {
            if ($cart->fulfilment_mode === 'PICKUP' && $cart->pickup_slot_id !== null) {
                $slot = DB::table('pickup_slots')
                    ->where('id', $cart->pickup_slot_id)
                    ->lockForUpdate()
                    ->first();

                if ($slot && (int) $slot->booked_orders >= (int) $slot->max_orders) {
                    return ['status_code' => 422, 'error' => 'SLOT_CAPACITY_FULL'];
                }

                if ($slot) {
                    DB::table('pickup_slots')->where('id', $slot->id)->update([
                        'booked_orders' => ((int) $slot->booked_orders) + 1,
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($cart->fulfilment_mode === 'DELIVERY') {
                $elig = app(DeliveryZoneService::class)->evaluateEligibility(1, $branchId, [
                    'postcode' => $cart->delivery_postcode ?? '',
                    'cart_total_pence' => $cartState['subtotal_pence'],
                ]);
                if (! ($elig['eligible'] ?? false)) {
                    return $elig;
                }
            }

            $orderUlid = 'ord_' . Str::ulid();
            $orderNumber = 'WEB-' . now('Europe/London')->format('Ymd') . '-' . rand(100, 999);
            $orderData = [
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'status' => 'DEV_PENDING_PAYMENT',
                'fulfilment_mode' => $cart->fulfilment_mode,
                'subtotal_pence' => $cartState['subtotal_pence'],
                'delivery_fee_pence' => $cartState['delivery_fee_pence'],
                'total_payable_pence' => $cartState['total_payable_pence'],
                'dev_sandbox' => true,
            ];

            DB::table('online_order_submissions')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => $branchId,
                'online_cart_id' => $cart->id,
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'status' => 'DEV_PENDING_PAYMENT',
                'total_payable_pence' => $cartState['total_payable_pence'],
                'operation_ulid' => $operationUlid,
                'response_json' => json_encode($orderData),
                'created_at' => now(),
            ]);

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'order' => $orderData,
            ];
        });
    }

    protected function buildCartResponse(array $branch, object $cart): array
    {
        $items = DB::table('online_cart_items')
            ->where('online_cart_id', $cart->id)
            ->orderBy('id')
            ->get()
            ->all();

        $subtotalPence = 0;
        foreach ($items as $item) {
            $subtotalPence += ((int) $item->unit_price_pence) * ((int) $item->quantity);
        }

        $deliveryFeePence = 0;
        if ($cart->fulfilment_mode === 'DELIVERY' && $cart->delivery_postcode) {
            $elig = app(DeliveryZoneService::class)->evaluateEligibility(1, (int) $branch['id'], [
                'postcode' => $cart->delivery_postcode,
                'cart_total_pence' => $subtotalPence,
            ]);
            if ($elig['eligible'] ?? false) {
                $deliveryFeePence = (int) $elig['delivery_fee_pence'];
            }
        }

        return [
            'branch' => $branch,
            'cart' => $cart,
            'items' => $items,
            'subtotal_pence' => $subtotalPence,
            'delivery_fee_pence' => $deliveryFeePence,
            'total_payable_pence' => $subtotalPence + $deliveryFeePence,
            'vat_status' => 'CONFIGURABLE_DEV_OFF',
            'dev_order_sandbox' => true,
        ];
    }
}
