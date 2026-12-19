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
    Route::post('/manual-discounts/policies/{policy}/activate', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'activatePolicy'])->name('manual-discounts.policies.activate');
    Route::post('/manual-discounts/policies/{policy}/archive', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'archivePolicy'])->name('manual-discounts.policies.archive');
    Route::post('/manual-discounts/requests', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'requestDiscount'])->name('manual-discounts.requests.store');
    Route::post('/manual-discounts/requests/{discountRequest}/approve', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'approveRequest'])->name('manual-discounts.requests.approve');
    Route::post('/manual-discounts/requests/{discountRequest}/deny', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'denyRequest'])->name('manual-discounts.requests.deny');
    Route::post('/manual-discounts/requests/{discountRequest}/apply', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'applyRequest'])->name('manual-discounts.requests.apply');
    Route::post('/manual-discounts/requests/{discountRequest}/cancel', [\Modules\Business\Http\Controllers\ManualDiscountController::class, 'cancelRequest'])->name('manual-discounts.requests.cancel');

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
