<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('/menu', [\App\Http\Controllers\StorefrontController::class, 'menu'])->name('storefront.menu');
Route::get('/menu/{branchSlug}', [\App\Http\Controllers\StorefrontController::class, 'menu'])->name('storefront.branch.menu');
Route::get('/api/public/branches', [\App\Http\Controllers\StorefrontController::class, 'branches'])->name('api.public.branches');
Route::get('/api/public/branches/{branchSlug}/menu', [\App\Http\Controllers\StorefrontController::class, 'branchMenu'])->name('api.public.branch.menu');
Route::get('/menu/{branchSlug}/cart', [\App\Http\Controllers\StorefrontController::class, 'cartPage'])->name('storefront.cart');
Route::get('/api/public/branches/{branchSlug}/cart', [\App\Http\Controllers\StorefrontController::class, 'getCart'])->name('api.public.cart.get');
Route::post('/api/public/branches/{branchSlug}/cart/items', [\App\Http\Controllers\StorefrontController::class, 'addCartItem'])->name('api.public.cart.add');
Route::patch('/api/public/branches/{branchSlug}/cart/items/{item}', [\App\Http\Controllers\StorefrontController::class, 'updateCartItem'])->name('api.public.cart.update');
Route::delete('/api/public/branches/{branchSlug}/cart/items/{item}', [\App\Http\Controllers\StorefrontController::class, 'removeCartItem'])->name('api.public.cart.remove');
Route::post('/api/public/branches/{branchSlug}/cart/fulfilment', [\App\Http\Controllers\StorefrontController::class, 'setFulfilment'])->name('api.public.cart.fulfilment');
Route::post('/api/public/branches/{branchSlug}/cart/submit', [\App\Http\Controllers\StorefrontController::class, 'submitCart'])->name('api.public.cart.submit');
Route::post('/api/public/branches/{branchSlug}/orders/{orderUlid}/payment-intent', [\App\Http\Controllers\StorefrontController::class, 'initiatePaymentIntent'])->name('api.public.payment.intent');
Route::post('/api/webhooks/online-payment/sandbox', [\App\Http\Controllers\StorefrontController::class, 'sandboxWebhook'])->name('api.webhooks.online-payment.sandbox');
Route::get('/api/public/branches/{branchSlug}/orders/{orderUlid}/confirmation', [\App\Http\Controllers\StorefrontController::class, 'orderConfirmationJson'])->name('api.public.order.confirmation');
Route::get('/menu/{branchSlug}/orders/{orderUlid}/confirmation', [\App\Http\Controllers\StorefrontController::class, 'orderConfirmationPage'])->name('storefront.order.confirmation');
Route::get('/menu/{branchSlug}/account', [\App\Http\Controllers\StorefrontController::class, 'accountPage'])->name('storefront.account');
Route::get('/api/public/account/profile', [\App\Http\Controllers\StorefrontController::class, 'accountProfile'])->name('api.public.account.profile');
Route::put('/api/public/account/profile', [\App\Http\Controllers\StorefrontController::class, 'updateAccountProfile'])->name('api.public.account.profile.update');
Route::post('/api/public/account/addresses', [\App\Http\Controllers\StorefrontController::class, 'saveAccountAddress'])->name('api.public.account.addresses');
Route::post('/api/public/account/consents', [\App\Http\Controllers\StorefrontController::class, 'recordAccountConsent'])->name('api.public.account.consents');
Route::post('/api/public/account/privacy-requests', [\App\Http\Controllers\StorefrontController::class, 'submitPrivacyRequest'])->name('api.public.account.privacy-requests');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::inertia('theme-preview', 'theme-preview')->name('theme-preview');
});

require __DIR__.'/settings.php';
