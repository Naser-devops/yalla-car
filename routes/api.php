<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgreementOfferController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankReviewController;
use App\Http\Controllers\CompanyWorkspaceController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\PassportController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\StripeController;
use App\Http\Resources\RecordResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::post('stripe/webhook', [StripeController::class, 'webhook'])->withoutMiddleware([EnsureFrontendRequestsAreStateful::class]);
    Route::post('tokens', [AuthController::class, 'token'])->middleware('throttle:login');
    Route::middleware(['auth:sanctum', 'active', 'verified'])->group(function () {
        Route::post('profile', [AccountController::class, 'update']);
        Route::get('earnings', [AccountController::class, 'earnings'])->middleware('role:admin,company');
        Route::post('bookings/{booking}/review', [PassportController::class, 'reviewBooking']);
        Route::post('bookings/{booking}/inspections', [PassportController::class, 'save']);
        Route::post('inspections/{inspection}/images', [PassportController::class, 'image']);
        Route::post('inspections/{inspection}/confirm', [PassportController::class, 'confirm']);
        Route::post('inspections/{inspection}/review', [PassportController::class, 'review']);
        Route::get('evidence/{image}', [PassportController::class, 'download']);
        Route::get('evidence/{image}/preview', [PassportController::class, 'preview']);
        Route::get('bookings/{booking}/payment-quote', [StripeController::class, 'quote']);
        Route::post('bookings/{booking}/checkout', [StripeController::class, 'checkout']);
        Route::post('payments/{payment}/refunds', [StripeController::class, 'refund'])->middleware('role:admin');
        Route::get('bookings', [RentalController::class, 'index']);
        Route::post('bookings', [RentalController::class, 'store']);
        Route::patch('bookings/{booking}/status', [RentalController::class, 'transition']);
        Route::prefix('company')->middleware('role:company')->group(function () {
            $controller = CompanyWorkspaceController::class;
            Route::get('profile', [$controller, 'profile']);
            Route::patch('profile', [$controller, 'update']);
            Route::post('agreement', [$controller, 'agreement']);
            Route::put('bank', [$controller, 'bank']);
            Route::get('cars', [$controller, 'cars']);
            Route::post('cars', [$controller, 'saveCar']);
            Route::patch('cars/{car}', [$controller, 'saveCar']);
            Route::post('cars/{car}/blocks', [$controller, 'block']);
            Route::get('cars/{car}/blocks', [$controller, 'blocks']);
            Route::delete('cars/{car}/blocks/{block}', [$controller, 'removeBlock'])->whereNumber('block');
            Route::post('cars/{car}/images', [$controller, 'image']);
        });
        Route::get('documents/{kind}/{id}/file', [DocumentController::class, 'download']);
        Route::patch('documents/{kind}/{id}', [DocumentController::class, 'review'])->middleware('role:admin');
        Route::get('{kind}/{id}/documents', [DocumentController::class, 'index'])->whereIn('kind', ['companies', 'cars']);
        Route::post('{kind}/{id}/documents', [DocumentController::class, 'store'])->whereIn('kind', ['companies', 'cars']);
        Route::delete('tokens', [AuthController::class, 'revoke']);
        Route::delete('tokens/all', [AuthController::class, 'revokeAll']);
        Route::get('me', fn(Request $request) => new RecordResource($request->user()));
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::patch('companies/{company}/agreement-offer', [AgreementOfferController::class, 'update']);
            Route::get('banks', [BankReviewController::class, 'index']);
            Route::patch('banks/{bank}', [BankReviewController::class, 'update']);
            Route::get('dashboard', [AdminController::class, 'dashboard']);
            Route::get('{kind}', [AdminController::class, 'index'])->whereIn('kind', ['users', 'companies', 'cars', 'bookings', 'payments']);
            Route::post('{kind}', [AdminController::class, 'store'])->whereIn('kind', ['users', 'companies', 'cars']);
            Route::get('{kind}/{id}', [AdminController::class, 'show'])->whereNumber('id');
            Route::patch('{kind}/{id}', [AdminController::class, 'update'])->whereNumber('id');
            Route::delete('{kind}/{id}', [AdminController::class, 'destroy'])->whereNumber('id');
        });
    });
});
