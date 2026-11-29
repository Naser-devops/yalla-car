<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecordResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RentalController extends Controller
{
    public function customerPage(Request $request)
    {
        $bookings = Booking::with('car')->where('user_id', $request->user()->id)->latest('id')->paginate(15);

        return view('customer.my-bookings', compact('bookings'));
    }

    public function index(Request $request)
    {
        $query = Booking::with('car.company', 'payments.refunds', 'histories', 'review', 'inspections.images');
        $user = $request->user();
        if ($user->role->value === 'customer') {
            $query->where('user_id', $user->id);
        } elseif ($user->role->value === 'company') {
            $query->whereHas('car.company', fn ($q) => $q->where('owner_id', $user->id));
        }

        return RecordResource::collection($query->latest()->paginate(15));
    }

    public function store(Request $request, BookingService $service)
    {
        abort_unless($request->user()->role->value === 'customer', 403);
        $data = $this->validatedBooking($request);

        return (new RecordResource($service->create($request->user(), $data)))->response()->setStatusCode(201);
    }

    public function storeWeb(Request $request, BookingService $service)
    {
        abort_unless($request->user()->role->value === 'customer', 403);
        $period = $request->validate([
            'start_at' => 'required|date_format:Y-m-d\\TH:i',
            'end_at' => 'required|date_format:Y-m-d\\TH:i|after:start_at',
            'accepted_total' => 'required|decimal:0,3|gt:0',
        ]);
        // HTML datetime-local values represent Amman wall time; normalize on the server.
        $request->merge([
            'start_at' => \App\Services\RentalPeriod::parse($period['start_at'])->format('Y-m-d\\TH:i:sP'),
            'end_at' => \App\Services\RentalPeriod::parse($period['end_at'])->format('Y-m-d\\TH:i:sP'),
        ]);
        $booking = $service->create($request->user(), $this->validatedBooking($request));
        $request->session()->flash('notice', 'booking-created');
        $request->session()->flash('booking_reference', $booking->booking_reference);
        $destination = route('customer.bookings', [], false);

        return $request->expectsJson()
            ? response()->json(['redirect' => $destination], 201)
            : redirect()->to($destination, 303);
    }

    private function validatedBooking(Request $request): array
    {
        return $request->validate(['car_id' => 'required|integer|exists:cars,id', 'start_at' => 'required|date_format:Y-m-d\TH:i:sP', 'end_at' => 'required|date_format:Y-m-d\TH:i:sP|after:start_at', 'driver_name' => 'required|string|max:150', 'driver_phone' => 'required|string|max:25', 'driver_license_number' => 'required|string|max:100', 'terms' => 'accepted', 'accepted_total' => 'nullable|decimal:0,3|gt:0', 'total_price' => 'prohibited', 'commission_rate' => 'prohibited']);
    }

    public function transition(Request $request, Booking $booking, BookingService $service)
    {
        Gate::authorize('manage', $booking);
        $data = $request->validate(['status' => 'required|in:awaiting_payment,rejected,cancelled,active,completed,no_show', 'reason' => 'nullable|string|max:2000']);

        return new RecordResource($service->transition($booking, $data['status'], $request->user(), $data['reason'] ?? null));
    }
}
