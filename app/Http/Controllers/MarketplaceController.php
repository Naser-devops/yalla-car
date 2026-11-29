<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\RentalPeriod;
use App\Models\Feature;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class MarketplaceController extends Controller
{
    public function home()
    {
        $availability = app(AvailabilityService::class);
        $cars = Car::with('company.owner', 'company.documents', 'company.agreements', 'documents', 'images')->where('status', 'active')->where('verification_status', 'verified')->get()->filter(fn ($car) => $availability->eligible($car, now()->addDays(2)))->take(3);

        return view('public.home', compact('cars'));
    }

    public function index(Request $request)
    {
        $data = $request->validate(['city' => 'nullable|string|max:100', 'brand' => 'nullable|string|max:100', 'type' => 'nullable|in:economy,family,suv,luxury', 'transmission' => 'nullable|in:automatic,manual', 'fuel_type' => 'nullable|in:petrol,diesel,hybrid,electric', 'seats' => 'nullable|integer|min:1|max:50', 'max_price' => 'nullable|numeric|min:0', 'sort' => 'nullable|in:price-asc,price-desc,recommended', 'features' => 'nullable|array|max:20', 'features.*' => 'integer', 'page' => 'nullable|integer|min:1']);
        [$start, $end] = RentalPeriod::fromSearch($request);
        $query = Car::with('company.owner', 'company.documents', 'company.agreements', 'documents', 'bookings', 'unavailabilities', 'features', 'images')->where('status', 'active')->where('verification_status', 'verified');
        foreach (['city' => 'pickup_city', 'brand' => 'brand', 'type' => 'category', 'transmission' => 'transmission', 'fuel_type' => 'fuel_type'] as $input => $column) {
            if ($data[$input] ?? null) {
                $query->where($column, $data[$input]);
            }
        }
        if ($data['seats'] ?? null) {
            $query->where('seats', '>=', $data['seats']);
        }if ($data['max_price'] ?? null) {
            $query->where('daily_price', '<=', $data['max_price']);
        }
        foreach ($data['features'] ?? [] as $feature) {
            $query->whereHas('features', fn ($q) => $q->where('features.id', $feature));
        }
        $query->orderBy('daily_price', ($data['sort'] ?? '') === 'price-desc' ? 'desc' : 'asc')->orderBy('id');
        $availability = app(AvailabilityService::class);
        $cars = $query->get()->filter(fn ($car) => $availability->eligible($car, $end) && $availability->free($car, $start, $end))->values();
        if ($request->boolean('smart')) {
            $purpose = $request->input('purpose');
            $cars = $cars->map(function ($car) use ($data, $purpose) {
                $score = 50;
                $reasons = ['Available for your dates', 'Verified company and vehicle'];
                if (isset($data['max_price'])) {
                    $score += 20;
                    $reasons[] = 'Within your daily budget';
                }if (isset($data['seats'])) {
                    $score += 20;
                    $reasons[] = 'Enough seats for your group';
                }if (($purpose === 'family' && $car->category->value === 'family') || ($purpose === 'city' && $car->category->value === 'economy') || ($purpose === 'business' && $car->category->value === 'luxury')) {
                    $score += 10;
                    $reasons[] = 'Category matches your trip purpose';
                }$car->setAttribute('recommendation_score', $score);
                $car->setAttribute('recommendation_reasons', $reasons);

                return $car;
            })->sortByDesc('recommendation_score')->values();
        }
        $page = (int) ($data['page'] ?? 1);
        $paginator = new LengthAwarePaginator($cars->forPage($page, 12)->values(), $cars->count(), 12, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('public.search', ['cars' => $paginator, 'features' => Feature::where('is_active', true)->get(), 'start' => $start, 'end' => $end]);
    }

    public function show(Request $request)
    {
        $car = Car::with('company', 'images', 'features')->findOrFail($request->integer('car'));
        [$start, $end] = RentalPeriod::fromSearch($request);
        $availability = app(AvailabilityService::class);
        abort_unless($availability->eligible($car, $end), 404);
        $available = $availability->free($car, $start, $end);
        $quote = app(BookingService::class)->price($car, $start, $end);
        $reviews = $car->bookings()->where('status', 'completed')->whereHas('review', fn ($q) => $q->where('status', 'published'))->with('review')->latest('id')->limit(20)->get();

        return view('public.car-details', compact('car', 'start', 'end', 'available', 'quote', 'reviews'));
    }

    public function booking(Request $request)
    {
        $car = Car::with('company', 'images')->findOrFail($request->integer('car'));
        [$start, $end] = RentalPeriod::fromSearch($request);
        if (! app(AvailabilityService::class)->eligible($car, $end) || ! app(AvailabilityService::class)->free($car, $start, $end)) {
            return redirect()->route('cars.index')->with('notice', 'car-unavailable');
        }
        $quote = app(BookingService::class)->price($car, $start, $end);

        return view('customer.booking', compact('car', 'start', 'end', 'quote'));
    }

    public function rentalQuote(Request $request, Car $car)
    {
        [$start, $end] = RentalPeriod::fromSearch($request);
        app(AvailabilityService::class)->assert($car, $start, $end);

        return response()->json(app(BookingService::class)->price($car, $start, $end));
    }
}
