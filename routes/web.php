<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MarketplaceController;
use App\Models\Booking;
use App\Models\Car;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;


Route::view('/smart-finder', 'public.finder');
Route::get('/evidence/{image}/preview', [\App\Http\Controllers\PassportController::class, 'preview'])->middleware(['auth', 'active', 'verified'])->name('evidence.preview');
Route::get('/evidence/{image}/download', [\App\Http\Controllers\PassportController::class, 'download'])->middleware(['auth', 'active', 'verified'])->name('evidence.download');
Route::get('/company/cars/{car}/edit', function (Car $car) {
    Gate::authorize('manage', $car);

    return view('company.cars.create', compact('car'));
})->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/admin/payments', 'admin.payments')->middleware(['auth', 'active', 'verified', 'role:admin']);
Route::get('/bookings/{booking}/passport', function (Booking $booking) {
    Gate::authorize('manage', $booking);

    return view('customer.passport', ['booking' => $booking->load('inspections.images', 'car.company', 'review')]);
})->middleware(['auth', 'active', 'verified']);
Route::view('/payments/success', 'customer.payment-result')->middleware(['auth', 'active', 'verified', 'role:customer']);
Route::view('/payments/cancel', 'customer.payment-result')->middleware(['auth', 'active', 'verified', 'role:customer']);

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');
Route::post('/company/register', [AuthController::class, 'register'])->name('company.register.store')->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
Route::get('/email/verify', function (Request $request) {
    return $request->user()->hasVerifiedEmail() ? redirect('/') : view('auth.verify-email');
})->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    $destination = match ($request->user()->role->value) {
        'admin' => '/admin/dashboard',
        'company' => '/company/pending-approval',
        default => '/customer/bookings',
    };

    return redirect($destination)->with('status', 'email-verified');
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return back()->with('status', 'email-already-verified');
    }

    $request->user()->sendEmailVerificationNotification();

    return back()->with('status', 'verification-link-sent');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');
Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:login');
Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:login');
Route::view('/forgot-password', 'auth.forgot');
Route::view('/reset-password/{token}', 'auth.reset')->name('password.reset');
Route::get('/', [MarketplaceController::class, 'home'])->name('home');
Route::get('/cars', [MarketplaceController::class, 'index'])->name('cars.index');
Route::get('/cars/details', [MarketplaceController::class, 'show'])->name('cars.show');
Route::get('/cars/{car}/quote', [MarketplaceController::class, 'rentalQuote'])->middleware('throttle:api')->whereNumber('car');
Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1');
Route::view('/faq', 'public.faq')->name('faq');
Route::view('/for-companies', 'public.for-companies')->name('for-companies');
Route::view('/terms', 'public.terms')->name('terms');
Route::view('/privacy', 'public.privacy')->name('privacy');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::get('/booking', [MarketplaceController::class, 'booking'])->name('booking')->middleware(['auth', 'active', 'verified', 'role:customer']);
Route::post('/booking', [\App\Http\Controllers\RentalController::class, 'storeWeb'])->name('booking.store')->middleware(['auth', 'active', 'verified', 'role:customer', 'throttle:api']);
Route::get('/customer/bookings', [\App\Http\Controllers\RentalController::class, 'customerPage'])->name('customer.bookings')->middleware(['auth', 'active', 'verified', 'role:customer']);
Route::view('/customer/profile', 'customer.profile')->name('customer.profile')->middleware(['auth', 'active', 'verified', 'role:customer']);
Route::view('/company/register', 'auth.register-company')->name('company.register');
Route::view('/company/pending-approval', 'auth.pending-approval')->name('company.pending')->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/company/dashboard', 'company.dashboard')->name('company.dashboard')->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/company/cars', 'company.cars.index')->name('company.cars')->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/company/cars/create', 'company.cars.create')->name('company.cars.create')->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/company/bookings', 'company.bookings.index')->name('company.bookings')->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/company/earnings', 'company.earnings')->name('company.earnings')->middleware(['auth', 'active', 'verified', 'role:company']);
Route::view('/admin/login', 'auth.admin-login')->name('admin.login');
Route::view('/admin/dashboard', 'admin.dashboard')->name('admin.dashboard')->middleware(['auth', 'active', 'verified', 'role:admin']);
Route::view('/admin/companies/approvals', 'admin.companies.approvals')->name('admin.approvals')->middleware(['auth', 'active', 'verified', 'role:admin']);
Route::view('/admin/companies', 'admin.companies.index')->name('admin.companies')->middleware(['auth', 'active', 'verified', 'role:admin']);
Route::view('/admin/cars', 'admin.cars.index')->name('admin.cars')->middleware(['auth', 'active', 'verified', 'role:admin']);
Route::view('/admin/users', 'admin.users.index')->name('admin.users')->middleware(['auth', 'active', 'verified', 'role:admin']);
Route::view('/admin/bookings', 'admin.bookings.index')->name('admin.bookings')->middleware(['auth', 'active', 'verified', 'role:admin']);
