<?php

namespace App\Http\Resources;

use App\Models\{Booking, BookingInspection, BookingStatusHistory, Car, Company, InspectionImage, Payment, Refund, Review, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class RecordResource extends JsonResource
{
    private const FIELDS = [
        User::class => 'id name email phone role status email_verified_at created_at updated_at',
        Company::class => 'id owner_id name registration_number founded_year declared_fleet_size email phone city address description status approved_at rejection_reason suspended_at offered_agreement_version offered_commission_rate created_at updated_at',
        Car::class => 'id company_id brand model year registration_number category transmission fuel_type seats daily_price deposit_amount insurance_description insurance_excess mandatory_fee mileage_limit fuel_policy cancellation_policy pickup_city pickup_location description status verification_status created_at updated_at',
        Booking::class => 'id booking_reference user_id car_id driver_name driver_email driver_phone pickup_city pickup_location start_at end_at rental_days turnover_minutes daily_price rental_amount insurance_amount insurance_excess fees_amount deposit_amount total_price commission_rate commission_amount currency status approved_at confirmed_at rejected_at rejection_reason expires_at cancelled_at cancellation_reason cancellation_fee picked_up_at returned_at terms_version terms_accepted_at rental_terms_snapshot created_at updated_at',
        Payment::class => 'id booking_id payment_reference provider payment_method amount currency status charge_currency charge_amount_minor paid_at failed_at failure_code created_at updated_at',
        Refund::class => 'id payment_id refund_reference amount charge_amount_minor reason status initiated_at processed_at created_at updated_at',
        BookingStatusHistory::class => 'id from_status to_status reason created_at',
        Review::class => 'id booking_id rating comment status created_at',
        BookingInspection::class => 'id booking_id type odometer_km fuel_level condition_notes damage_description status inspected_at customer_confirmed_at company_confirmed_at reviewed_at review_notes',
        InspectionImage::class => 'id angle file_hash captured_at uploaded_at',
    ];

    public function toArray($request): array
    {
        return $this->serialize($this->resource, $request->user()?->role?->value);
    }

    private function serialize(Model $model, ?string $role, bool $nested = false): array
    {
        $fields = explode(' ', self::FIELDS[$model::class] ?? 'id');
        if ($nested && $model instanceof Company) {
            $fields = ['id', 'name', 'city', 'status'];
        }
        if ($nested && $model instanceof Car) {
            $fields = ['id', 'brand', 'model', 'year', 'status', 'pickup_location'];
        }
        if ($role === 'customer' && $model instanceof Booking) {
            $fields = array_diff($fields, ['commission_rate', 'commission_amount']);
        }
        $data = Arr::only($model->attributesToArray(), $fields);
        $relations = match ($model::class) {
            Booking::class => ['car', 'payments', 'histories', 'review', 'inspections'],
            Car::class => ['company'],
            Payment::class => ['refunds'],
            BookingInspection::class => ['images'],
            default => [],
        };
        foreach ($relations as $relation) {
            if (! $model->relationLoaded($relation)) continue;
            $value = $model->getRelation($relation);
            $data[$relation] = $value instanceof Collection
                ? $value->map(fn (Model $item) => $this->serialize($item, $role, true))->values()->all()
                : ($value instanceof Model ? $this->serialize($value, $role, true) : null);
        }

        return $data;
    }
}
