<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CompanyAgreement;
use App\Models\CompanyBankAccount;
use App\Services\ActivityLogService;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CompanyWorkspaceController extends Controller
{
    public function profile(Request $request)
    {
        return response()->json(['data' => $request->user()->company()->with('bankAccount', 'agreements', 'cars')->firstOrFail()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => 'sometimes|string|max:200', 'email' => 'sometimes|email|max:255', 'phone' => 'sometimes|string|max:25', 'city' => 'sometimes|string|max:100', 'address' => 'sometimes|string|max:255', 'description' => 'nullable|string|max:10000']);
        $company = $request->user()->company;
        $company->fill($data)->save();

        return response()->json(['data' => $company]);
    }

    public function agreement(Request $request)
    {
        $request->validate(['accepted' => 'accepted', 'offer_version' => 'required|string|max:50']);
        $company = $request->user()->company;

        return DB::transaction(function () use ($company, $request) {
            $company = $company->newQuery()->lockForUpdate()->findOrFail($company->id);
            abort_unless($company->status->value === 'approved', 422, 'Company approval is required.');
            $version = $company->offered_agreement_version;
            abort_unless($request->input('offer_version') === $version, 422, 'The agreement offer changed. Reload and review it before accepting.');
            $existing = $company->agreements()->where('agreement_version', $version)->first();
            if ($existing) {
                return response()->json(['data' => $existing]);
            }
            $text = 'YALLA CAR agreement '.$version.'. Commission: '.$company->offered_commission_rate.' percent of rental amount.';
            $path = 'agreements/'.$company->id.'-'.$version.'.txt';
            abort_unless(Storage::disk('local')->put($path, $text), 500, 'Unable to store agreement evidence.');
            $company->agreements()->whereNull('superseded_at')->update(['superseded_at' => now()]);
            $agreement = new CompanyAgreement;
            $agreement->forceFill(['company_id' => $company->id, 'accepted_by' => $request->user()->id, 'agreement_version' => $version, 'commission_rate' => $company->offered_commission_rate, 'document_path' => $path, 'document_hash' => hash('sha256', $text), 'accepted_at' => now()]);
            $agreement->save();
            app(ActivityLogService::class)->record('agreement.accepted', $agreement, $request->user()->id);

            return response()->json(['data' => $agreement], 201);
        });
    }

    public function bank(Request $request)
    {
        $data = $request->validate(['bank_name' => 'required|string|max:150', 'account_holder_name' => 'required|string|max:200', 'iban' => 'required|regex:/^JO[0-9]{2}[A-Z]{4}[0-9]{22}$/']);
        $iban = $data['iban'];
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $digits = '';
        foreach (str_split($rearranged) as $c) {
            $digits .= ctype_alpha($c) ? ord($c) - 55 : $c;
        }$mod = 0;
        foreach (str_split($digits) as $c) {
            $mod = ($mod * 10 + (int) $c) % 97;
        }abort_unless($mod === 1, 422, 'Invalid IBAN checksum.');

        return DB::transaction(function () use ($request, $data, $iban) {
            $company = $request->user()->company()->lockForUpdate()->firstOrFail();
            $bank = $company->bankAccount ?? new CompanyBankAccount;
            $bank->forceFill($data + ['company_id' => $company->id, 'iban_last_four' => substr($iban, -4), 'status' => 'pending', 'verified_by' => null, 'verified_at' => null]);
            $bank->save();

            return response()->json(['data' => $bank]);
        });
    }

    public function cars(Request $request)
    {
        return response()->json(['data' => $request->user()->company->cars()->with('features', 'images')->get()]);
    }

    public function saveCar(Request $request, ?Car $car = null)
    {
        if ($car) {
            Gate::authorize('manage', $car);
        }
        $required = $car ? 'sometimes' : 'required';
        $rules = ['brand' => "$required|string|max:100", 'model' => "$required|string|max:100", 'year' => "$required|integer|min:1980|max:".(date('Y') + 1), 'registration_number' => [$required, 'string', 'max:50', Rule::unique('cars')->ignore($car?->id)], 'category' => "$required|in:economy,family,suv,luxury", 'transmission' => "$required|in:automatic,manual", 'fuel_type' => "$required|in:petrol,diesel,hybrid,electric", 'seats' => "$required|integer|min:1|max:50", 'fuel_policy' => "$required|string|max:100", 'pickup_city' => "$required|string|max:100", 'pickup_location' => "$required|string|max:255", 'insurance_description' => "$required|string|max:5000", 'description' => 'nullable|string|max:10000', 'mileage_limit' => 'nullable|integer|min:0', 'cancellation_policy' => 'nullable|string|max:10000', 'status' => 'sometimes|in:active,inactive,maintenance', 'company_id' => 'prohibited', 'verification_status' => 'prohibited', 'features' => 'sometimes|array|max:20', 'features.*' => 'integer|exists:features,id'];
        foreach (['daily_price', 'deposit_amount', 'insurance_excess', 'mandatory_fee'] as $field) {
            $rules[$field] = "$required|decimal:0,3|min:".($field === 'daily_price' ? '0.001' : '0').'|max:9999999';
        }
        $data = $request->validate($rules);

        return DB::transaction(function () use ($request, $car, $data) {
            $record = $car ? Car::lockForUpdate()->findOrFail($car->id) : new Car;
            $record->fill(collect($data)->except(['status', 'features'])->all());
            $company = $request->user()->company;
            abort_if(in_array($company->status->value, ['archived', 'suspended']), 403, 'Company cannot change inventory.');
            $record->company_id = $company->id;
            if (isset($data['status'])) {
                $record->status = $data['status'];
            }
            if (! $car || $record->isDirty(['brand', 'model', 'year', 'registration_number'])) {
                $record->verification_status = 'pending';
                if ($car) {
                    abort_if($record->bookings()->whereIn('status', ['pending', 'awaiting_payment', 'confirmed', 'active'])->exists(), 422, 'Resolve existing rentals before changing vehicle identity.');
                    $record->documents()->whereNull('superseded_at')->update(['superseded_at' => now()]);
                }
            }
            $record->save();
            if (isset($data['features'])) {
                $record->features()->sync($data['features']);
            }

            return response()->json(['data' => $record->refresh()], $car ? 200 : 201);
        });
    }

    public function block(Request $request, Car $car)
    {
        Gate::authorize('manage', $car);
        $data = $request->validate(['start_at' => 'required|date_format:Y-m-d\TH:i:sP', 'end_at' => 'required|date_format:Y-m-d\TH:i:sP|after:start_at', 'type' => 'required|in:maintenance,manual_block,external_booking', 'reason' => 'nullable|string|max:2000']);

        return DB::transaction(function () use ($request, $car, $data) {
            $car = Car::lockForUpdate()->findOrFail($car->id);
            $start = Carbon::parse($data['start_at'])->utc();
            $end = Carbon::parse($data['end_at'])->utc();
            abort_unless(app(AvailabilityService::class)->free($car, $start, $end), 422, 'This block conflicts with a reservation.');
            $block = $car->unavailabilities()->make();
            $block->forceFill($data);
            $block->start_at = $start;
            $block->end_at = $end;
            $block->created_by = $request->user()->id;
            $block->save();

            return response()->json(['data' => $block], 201);
        });
    }

    public function blocks(Car $car)
    {
        Gate::authorize('manage', $car);

        return response()->json(['data' => $car->unavailabilities()->orderBy('start_at')->get()]);
    }

    public function removeBlock(Request $request, Car $car, int $block)
    {
        Gate::authorize('manage', $car);
        DB::transaction(function () use ($request, $car, $block) {
            $car = Car::lockForUpdate()->findOrFail($car->id);
            $record = $car->unavailabilities()->findOrFail($block);
            app(ActivityLogService::class)->record('availability.block_removed', $car, $request->user()->id);
            $record->delete();
        });

        return response()->noContent();
    }

    public function image(Request $request, Car $car)
    {
        Gate::authorize('manage', $car);
        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192', 'position' => 'required|integer|min:1|max:30', 'alt_text' => 'nullable|string|max:255']);
        $path = $request->file('image')->store('cars', 'public');
        abort_unless($path, 500);
        try {
            return DB::transaction(function () use ($car, $request, $path) {
                $car = Car::lockForUpdate()->findOrFail($car->id);
                $image = $car->images()->where('position', $request->integer('position'))->first() ?? $car->images()->make();
                $oldPath = $image->path;
                $image->forceFill(['path' => $path, 'image_type' => 'gallery', 'position' => $request->integer('position'), 'alt_text' => $request->input('alt_text')]);
                $image->save();
                if ($oldPath && $oldPath !== $path && str_starts_with($oldPath, 'cars/')) {
                    DB::afterCommit(function () use ($oldPath) {
                        try {
                            if (! \App\Models\CarImage::where('path', $oldPath)->exists()) Storage::disk('public')->delete($oldPath);
                        } catch (\Throwable $e) { report($e); }
                    });
                }

                return response()->json(['data' => $image], 201);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }
}
