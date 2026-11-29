<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingInspection;
use App\Models\InspectionImage;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PassportController extends Controller
{
    public function save(Request $request, Booking $booking)
    {
        Gate::authorize('manage', $booking);
        abort_unless($request->user()->id === $booking->car->company->owner_id, 403);
        $data = $request->validate(['type' => 'required|in:pickup,return', 'odometer_km' => 'required|integer|min:0', 'fuel_level' => 'required|integer|between:0,100', 'condition_notes' => 'nullable|string|max:10000', 'damage_description' => 'nullable|string|max:10000']);

        return DB::transaction(function () use ($request, $booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            abort_unless(in_array($booking->status->value, $data['type'] === 'pickup' ? ['confirmed', 'active'] : ['active', 'completed']), 422, 'Inspection is not available at this stage.');
            $inspection = $booking->inspections()->where('type', $data['type'])->lockForUpdate()->first() ?? new BookingInspection;
            abort_if($inspection->customer_confirmed_at || $inspection->company_confirmed_at || $inspection->status?->value === 'disputed', 422, 'Confirmed or disputed evidence cannot be edited.');
            $inspection->forceFill($data + ['booking_id' => $booking->id, 'created_by' => $request->user()->id, 'inspected_at' => now(), 'status' => 'submitted', 'customer_confirmed_at' => null, 'company_confirmed_at' => null]);
            $inspection->save();

            return response()->json(['data' => $inspection]);
        });
    }

    public function image(Request $request, BookingInspection $inspection)
    {
        Gate::authorize('manage', $inspection->booking);
        abort_unless($inspection->booking->car->company->owner_id === $request->user()->id, 403);
        $request->validate(['image' => 'required|image|mimes:jpeg,jpg,png,webp|max:8192', 'angle' => 'required|in:front,rear,left,right,interior,damage']);
        $file = $request->file('image');
        $hash = hash_file('sha256', $file->getRealPath());
        $path = $file->store('evidence', 'local');
        abort_unless($path, 500);
        try {
            return DB::transaction(function () use ($inspection, $request, $path, $hash) {
                $inspection = BookingInspection::lockForUpdate()->findOrFail($inspection->id);
                abort_if($inspection->customer_confirmed_at || $inspection->company_confirmed_at || $inspection->status->value === 'disputed', 422, 'Confirmed or disputed evidence is immutable.');
                $image = new InspectionImage;
                $image->forceFill(['inspection_id' => $inspection->id, 'path' => $path, 'angle' => $request->input('angle'), 'file_hash' => $hash, 'uploaded_at' => now()]);
                $image->save();

                return response()->json(['data' => $image], 201);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    public function confirm(Request $request, BookingInspection $inspection)
    {
        Gate::authorize('manage', $inspection->booking);
        $data = $request->validate(['action' => 'required|in:confirm,dispute']);

        return DB::transaction(function () use ($request, $inspection, $data) {
            $inspection = BookingInspection::lockForUpdate()->findOrFail($inspection->id);
            $user = $request->user();
            abort_unless($user->id === $inspection->booking->user_id || $user->id === $inspection->booking->car->company->owner_id, 403);
            abort_if($inspection->status->value === 'disputed', 422, 'Admin review is required.');
            if ($data['action'] === 'dispute') {
                $inspection->status = 'disputed';
            } else {
                abort_unless($inspection->images()->exists(), 422, 'At least one evidence image is required.');
                $field = $user->id === $inspection->booking->user_id ? 'customer_confirmed_at' : 'company_confirmed_at';
                $inspection->$field ??= now();
                if ($inspection->customer_confirmed_at && $inspection->company_confirmed_at) {
                    $inspection->status = 'confirmed';
                }
            }$inspection->save();

            return response()->json(['data' => $inspection]);
        });
    }

    public function review(Request $request, BookingInspection $inspection)
    {
        abort_unless($request->user()->role->value === 'admin', 403);
        $data = $request->validate(['review_notes' => 'required|string|max:10000']);

        return DB::transaction(function () use ($request, $inspection, $data) {
            $inspection = BookingInspection::lockForUpdate()->findOrFail($inspection->id);
            abort_unless($inspection->status->value === 'disputed' && !$inspection->reviewed_at, 422);
            $inspection->forceFill($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            $inspection->save();

            return response()->json(['data' => $inspection]);
        });
    }

    public function preview(InspectionImage $image)
    {
        Gate::authorize('manage', $image->inspection->booking);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($image->path), 404);
        $mime = $disk->mimeType($image->path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 415);

        return $disk->response($image->path, null, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function download(InspectionImage $image)
    {
        Gate::authorize('manage', $image->inspection->booking);
        abort_unless(Storage::disk('local')->exists($image->path), 404);

        return Storage::disk('local')->download($image->path, 'evidence-'.$image->id.'.'.pathinfo($image->path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function reviewBooking(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:3000']);

        return DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            abort_unless($booking->status->value === 'completed', 422, 'Only completed rentals can be reviewed.');
            abort_if($booking->review()->exists(), 422, 'This booking already has a review.');
            $review = new Review($data);
            $review->booking_id = $booking->id;
            $review->save();

            return response()->json(['data' => $review], 201);
        });
    }
}
