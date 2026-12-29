<?php

use Illuminate\Support\Facades\Route;
use Modules\Business\Http\Controllers\AuditController;
use Modules\Business\Http\Controllers\BillingCounterController;
use Modules\Business\Http\Controllers\BranchAssignmentController;
use Modules\Business\Http\Controllers\BranchController;
use Modules\Business\Http\Controllers\BusinessProfileController;
use Modules\Business\Http\Controllers\DeviceController;
use Modules\Business\Http\Controllers\DevicePairingController;
use Modules\Business\Http\Controllers\RestaurantSettingsController;
use Modules\Business\Http\Controllers\EmployeeController;
use Modules\Business\Http\Controllers\InfrastructureController;
use Modules\Business\Http\Controllers\RoleController;

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/settings/business')
    ->name('restaurant.settings.business.')
    ->group(function (): void {
        Route::get('/', [BusinessProfileController::class, 'show'])->name('show');
        Route::patch('/', [BusinessProfileController::class, 'update'])->name('update');
        Route::post('/logo', [BusinessProfileController::class, 'storeLogo'])->name('logo.store');
        Route::delete('/logo', [BusinessProfileController::class, 'destroyLogo'])->name('logo.destroy');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/branches')
    ->name('restaurant.branches.')
    ->group(function (): void {
        Route::get('/', [BranchController::class, 'index'])->name('index');
        Route::post('/', [BranchController::class, 'store'])->name('store');
        Route::get('/{branch}', [BranchController::class, 'show'])->name('show');
        Route::patch('/{branch}', [BranchController::class, 'update'])->name('update');
        Route::patch('/{branch}/status', [BranchController::class, 'updateStatus'])->name('status.update');
        Route::patch('/{branch}/opening-hours', [BranchController::class, 'updateHours'])->name('hours.update');
        Route::patch('/{branch}/settings', [BranchController::class, 'updateSettings'])->name('settings.update');
        Route::post('/{branch}/set-main', [BranchController::class, 'setMain'])->name('set-main');
        Route::post('/{branch}/archive', [BranchController::class, 'archive'])->name('archive');
        Route::post('/{branch}/restore', [BranchController::class, 'restore'])->name('restore');
    });

Route::middleware(['web', 'auth'])
    ->post('/restaurant/context/branch', [BranchController::class, 'switchContext'])
    ->name('restaurant.context.branch.update');

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/employees')
    ->name('restaurant.employees.')
    ->group(function (): void {
        Route::get('/', [EmployeeController::class, 'index'])->name('index');
        Route::post('/', [EmployeeController::class, 'store'])->name('store');
        Route::get('/{employee}', [EmployeeController::class, 'show'])->name('show');
        Route::patch('/{employee}', [EmployeeController::class, 'update'])->name('update');
        Route::patch('/{employee}/status', [EmployeeController::class, 'updateStatus'])->name('status.update');
        Route::patch('/{employee}/account/status', [EmployeeController::class, 'toggleAccountStatus'])->name('account.status.update');
        Route::get('/{employee}/photo', [EmployeeController::class, 'showPhoto'])->name('photo.show');
        Route::post('/{employee}/photo', [EmployeeController::class, 'storePhoto'])->name('photo.store');
        Route::delete('/{employee}/photo', [EmployeeController::class, 'destroyPhoto'])->name('photo.destroy');
        Route::post('/{employee}/archive', [EmployeeController::class, 'archive'])->name('archive');
        Route::post('/{employee}/restore', [EmployeeController::class, 'restore'])->name('restore');
        Route::patch('/{employee}/roles', [RoleController::class, 'assignEmployeeRoles'])->name('roles.assign');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/roles')
    ->name('restaurant.roles.')
    ->group(function (): void {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}', [RoleController::class, 'show'])->name('show');
        Route::patch('/{role}', [RoleController::class, 'update'])->name('update');
        Route::post('/{role}/clone', [RoleController::class, 'clone'])->name('clone');
        Route::patch('/{role}/status', [RoleController::class, 'updateStatus'])->name('status.update');
        Route::post('/{role}/archive', [RoleController::class, 'archive'])->name('archive');
        Route::post('/{role}/restore', [RoleController::class, 'restore'])->name('restore');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/branch-assignments')
    ->name('restaurant.branch-assignments.')
    ->group(function (): void {
        Route::get('/', [BranchAssignmentController::class, 'index'])->name('index');
        Route::post('/', [BranchAssignmentController::class, 'store'])->name('store');
        Route::post('/employees/{employee}/transfer', [BranchAssignmentController::class, 'transfer'])->name('transfer');
        Route::post('/{assignment}/revoke', [BranchAssignmentController::class, 'revoke'])->name('revoke');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/counters')
    ->name('restaurant.counters.')
    ->group(function (): void {
        Route::get('/', [BillingCounterController::class, 'index'])->name('index');
        Route::post('/', [BillingCounterController::class, 'store'])->name('store');
        Route::get('/{counter}', [BillingCounterController::class, 'show'])->name('show');
        Route::patch('/{counter}', [BillingCounterController::class, 'update'])->name('update');
        Route::patch('/{counter}/status', [BillingCounterController::class, 'updateStatus'])->name('status.update');
        Route::post('/{counter}/set-default', [BillingCounterController::class, 'setDefault'])->name('set-default');
        Route::post('/{counter}/archive', [BillingCounterController::class, 'archive'])->name('archive');
        Route::post('/{counter}/restore', [BillingCounterController::class, 'restore'])->name('restore');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/devices')
    ->name('restaurant.devices.')
    ->group(function (): void {
        Route::get('/', [DeviceController::class, 'index'])->name('index');
        Route::post('/', [DeviceController::class, 'store'])->name('store');
        Route::get('/{device}', [DeviceController::class, 'show'])->name('show');
        Route::post('/{device}/approve', [DeviceController::class, 'approve'])->name('approve');
        Route::post('/{device}/reject', [DeviceController::class, 'reject'])->name('reject');
        Route::post('/{device}/suspend', [DeviceController::class, 'suspend'])->name('suspend');
        Route::post('/{device}/restore-access', [DeviceController::class, 'restoreAccess'])->name('restore-access');
        Route::post('/{device}/revoke', [DeviceController::class, 'revoke'])->name('revoke');
        Route::post('/{device}/archive', [DeviceController::class, 'archive'])->name('archive');
    });

Route::middleware(['web'])
    ->prefix('device')
    ->name('device.')
    ->group(function (): void {
        Route::get('/register', [DevicePairingController::class, 'show'])->name('register');
        Route::post('/pair', [DevicePairingController::class, 'pair'])->middleware('throttle:10,1')->name('pair');
        Route::post('/complete-registration', [DevicePairingController::class, 'complete'])->name('complete');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/settings')
    ->name('restaurant.settings.')
    ->group(function (): void {
        Route::get('/', [RestaurantSettingsController::class, 'index'])->name('index');
        Route::patch('/', [RestaurantSettingsController::class, 'update'])->name('update');
        Route::post('/reset', [RestaurantSettingsController::class, 'reset'])->name('reset');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/audit-logs')
    ->name('restaurant.audit-logs.')
    ->group(function (): void {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/export', [AuditController::class, 'export'])->name('export');
    });

Route::middleware(['web', 'auth'])
    ->get('/restaurant/infrastructure', [InfrastructureController::class, 'index'])
    ->name('restaurant.infrastructure.index');

Route::middleware(['web', 'auth', 'verified'])
    ->get('/restaurant/infrastructure/sync-center', [\Modules\Business\Http\Controllers\SyncCenterController::class, 'index'])
    ->name('restaurant.infrastructure.sync-center');
Route::middleware(['web', 'auth', 'verified'])
    ->post('/restaurant/infrastructure/sync-center/recover-outbox', [\Modules\Business\Http\Controllers\SyncCenterController::class, 'recoverOutbox'])
    ->name('restaurant.infrastructure.sync-center.recover-outbox');
Route::middleware(['web', 'auth', 'verified'])
    ->post('/restaurant/infrastructure/sync-center/conflicts/{conflict}/resolve', [\Modules\Business\Http\Controllers\SyncCenterController::class, 'resolveConflict'])
    ->name('restaurant.infrastructure.sync-center.resolve-conflict');

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/categories')->name('restaurant.categories.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\CategoryController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\CategoryController::class, 'store'])->name('store');
    Route::post('/reorder', [\Modules\Business\Http\Controllers\CategoryController::class, 'reorder'])->name('reorder');
    Route::patch('/{category}', [\Modules\Business\Http\Controllers\CategoryController::class, 'update'])->name('update');
    Route::patch('/{category}/visibility', [\Modules\Business\Http\Controllers\CategoryController::class, 'toggleVisibility'])->name('visibility');
    Route::post('/{category}/archive', [\Modules\Business\Http\Controllers\CategoryController::class, 'archive'])->name('archive');
    Route::post('/{category}/restore', [\Modules\Business\Http\Controllers\CategoryController::class, 'restore'])->name('restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/products')->name('restaurant.products.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\ProductController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\ProductController::class, 'store'])->name('store');
    Route::patch('/{product}', [\Modules\Business\Http\Controllers\ProductController::class, 'update'])->name('update');
    Route::patch('/{product}/status', [\Modules\Business\Http\Controllers\ProductController::class, 'toggleStatus'])->name('status');
    Route::post('/{product}/archive', [\Modules\Business\Http\Controllers\ProductController::class, 'archive'])->name('archive');
    Route::post('/{product}/restore', [\Modules\Business\Http\Controllers\ProductController::class, 'restore'])->name('restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/modifier-groups')->name('restaurant.modifier-groups.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\ModifierGroupController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\ModifierGroupController::class, 'store'])->name('store');
    Route::patch('/{group}', [\Modules\Business\Http\Controllers\ModifierGroupController::class, 'update'])->name('update');
    Route::post('/{group}/archive', [\Modules\Business\Http\Controllers\ModifierGroupController::class, 'archive'])->name('archive');
    Route::post('/{group}/restore', [\Modules\Business\Http\Controllers\ModifierGroupController::class, 'restore'])->name('restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/modifier-options')->name('restaurant.modifier-options.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'store'])->name('store');
    Route::post('/validate-selection', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'validateSelection'])->name('validate-selection');
    Route::patch('/{option}', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'update'])->name('update');
    Route::patch('/{option}/availability', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'toggleAvailability'])->name('availability');
    Route::post('/{option}/archive', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'archive'])->name('archive');
    Route::post('/{option}/restore', [\Modules\Business\Http\Controllers\ModifierOptionController::class, 'restore'])->name('restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/combo-meals')->name('restaurant.combo-meals.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\ComboController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\ComboController::class, 'store'])->name('store');
    Route::post('/validate-selection', [\Modules\Business\Http\Controllers\ComboController::class, 'validateSelection'])->name('validate-selection');
    Route::patch('/{combo}', [\Modules\Business\Http\Controllers\ComboController::class, 'update'])->name('update');
    Route::post('/{combo}/archive', [\Modules\Business\Http\Controllers\ComboController::class, 'archive'])->name('archive');
    Route::post('/{combo}/restore', [\Modules\Business\Http\Controllers\ComboController::class, 'restore'])->name('restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/branch-pricing')->name('restaurant.branch-pricing.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\BranchPricingController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\BranchPricingController::class, 'store'])->name('store');
    Route::post('/simulate', [\Modules\Business\Http\Controllers\BranchPricingController::class, 'simulate'])->name('simulate');
    Route::patch('/{entry}', [\Modules\Business\Http\Controllers\BranchPricingController::class, 'update'])->name('update');
    Route::post('/{entry}/withdraw', [\Modules\Business\Http\Controllers\BranchPricingController::class, 'withdraw'])->name('withdraw');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/availability')->name('restaurant.availability.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\AvailabilityController::class, 'index'])->name('index');
    Route::post('/sold-out', [\Modules\Business\Http\Controllers\AvailabilityController::class, 'markSoldOut'])->name('sold-out');
    Route::post('/restore', [\Modules\Business\Http\Controllers\AvailabilityController::class, 'restoreAvailability'])->name('restore');
    Route::post('/rules', [\Modules\Business\Http\Controllers\AvailabilityController::class, 'storeRule'])->name('rules.store');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/ingredients')->name('restaurant.ingredients.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\IngredientController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\IngredientController::class, 'store'])->name('store');
    Route::patch('/{ingredient}', [\Modules\Business\Http\Controllers\IngredientController::class, 'update'])->name('update');
    Route::post('/{ingredient}/archive', [\Modules\Business\Http\Controllers\IngredientController::class, 'archive'])->name('archive');
    Route::post('/{ingredient}/restore', [\Modules\Business\Http\Controllers\IngredientController::class, 'restore'])->name('restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('/restaurant/food-safety')->name('restaurant.food-safety.')->group(function (): void {
    Route::get('/allergens', [\Modules\Business\Http\Controllers\AllergenController::class, 'index'])->name('allergens.index');
    Route::post('/assessments', [\Modules\Business\Http\Controllers\AllergenController::class, 'storeAssessment'])->name('assessments.store');
    Route::get('/recipes', [\Modules\Business\Http\Controllers\RecipeController::class, 'index'])->name('recipes.index');
    Route::post('/recipes', [\Modules\Business\Http\Controllers\RecipeController::class, 'store'])->name('recipes.store');
    Route::post('/recipes/{recipe}/revisions', [\Modules\Business\Http\Controllers\RecipeController::class, 'storeRevision'])->name('recipes.revisions');
    Route::post('/recipes/{recipe}/archive', [\Modules\Business\Http\Controllers\RecipeController::class, 'archive'])->name('recipes.archive');
    Route::post('/recipes/{recipe}/restore', [\Modules\Business\Http\Controllers\RecipeController::class, 'restore'])->name('recipes.restore');
    Route::get('/approvals', [\Modules\Business\Http\Controllers\AllergenApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/approvals/submit', [\Modules\Business\Http\Controllers\AllergenApprovalController::class, 'submit'])->name('approvals.submit');
    Route::post('/approvals/{review}/decide', [\Modules\Business\Http\Controllers\AllergenApprovalController::class, 'decide'])->name('approvals.decide');
    Route::post('/alerts/{alert}/acknowledge', [\Modules\Business\Http\Controllers\AllergenApprovalController::class, 'acknowledgeAlert'])->name('alerts.acknowledge');
    Route::get('/nutrition', [\Modules\Business\Http\Controllers\NutritionController::class, 'index'])->name('nutrition.index');
    Route::post('/nutrition/applicability', [\Modules\Business\Http\Controllers\NutritionController::class, 'saveApplicability'])->name('nutrition.applicability');
    Route::post('/nutrition/profiles', [\Modules\Business\Http\Controllers\NutritionController::class, 'storeProfile'])->name('nutrition.profiles.store');
    Route::post('/nutrition/classifications', [\Modules\Business\Http\Controllers\NutritionController::class, 'storeClassification'])->name('nutrition.classifications.store');
    Route::post('/nutrition/labels', [\Modules\Business\Http\Controllers\NutritionController::class, 'storeLabel'])->name('nutrition.labels.store');
    Route::post('/nutrition/labels/{label}/approve', [\Modules\Business\Http\Controllers\NutritionController::class, 'approveLabel'])->name('nutrition.labels.approve');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('restaurant/menu-import')->name('restaurant.menu-import.')->group(function (): void {
    Route::get('/', [\Modules\Business\Http\Controllers\MenuImportController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Business\Http\Controllers\MenuImportController::class, 'store'])->name('store');
    Route::post('/candidates/{candidate}/correct', [\Modules\Business\Http\Controllers\MenuImportController::class, 'correctCandidate'])->name('candidates.correct');
    Route::post('/{batch}/revalidate', [\Modules\Business\Http\Controllers\MenuImportController::class, 'revalidate'])->name('revalidate');
    Route::post('/{batch}/apply-draft', [\Modules\Business\Http\Controllers\MenuImportController::class, 'applyDraft'])->name('apply-draft');
    Route::post('/{batch}/publish', [\Modules\Business\Http\Controllers\MenuImportController::class, 'publish'])->name('publish');
    Route::post('/publications/{publication}/rollback', [\Modules\Business\Http\Controllers\MenuImportController::class, 'rollback'])->name('rollback');
    Route::post('/{batch}/archive', [\Modules\Business\Http\Controllers\MenuImportController::class, 'archive'])->name('archive');
    Route::get('/templates/{template}', [\Modules\Business\Http\Controllers\MenuImportController::class, 'downloadTemplate'])->name('template');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('restaurant/pricing')->name('restaurant.pricing.')->group(function (): void {
    Route::get('/simulator', [\Modules\Business\Http\Controllers\PricingSimulatorController::class, 'index'])->name('simulator.index');
    Route::post('/simulator/calculate', [\Modules\Business\Http\Controllers\PricingSimulatorController::class, 'calculate'])->name('simulator.calculate');
    Route::post('/simulator/stacking', [\Modules\Business\Http\Controllers\PricingSimulatorController::class, 'simulateStacking'])->name('simulator.stacking');

    // Manual Discounts & Supervisor Approval (R060)
    Route::get('/manual-discounts', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'index'])->name('manual-discounts.index');
    Route::post('/manual-discounts/policies', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'storePolicy'])->name('manual-discounts.policies.store');
    Route::put('/manual-discounts/policies/{policy}', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'updatePolicy'])->name('manual-discounts.policies.update');
    Route::post('/manual-discounts/policies/{policy}/activate', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'activatePolicy'])->name('manual-discounts.policies.activate');
    Route::post('/manual-discounts/policies/{policy}/deactivate', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'deactivatePolicy'])->name('manual-discounts.policies.deactivate');
    Route::post('/manual-discounts/policies/{policy}/archive', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'archivePolicy'])->name('manual-discounts.policies.archive');
    Route::delete('/manual-discounts/policies/{policy}', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'destroyPolicy'])->name('manual-discounts.policies.destroy');
    Route::post('/manual-discounts/requests', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'requestDiscount'])->name('manual-discounts.requests.store');
    Route::post('/manual-discounts/requests/{discountRequest}/approve', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'approveRequest'])->name('manual-discounts.requests.approve');
    Route::post('/manual-discounts/requests/{discountRequest}/deny', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'denyRequest'])->name('manual-discounts.requests.deny');
    Route::post('/manual-discounts/requests/{discountRequest}/apply', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'applyRequest'])->name('manual-discounts.requests.apply');
    Route::post('/manual-discounts/requests/{discountRequest}/cancel', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'cancelRequest'])->name('manual-discounts.requests.cancel');
    Route::post('/manual-discounts/reasons', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'storeReason'])->name('manual-discounts.reasons.store');
    Route::post('/manual-discounts/reasons/{reason}/toggle', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'toggleReason'])->name('manual-discounts.reasons.toggle');

    // Offline Promotion Policy & Quota Grants (R061)
    Route::get('/offline-promotions', [\Modules\Business\Http\Controllers\OfflinePromotionController::class, 'index'])->name('offline-promotions.index');
    Route::post('/offline-promotions/policies', [\Modules\Business\Http\Controllers\OfflinePromotionController::class, 'storePolicy'])->name('offline-promotions.policies.store');
    Route::post('/offline-promotions/policies/{policy}/activate', [\Modules\Business\Http\Controllers\OfflinePromotionController::class, 'activatePolicy'])->name('offline-promotions.policies.activate');
    Route::get('/vat', [\Modules\Business\Http\Controllers\VatManagementController::class, 'index'])->name('vat.index');
    Route::post('/vat/registration', [\Modules\Business\Http\Controllers\VatManagementController::class, 'saveRegistration'])->name('vat.registration');
    Route::post('/vat/rates', [\Modules\Business\Http\Controllers\VatManagementController::class, 'storeRate'])->name('vat.rates.store');
    Route::post('/vat/classifications', [\Modules\Business\Http\Controllers\VatManagementController::class, 'storeClassification'])->name('vat.classifications.store');
    Route::post('/vat/simulate', [\Modules\Business\Http\Controllers\VatManagementController::class, 'simulate'])->name('vat.simulate');
    Route::get('/promotions', [\Modules\Business\Http\Controllers\PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [\Modules\Business\Http\Controllers\PromotionController::class, 'store'])->name('promotions.store');
    Route::post('/promotions/{promotion}/duplicate', [\Modules\Business\Http\Controllers\PromotionController::class, 'duplicate'])->name('promotions.duplicate');
    Route::post('/promotions/{promotion}/archive', [\Modules\Business\Http\Controllers\PromotionController::class, 'archive'])->name('promotions.archive');
    Route::post('/promotions/{promotion}/restore', [\Modules\Business\Http\Controllers\PromotionController::class, 'restore'])->name('promotions.restore');
    Route::post('/promotions/{promotion}/publish', [\Modules\Business\Http\Controllers\PromotionController::class, 'publish'])->name('promotions.publish');
    Route::post('/promotions/{promotion}/pause', [\Modules\Business\Http\Controllers\PromotionController::class, 'pause'])->name('promotions.pause');
    Route::post('/promotions/{promotion}/resume', [\Modules\Business\Http\Controllers\PromotionController::class, 'resume'])->name('promotions.resume');
    Route::post('/promotions/{promotion}/revision', [\Modules\Business\Http\Controllers\PromotionController::class, 'createRevision'])->name('promotions.revision');

    Route::get('/coupons', [\Modules\Business\Http\Controllers\CouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons', [\Modules\Business\Http\Controllers\CouponController::class, 'store'])->name('coupons.store');
    Route::patch('/coupons/{coupon}', [\Modules\Business\Http\Controllers\CouponController::class, 'update'])->name('coupons.update');
    Route::post('/coupons/{coupon}/archive', [\Modules\Business\Http\Controllers\CouponController::class, 'archive'])->name('coupons.archive');
    Route::post('/coupons/{coupon}/restore', [\Modules\Business\Http\Controllers\CouponController::class, 'restore'])->name('coupons.restore');
});

Route::middleware(['web', 'auth', 'verified'])->prefix('restaurant')->name('restaurant.')->group(function () {
    Route::get('/pos', [\Modules\Business\Http\Controllers\PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/favourites/toggle', [\Modules\Business\Http\Controllers\PosController::class, 'toggleFavourite'])->name('pos.favourites.toggle');
    Route::get('/pos/barcode', [\Modules\Business\Http\Controllers\PosController::class, 'lookupBarcode'])->name('pos.barcode');
    Route::post('/pos/cart/save', [\Modules\Business\Http\Controllers\PosController::class, 'saveDraftCart'])->name('pos.cart.save');
    Route::post('/pos/cart/hold', [\Modules\Business\Http\Controllers\PosController::class, 'holdDraftCart'])->name('pos.cart.hold');
    Route::get('/pos/held-carts', [\Modules\Business\Http\Controllers\PosController::class, 'listHeldCarts'])->name('pos.held-carts.index');
    Route::post('/pos/held-carts/{draftUid}/resume', [\Modules\Business\Http\Controllers\PosController::class, 'resumeHeldCart'])->name('pos.held-carts.resume');
    Route::post('/pos/held-carts/{draftUid}/transfer', [\Modules\Business\Http\Controllers\PosController::class, 'transferHeldCart'])->name('pos.held-carts.transfer');
    Route::post('/pos/held-carts/{draftUid}/release', [\Modules\Business\Http\Controllers\PosController::class, 'releaseHeldCartLease'])->name('pos.held-carts.release');
    Route::post('/pos/held-carts/{draftUid}/reprice-preview', [\Modules\Business\Http\Controllers\PosController::class, 'repriceHeldCartPreview'])->name('pos.held-carts.reprice-preview');
    Route::post('/pos/held-carts/{draftUid}/reprice-confirm', [\Modules\Business\Http\Controllers\PosController::class, 'repriceHeldCartConfirm'])->name('pos.held-carts.reprice-confirm');
    Route::get('/pos/recovery', [\Modules\Business\Http\Controllers\PosController::class, 'recoveryIndex'])->name('pos.recovery.index');
    Route::post('/pos/recovery/{draftUid}/restore', [\Modules\Business\Http\Controllers\PosController::class, 'recoveryRestore'])->name('pos.recovery.restore');
    Route::post('/pos/recovery/{draftUid}/discard', [\Modules\Business\Http\Controllers\PosController::class, 'recoveryDiscard'])->name('pos.recovery.discard');
    Route::post('/pos/recovery/reconcile', [\Modules\Business\Http\Controllers\PosController::class, 'recoveryReconcile'])->name('pos.recovery.reconcile');
    Route::post('/pos/order-numbering/allocate', [\Modules\Business\Http\Controllers\PosController::class, 'allocateOrderNumber'])->name('pos.order-numbering.allocate');
    Route::get('/pos/order-numbering/{orderUlid}/identity', [\Modules\Business\Http\Controllers\PosController::class, 'orderIdentity'])->name('pos.order-numbering.identity');
    Route::post('/pos/order-numbering/{orderUlid}/reprint-preview', [\Modules\Business\Http\Controllers\PosController::class, 'orderReprintPreview'])->name('pos.order-numbering.reprint-preview');
    Route::post('/pos/orders/accept', [\Modules\Business\Http\Controllers\PosController::class, 'acceptOrder'])->name('pos.orders.accept');
    Route::get('/pos/orders/{orderUlid}/acceptance', [\Modules\Business\Http\Controllers\PosController::class, 'orderAcceptanceDetails'])->name('pos.orders.acceptance');
    Route::post('/pos/orders/{orderUlid}/amendments', [\Modules\Business\Http\Controllers\PosController::class, 'storeOrderAmendment'])->name('pos.orders.amendments.store');
    Route::post('/pos/orders/{orderUlid}/reversals', [\Modules\Business\Http\Controllers\PosController::class, 'storeOrderReversal'])->name('pos.orders.reversals.store');
    Route::get('/pos/orders/{orderUlid}/modifications', [\Modules\Business\Http\Controllers\PosController::class, 'orderModifications'])->name('pos.orders.modifications.index');
    Route::get('/pos/tenders', [\Modules\Business\Http\Controllers\PosController::class, 'tendersIndex'])->name('pos.tenders.index');
    Route::post('/pos/orders/{orderUlid}/payment-attempts', [\Modules\Business\Http\Controllers\PosController::class, 'storePaymentAttempt'])->name('pos.orders.payment-attempts.store');
    Route::get('/pos/orders/{orderUlid}/payment-attempts', [\Modules\Business\Http\Controllers\PosController::class, 'orderPaymentAttempts'])->name('pos.orders.payment-attempts.index');
    Route::get('/pos/cash-shifts/current', [\Modules\Business\Http\Controllers\PosController::class, 'currentCashShift'])->name('pos.cash-shifts.current');
    Route::post('/pos/cash-shifts/open', [\Modules\Business\Http\Controllers\PosController::class, 'openCashShift'])->name('pos.cash-shifts.open');
    Route::post('/pos/cash-shifts/{shiftUlid}/lock', [\Modules\Business\Http\Controllers\PosController::class, 'lockCashShift'])->name('pos.cash-shifts.lock');
    Route::post('/pos/cash-shifts/{shiftUlid}/close', [\Modules\Business\Http\Controllers\PosController::class, 'closeCashShift'])->name('pos.cash-shifts.close');
    Route::post('/pos/orders/{orderUlid}/cash-checkout', [\Modules\Business\Http\Controllers\PosController::class, 'cashCheckout'])->name('pos.orders.cash-checkout');
    Route::get('/pos/orders/{orderUlid}/cash-checkout', [\Modules\Business\Http\Controllers\PosController::class, 'cashCheckoutDetails'])->name('pos.orders.cash-checkout.details');
    Route::get('/pos/payments/card-discovery', [\Modules\Business\Http\Controllers\PosController::class, 'cardDiscoveryIndex'])->name('pos.payments.card-discovery');
    Route::put('/pos/payments/card-discovery/{profile}', [\Modules\Business\Http\Controllers\PosController::class, 'cardDiscoveryUpdate'])->name('pos.payments.card-discovery.update');
    Route::post('/pos/payments/card-discovery/{profile}/evaluate-gate', [\Modules\Business\Http\Controllers\PosController::class, 'cardDiscoveryEvaluateGate'])->name('pos.payments.card-discovery.evaluate-gate');
    Route::post('/pos/payments/card/{attempt}/authorize', [\Modules\Business\Http\Controllers\PosController::class, 'cardAuthorize'])->name('pos.payments.card.authorize');
    Route::post('/pos/payments/card/{attempt}/capture', [\Modules\Business\Http\Controllers\PosController::class, 'cardCapture'])->name('pos.payments.card.capture');
    Route::post('/pos/payments/card/{attempt}/simulate-outcome', [\Modules\Business\Http\Controllers\PosController::class, 'cardSimulateOutcome'])->name('pos.payments.card.simulate-outcome');
    Route::post('/pos/payments/card/webhooks', [\Modules\Business\Http\Controllers\PosController::class, 'cardWebhook'])->name('pos.payments.card.webhooks');
    Route::get('/pos/payments/offline-cash/queue', [\Modules\Business\Http\Controllers\PosController::class, 'offlineCashQueue'])->name('pos.payments.offline-cash.queue');
    Route::post('/pos/payments/offline-cash/journal', [\Modules\Business\Http\Controllers\PosController::class, 'offlineCashJournal'])->name('pos.payments.offline-cash.journal');
    Route::post('/pos/payments/offline-cash/{journal}/reconcile', [\Modules\Business\Http\Controllers\PosController::class, 'offlineCashReconcile'])->name('pos.payments.offline-cash.reconcile');
    Route::get('/pos/payments/offline-card/queue', [\Modules\Business\Http\Controllers\PosController::class, 'offlineCardQueue'])->name('pos.payments.offline-card.queue');
    Route::post('/pos/payments/offline-card/defer', [\Modules\Business\Http\Controllers\PosController::class, 'offlineCardDefer'])->name('pos.payments.offline-card.defer');
    Route::post('/pos/payments/offline-card/{record}/resolve', [\Modules\Business\Http\Controllers\PosController::class, 'offlineCardResolve'])->name('pos.payments.offline-card.resolve');
    Route::get('/pos/orders/{order}/split-tenders', [\Modules\Business\Http\Controllers\PosController::class, 'splitTendersIndex'])->name('pos.orders.split-tenders.index');
    Route::post('/pos/orders/{order}/split-tenders/legs', [\Modules\Business\Http\Controllers\PosController::class, 'splitTendersAddLeg'])->name('pos.orders.split-tenders.legs');
    Route::post('/pos/orders/{order}/split-tenders/legs/{leg}/retry', [\Modules\Business\Http\Controllers\PosController::class, 'splitTendersRetryLeg'])->name('pos.orders.split-tenders.retry');
    Route::post('/pos/orders/{order}/split-tenders/finalize', [\Modules\Business\Http\Controllers\PosController::class, 'splitTendersFinalize'])->name('pos.orders.split-tenders.finalize');
    Route::get('/pos/orders/{order}/refunds', [\Modules\Business\Http\Controllers\PosController::class, 'orderRefundsIndex'])->name('pos.orders.refunds.index');
    Route::post('/pos/orders/{order}/refunds', [\Modules\Business\Http\Controllers\PosController::class, 'orderRefundsStore'])->name('pos.orders.refunds.store');
    Route::post('/pos/orders/{order}/refunds/{refund}/reconcile', [\Modules\Business\Http\Controllers\PosController::class, 'orderRefundsReconcile'])->name('pos.orders.refunds.reconcile');
    Route::get('/pos/cash-shifts/{shift}/drawer-operations', [\Modules\Business\Http\Controllers\PosController::class, 'drawerOperationsIndex'])->name('pos.cash-shifts.drawer-operations.index');
    Route::post('/pos/cash-shifts/{shift}/drawer-operations', [\Modules\Business\Http\Controllers\PosController::class, 'drawerOperationsStore'])->name('pos.cash-shifts.drawer-operations.store');
    Route::get('/pos/cash-shifts/{shift}/z-report', [\Modules\Business\Http\Controllers\PosController::class, 'shiftZReportShow'])->name('pos.cash-shifts.z-report.show');
    Route::post('/pos/cash-shifts/{shift}/z-report/lock', [\Modules\Business\Http\Controllers\PosController::class, 'shiftZReportLock'])->name('pos.cash-shifts.z-report.lock');
    Route::get('/pos/orders/{order}/receipt', [\Modules\Business\Http\Controllers\PosController::class, 'orderReceiptShow'])->name('pos.orders.receipt.show');
    Route::post('/pos/orders/{order}/receipts/reprint', [\Modules\Business\Http\Controllers\PosController::class, 'orderReceiptReprint'])->name('pos.orders.receipts.reprint');
    Route::get('/pos/print-bridge/printers', [\Modules\Business\Http\Controllers\PosController::class, 'printBridgePrinters'])->name('pos.print-bridge.printers');
    Route::put('/pos/print-bridge/printers/{assignment}', [\Modules\Business\Http\Controllers\PosController::class, 'printBridgeUpsertPrinter'])->name('pos.print-bridge.printers.upsert');
    Route::post('/pos/print-bridge/jobs', [\Modules\Business\Http\Controllers\PosController::class, 'printBridgeDispatchJob'])->name('pos.print-bridge.jobs.store');
    Route::post('/pos/print-bridge/jobs/{job}/retry', [\Modules\Business\Http\Controllers\PosController::class, 'printBridgeRetryJob'])->name('pos.print-bridge.jobs.retry');
    Route::post('/pos/print-bridge/jobs/{job}/reconcile-unknown', [\Modules\Business\Http\Controllers\PosController::class, 'printBridgeReconcileUnknown'])->name('pos.print-bridge.jobs.reconcile-unknown');
    Route::post('/pos/print-bridge/drawer-kick', [\Modules\Business\Http\Controllers\PosController::class, 'printBridgeDrawerKick'])->name('pos.print-bridge.drawer-kick');
    Route::get('/pos/payments/reconciliation/runs', [\Modules\Business\Http\Controllers\PosController::class, 'reconciliationRunsIndex'])->name('pos.payments.reconciliation.runs');
    Route::post('/pos/payments/reconciliation/verify', [\Modules\Business\Http\Controllers\PosController::class, 'reconciliationVerify'])->name('pos.payments.reconciliation.verify');
    Route::get('/pos/orders/history', [\Modules\Business\Http\Controllers\PosController::class, 'orderHistory'])->name('pos.orders.history');
    Route::get('/pos/orders/last-receipt', [\Modules\Business\Http\Controllers\PosController::class, 'lastReceipt'])->name('pos.orders.last-receipt');
    Route::get('/kitchen/stations', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStationsIndex'])->name('kitchen.stations.index');
    Route::post('/kitchen/stations', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStationsStore'])->name('kitchen.stations.store');
    Route::put('/kitchen/stations/{station}', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStationsUpdate'])->name('kitchen.stations.update');
    Route::post('/kitchen/stations/{station}/archive', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStationsArchive'])->name('kitchen.stations.archive');
    Route::post('/kitchen/stations/dry-run-route', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStationsDryRunRoute'])->name('kitchen.stations.dry-run-route');
    Route::get('/orders/{order}/kitchen-tasks', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenTasksIndex'])->name('orders.kitchen-tasks.index');
    Route::post('/orders/{order}/kitchen-tasks/generate', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenTasksGenerate'])->name('orders.kitchen-tasks.generate');
    Route::get('/kitchen/workflow', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenWorkflowIndex'])->name('kitchen.workflow.index');
    Route::post('/kitchen/tasks/{task}/transition', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenTaskTransition'])->name('kitchen.tasks.transition');
    Route::post('/kitchen/tasks/{task}/item-completion', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenTaskItemCompletion'])->name('kitchen.tasks.item-completion');
    Route::post('/kitchen/tasks/{task}/recall', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenTaskRecall'])->name('kitchen.tasks.recall');
    Route::get('/kitchen/kds', [\Modules\Business\Http\Controllers\PosController::class, 'kdsDisplay'])->name('kitchen.kds');
    Route::get('/kitchen/kds/data', [\Modules\Business\Http\Controllers\PosController::class, 'kdsData'])->name('kitchen.kds.data');
    Route::get('/kitchen/expediter', [\Modules\Business\Http\Controllers\PosController::class, 'expediterIndex'])->name('kitchen.expediter.index');
    Route::post('/kitchen/expediter/orders/{order}/mark-ready', [\Modules\Business\Http\Controllers\PosController::class, 'expediterMarkReady'])->name('kitchen.expediter.mark-ready');
    Route::get('/kitchen/queue/ordered', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenQueueOrdered'])->name('kitchen.queue.ordered');
    Route::post('/kitchen/tasks/{task}/priority-override', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenTaskPriorityOverride'])->name('kitchen.tasks.priority-override');
    Route::post('/kitchen/wait-time/estimate', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenWaitTimeEstimate'])->name('kitchen.wait-time.estimate');
    Route::get('/kitchen/wait-time/history', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenWaitTimeHistory'])->name('kitchen.wait-time.history');
    Route::get('/kitchen/calibration/summary', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenCalibrationSummary'])->name('kitchen.calibration.summary');
    Route::post('/kitchen/calibration/observations', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenCalibrationObservation'])->name('kitchen.calibration.observations');
    Route::post('/kitchen/calibration/proposals', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenCalibrationProposal'])->name('kitchen.calibration.proposals');
    Route::post('/kitchen/calibration/proposals/{proposal}/approve', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenCalibrationApprove'])->name('kitchen.calibration.approve');
    Route::get('/kitchen/eta-board', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenEtaBoard'])->name('kitchen.eta-board');
    Route::post('/kitchen/orders/{order}/eta-notify', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenEtaNotify'])->name('kitchen.eta-notify');
    Route::post('/kitchen/orders/{order}/flag-delay', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenFlagDelay'])->name('kitchen.flag-delay');
    Route::get('/kitchen/stress/runs', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStressRuns'])->name('kitchen.stress.runs');
    Route::post('/kitchen/stress/verify', [\Modules\Business\Http\Controllers\PosController::class, 'kitchenStressVerify'])->name('kitchen.stress.verify');

    Route::get('/dine-in/floor', [\Modules\Business\Http\Controllers\PosController::class, 'dineInFloor'])->name('dine-in.floor');
    Route::get('/dine-in/floor/state', [\Modules\Business\Http\Controllers\PosController::class, 'dineInFloorState'])->name('dine-in.floor.state');
    Route::post('/dine-in/tables/{table}/seat', [\Modules\Business\Http\Controllers\PosController::class, 'dineInSeatTable'])->name('dine-in.tables.seat');
    Route::post('/dine-in/tables/merge', [\Modules\Business\Http\Controllers\PosController::class, 'dineInMergeTables'])->name('dine-in.tables.merge');
    Route::post('/dine-in/tables/{table}/transfer', [\Modules\Business\Http\Controllers\PosController::class, 'dineInTransferTable'])->name('dine-in.tables.transfer');
    Route::post('/dine-in/tables/{table}/assign-server', [\Modules\Business\Http\Controllers\PosController::class, 'dineInAssignServer'])->name('dine-in.tables.assign-server');
    Route::post('/dine-in/tables/{table}/status', [\Modules\Business\Http\Controllers\PosController::class, 'dineInUpdateTableStatus'])->name('dine-in.tables.status');

    Route::get('/dine-in/reservations', [\Modules\Business\Http\Controllers\PosController::class, 'dineInReservations'])->name('dine-in.reservations');
    Route::get('/dine-in/reservations/state', [\Modules\Business\Http\Controllers\PosController::class, 'dineInReservationsState'])->name('dine-in.reservations.state');
    Route::post('/dine-in/reservations', [\Modules\Business\Http\Controllers\PosController::class, 'dineInCreateReservation'])->name('dine-in.reservations.create');
    Route::post('/dine-in/reservations/{reservation}/seat', [\Modules\Business\Http\Controllers\PosController::class, 'dineInSeatReservation'])->name('dine-in.reservations.seat');
    Route::post('/dine-in/reservations/{reservation}/cancel', [\Modules\Business\Http\Controllers\PosController::class, 'dineInCancelReservation'])->name('dine-in.reservations.cancel');
    Route::post('/dine-in/reservations/{reservation}/no-show', [\Modules\Business\Http\Controllers\PosController::class, 'dineInNoShowReservation'])->name('dine-in.reservations.no-show');

    Route::get('/dine-in/waitlist', [\Modules\Business\Http\Controllers\PosController::class, 'dineInWaitlist'])->name('dine-in.waitlist');
    Route::get('/dine-in/waitlist/state', [\Modules\Business\Http\Controllers\PosController::class, 'dineInWaitlistState'])->name('dine-in.waitlist.state');
    Route::post('/dine-in/waitlist', [\Modules\Business\Http\Controllers\PosController::class, 'dineInJoinWaitlist'])->name('dine-in.waitlist.join');
    Route::post('/dine-in/waitlist/{entry}/notify', [\Modules\Business\Http\Controllers\PosController::class, 'dineInNotifyWaitlist'])->name('dine-in.waitlist.notify');
    Route::post('/dine-in/waitlist/{entry}/seat', [\Modules\Business\Http\Controllers\PosController::class, 'dineInSeatWaitlist'])->name('dine-in.waitlist.seat');
    Route::post('/dine-in/waitlist/{entry}/expire', [\Modules\Business\Http\Controllers\PosController::class, 'dineInExpireWaitlist'])->name('dine-in.waitlist.expire');
    Route::post('/dine-in/waitlist/{entry}/cancel', [\Modules\Business\Http\Controllers\PosController::class, 'dineInCancelWaitlist'])->name('dine-in.waitlist.cancel');

    Route::get('/takeaway/pickups', [\Modules\Business\Http\Controllers\PosController::class, 'takeawayPickups'])->name('takeaway.pickups');
    Route::get('/takeaway/pickups/state', [\Modules\Business\Http\Controllers\PosController::class, 'takeawayPickupsState'])->name('takeaway.pickups.state');
    Route::post('/takeaway/pickups', [\Modules\Business\Http\Controllers\PosController::class, 'takeawayBookPickup'])->name('takeaway.pickups.book');
    Route::post('/takeaway/pickups/{pickup}/handoff', [\Modules\Business\Http\Controllers\PosController::class, 'takeawayHandoffPickup'])->name('takeaway.pickups.handoff');
    Route::post('/takeaway/pickups/{pickup}/unclaimed', [\Modules\Business\Http\Controllers\PosController::class, 'takeawayUnclaimedPickup'])->name('takeaway.pickups.unclaimed');

    Route::get('/delivery/zones', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryZones'])->name('delivery.zones');
    Route::get('/delivery/zones/state', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryZonesState'])->name('delivery.zones.state');
    Route::post('/delivery/zones', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryCreateZone'])->name('delivery.zones.create');
    Route::put('/delivery/zones/{zone}', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryUpdateZone'])->name('delivery.zones.update');
    Route::put('/delivery/settings', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryUpdateSettings'])->name('delivery.settings.update');
    Route::post('/delivery/eligibility/dry-run', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryEligibilityDryRun'])->name('delivery.eligibility.dry-run');

    Route::get('/delivery/dispatches', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryDispatches'])->name('delivery.dispatches');
    Route::get('/delivery/dispatches/state', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryDispatchesState'])->name('delivery.dispatches.state');
    Route::post('/delivery/dispatches', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryAssignDispatch'])->name('delivery.dispatches.assign');
    Route::post('/delivery/dispatches/{dispatch}/pickup', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryPickupDispatch'])->name('delivery.dispatches.pickup');
    Route::post('/delivery/dispatches/{dispatch}/deliver', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryDeliverDispatch'])->name('delivery.dispatches.deliver');
    Route::post('/delivery/dispatches/{dispatch}/fail', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryFailDispatch'])->name('delivery.dispatches.fail');
    Route::post('/delivery/dispatches/{dispatch}/reassign', [\Modules\Business\Http\Controllers\PosController::class, 'deliveryReassignDispatch'])->name('delivery.dispatches.reassign');

    Route::get('/channels/isolation', [\Modules\Business\Http\Controllers\PosController::class, 'channelIsolationSuite'])->name('channels.isolation');
    Route::get('/channels/isolation/runs', [\Modules\Business\Http\Controllers\PosController::class, 'channelIsolationRuns'])->name('channels.isolation.runs');
    Route::post('/channels/isolation/verify', [\Modules\Business\Http\Controllers\PosController::class, 'channelIsolationVerify'])->name('channels.isolation.verify');

    Route::get('/promotions/vouchers', [\Modules\Business\Http\Controllers\PosController::class, 'loyaltyVouchers'])->name('promotions.vouchers');
    Route::get('/promotions/vouchers/state', [\Modules\Business\Http\Controllers\PosController::class, 'loyaltyVouchersState'])->name('promotions.vouchers.state');
    Route::post('/promotions/vouchers', [\Modules\Business\Http\Controllers\PosController::class, 'createVoucher'])->name('promotions.vouchers.create');
    Route::post('/promotions/vouchers/dry-run', [\Modules\Business\Http\Controllers\PosController::class, 'dryRunVoucher'])->name('promotions.vouchers.dry-run');
    Route::post('/promotions/vouchers/{voucher}/redeem', [\Modules\Business\Http\Controllers\PosController::class, 'redeemVoucher'])->name('promotions.vouchers.redeem');
    Route::post('/promotions/vouchers/{voucher}/revoke', [\Modules\Business\Http\Controllers\PosController::class, 'revokeVoucher'])->name('promotions.vouchers.revoke');

    Route::get('/storefront/verification', [\Modules\Business\Http\Controllers\PosController::class, 'storefrontVerificationSuite'])->name('storefront.verification');
    Route::get('/storefront/verification/runs', [\Modules\Business\Http\Controllers\PosController::class, 'storefrontVerificationRuns'])->name('storefront.verification.runs');
    Route::post('/storefront/verification/verify', [\Modules\Business\Http\Controllers\PosController::class, 'storefrontVerificationVerify'])->name('storefront.verification.verify');

    Route::get('/inventory/ledger', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryLedger'])->name('inventory.ledger');
    Route::get('/inventory/ledger/state', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryLedgerState'])->name('inventory.ledger.state');
    Route::post('/inventory/ingredients', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryCreateIngredient'])->name('inventory.ingredients.create');
    Route::post('/inventory/ledger/entries', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryRecordEntry'])->name('inventory.ledger.entries');

    Route::get('/inventory/recipes', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryRecipes'])->name('inventory.recipes');
    Route::get('/inventory/recipes/state', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryRecipesState'])->name('inventory.recipes.state');
    Route::post('/inventory/recipes', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryCreateRecipe'])->name('inventory.recipes.create');
    Route::put('/inventory/recipes/{bom}', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryUpdateRecipe'])->name('inventory.recipes.update');
    Route::post('/inventory/recipes/{bom}/dry-run', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryDryRunRecipe'])->name('inventory.recipes.dry-run');

    Route::get('/inventory/purchase-orders', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryPurchaseOrders'])->name('inventory.po');
    Route::get('/inventory/purchase-orders/state', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryPurchaseOrdersState'])->name('inventory.po.state');
    Route::post('/inventory/purchase-orders', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryCreatePo'])->name('inventory.po.create');
    Route::post('/inventory/purchase-orders/{po}/submit', [\Modules\Business\Http\Controllers\PosController::class, 'inventorySubmitPo'])->name('inventory.po.submit');
    Route::post('/inventory/purchase-orders/{po}/approve', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryApprovePo'])->name('inventory.po.approve');
    Route::post('/inventory/purchase-orders/{po}/cancel', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryCancelPo'])->name('inventory.po.cancel');

    Route::get('/inventory/grns', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryGrns'])->name('inventory.grns');
    Route::get('/inventory/grns/state', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryGrnsState'])->name('inventory.grns.state');
    Route::post('/inventory/purchase-orders/{po}/receive', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryReceivePo'])->name('inventory.po.receive');

    Route::post('/inventory/transfers', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryTransfer'])->name('inventory.transfers');
    Route::post('/inventory/wastage', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryWastage'])->name('inventory.wastage');
    Route::get('/inventory/stocktakes', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryStocktakes'])->name('inventory.stocktakes');
    Route::get('/inventory/stocktakes/state', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryStocktakesState'])->name('inventory.stocktakes.state');
    Route::post('/inventory/stocktakes', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryCreateStocktake'])->name('inventory.stocktakes.create');
    Route::post('/inventory/stocktakes/{session}/submit', [\Modules\Business\Http\Controllers\PosController::class, 'inventorySubmitStocktake'])->name('inventory.stocktakes.submit');
    Route::post('/inventory/stocktakes/{session}/approve-variance', [\Modules\Business\Http\Controllers\PosController::class, 'inventoryApproveVariance'])->name('inventory.stocktakes.approve');
    Route::post('/pos/pricing-preview', [\Modules\Business\Http\Controllers\PosController::class, 'pricingPreview'])->name('pos.pricing-preview');
    Route::post('/pos/cart/clear', [\Modules\Business\Http\Controllers\PosController::class, 'clearDraftCart'])->name('pos.cart.clear');
    Route::post('/pos/cart/context', [\Modules\Business\Http\Controllers\PosController::class, 'saveOrderContext'])->name('pos.cart.context');
});
