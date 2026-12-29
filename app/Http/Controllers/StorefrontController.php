<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Services\CustomerPrivacyService;
use Modules\Business\Services\OnlineCartOrderService;
use Modules\Business\Services\OnlineSandboxPaymentService;
use Modules\Business\Services\StorefrontCatalogService;

class StorefrontController extends Controller
{
    public function menu(StorefrontCatalogService $service, string $branchSlug = 'southampton'): Response
    {
        $data = $service->getBranchMenu($branchSlug);
        if (! $data) {
            abort(404);
        }

        return Inertia::render('Storefront/Menu', [
            'storefront' => $data,
        ]);
    }

    public function branches(StorefrontCatalogService $service): JsonResponse
    {
        return response()->json([
            'branches' => $service->getPublicBranches(),
            'dev_preview' => true,
        ]);
    }

    public function branchMenu(StorefrontCatalogService $service, string $branchSlug): JsonResponse
    {
        $data = $service->getBranchMenu($branchSlug);
        if (! $data) {
            return response()->json(['message' => 'Branch not found.'], 404);
        }

        return response()->json($data);
    }

    public function cartPage(Request $request, StorefrontCatalogService $catalog, OnlineCartOrderService $cartService, string $branchSlug = 'southampton'): Response
    {
        $menu = $catalog->getBranchMenu($branchSlug);
        if (! $menu) {
            abort(404);
        }

        $cartState = $cartService->getOrCreateCart($branchSlug, $request->query('cart_ulid'));

        return Inertia::render('Storefront/Cart', [
            'menu' => $menu,
            'initialCart' => $cartState,
        ]);
    }

    public function getCart(Request $request, OnlineCartOrderService $service, string $branchSlug): JsonResponse
    {
        $res = $service->getOrCreateCart($branchSlug, $request->query('cart_ulid'));
        if (! $res) {
            return response()->json(['message' => 'Branch not found.'], 404);
        }

        return response()->json($res);
    }

    public function addCartItem(Request $request, OnlineCartOrderService $service, string $branchSlug): JsonResponse
    {
        $res = $service->addItem($branchSlug, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function updateCartItem(Request $request, OnlineCartOrderService $service, string $branchSlug, int $item): JsonResponse
    {
        $res = $service->updateItem($branchSlug, $item, (int) $request->input('quantity', 1), $request->input('cart_ulid'));

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function removeCartItem(Request $request, OnlineCartOrderService $service, string $branchSlug, int $item): JsonResponse
    {
        $res = $service->removeItem($branchSlug, $item, $request->input('cart_ulid'));

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function setFulfilment(Request $request, OnlineCartOrderService $service, string $branchSlug): JsonResponse
    {
        $res = $service->setFulfilment($branchSlug, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function submitCart(Request $request, OnlineCartOrderService $service, string $branchSlug): JsonResponse
    {
        $res = $service->submitOrder($branchSlug, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function initiatePaymentIntent(Request $request, OnlineSandboxPaymentService $service, string $branchSlug, string $orderUlid): JsonResponse
    {
        $res = $service->initiateIntent($branchSlug, $orderUlid, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function sandboxWebhook(Request $request, OnlineSandboxPaymentService $service): JsonResponse
    {
        $sig = $request->header('X-Sandbox-Signature');
        $res = $service->handleWebhook($request->all(), $sig);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function orderConfirmationJson(OnlineSandboxPaymentService $service, string $branchSlug, string $orderUlid): JsonResponse
    {
        $data = $service->getConfirmation($branchSlug, $orderUlid);
        if (! $data) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        return response()->json($data);
    }

    public function orderConfirmationPage(OnlineSandboxPaymentService $service, string $branchSlug, string $orderUlid): Response
    {
        $data = $service->getConfirmation($branchSlug, $orderUlid);
        if (! $data) {
            abort(404);
        }

        return Inertia::render('Storefront/OrderConfirmation', [
            'confirmation' => $data,
        ]);
    }

    public function accountPage(CustomerPrivacyService $service, string $branchSlug = 'southampton'): Response
    {
        $accountId = $service->ensureDemoAccount();

        return Inertia::render('Storefront/Account', [
            'branchSlug' => $branchSlug,
            'initialAccount' => $service->getProfileState($accountId),
        ]);
    }

    public function accountProfile(Request $request, CustomerPrivacyService $service): JsonResponse
    {
        $accountId = (int) ($request->query('account_id') ?: $service->ensureDemoAccount());
        $actingId = $request->query('acting_account_id') ? (int) $request->query('acting_account_id') : null;
        $res = $service->getProfileState($accountId, $actingId);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function updateAccountProfile(Request $request, CustomerPrivacyService $service): JsonResponse
    {
        $accountId = (int) ($request->input('account_id') ?: $service->ensureDemoAccount());
        $res = $service->updateProfile($accountId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function saveAccountAddress(Request $request, CustomerPrivacyService $service): JsonResponse
    {
        $accountId = (int) ($request->input('account_id') ?: $service->ensureDemoAccount());
        $res = $service->saveAddress($accountId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function recordAccountConsent(Request $request, CustomerPrivacyService $service): JsonResponse
    {
        $accountId = (int) ($request->input('account_id') ?: $service->ensureDemoAccount());
        $res = $service->recordConsent($accountId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function submitPrivacyRequest(Request $request, CustomerPrivacyService $service): JsonResponse
    {
        $accountId = (int) ($request->input('account_id') ?: $service->ensureDemoAccount());
        $res = $service->submitPrivacyRequest($accountId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }
}
