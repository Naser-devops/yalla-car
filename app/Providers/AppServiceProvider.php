<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\BookingInspection;
use App\Models\Car;
use App\Models\CarDocument;
use App\Models\Company;
use App\Models\CompanyAgreement;
use App\Models\CompanyBankAccount;
use App\Models\CompanyDocument;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Review;
use App\Models\User;
use App\Policies\RecordPolicy;
use App\Services\StripePaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            abort_unless(config('payments.gateway') === 'stripe', 503, 'Unsupported payment gateway configuration.');
            return $app->make(StripePaymentGateway::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class, 'company' => Company::class, 'car' => Car::class,
            'booking' => Booking::class, 'payment' => Payment::class, 'refund' => Refund::class,
            'company_document' => CompanyDocument::class, 'car_document' => CarDocument::class,
            'agreement' => CompanyAgreement::class, 'bank_account' => CompanyBankAccount::class,
            'inspection' => BookingInspection::class, 'review' => Review::class,
        ]);
        foreach ([User::class, Company::class, Car::class, Booking::class] as $model) {
            Gate::policy($model, RecordPolicy::class);
        }
        RateLimiter::for('login', fn ($request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('api', fn ($request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}
