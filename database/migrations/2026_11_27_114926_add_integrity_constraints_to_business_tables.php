<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CHECKS = [

        'company_agreements' => [
            'chk_agreement_commission' =>
                'commission_rate BETWEEN 0 AND 100',
        ],

        'cars' => [
            'chk_car_daily_price' => 'daily_price > 0',
            'chk_car_deposit' => 'deposit_amount >= 0',
            'chk_car_insurance_excess' => 'insurance_excess >= 0',
            'chk_car_mandatory_fee' => 'mandatory_fee >= 0',
            'chk_car_seats' => 'seats > 0',
        ],

        'car_images' => [
            'chk_image_position' => 'position >= 1',
        ],

        'company_documents' => [
            'chk_company_document_dates' =>
                'expires_at >= issued_at',
        ],

        'car_documents' => [
            'chk_car_document_dates' =>
                'expires_at >= issued_at',
        ],

        'car_unavailabilities' => [
            'chk_unavailability_dates' =>
                'end_at > start_at',
        ],

        'bookings' => [
            'chk_booking_dates' => 'end_at > start_at',
            'chk_booking_days' => 'rental_days > 0',
            'chk_booking_daily_price' => 'daily_price > 0',
            'chk_booking_rental_amount' => 'rental_amount >= 0',
            'chk_booking_insurance' => 'insurance_amount >= 0',
            'chk_booking_excess' => 'insurance_excess >= 0',
            'chk_booking_fees' => 'fees_amount >= 0',
            'chk_booking_deposit' => 'deposit_amount >= 0',
            'chk_booking_total' => 'total_price >= 0',
            'chk_booking_commission_rate' =>
                'commission_rate BETWEEN 0 AND 100',
            'chk_booking_commission_amount' =>
                'commission_amount >= 0',
            'chk_booking_cancellation_fee' =>
                'cancellation_fee >= 0',
        ],

        'payments' => [
            'chk_payment_amount' => 'amount > 0',
        ],

        'refunds' => [
            'chk_refund_amount' => 'amount > 0',
        ],

        'reviews' => [
            'chk_review_rating' => 'rating BETWEEN 1 AND 5',
        ],

        'booking_inspections' => [
            'chk_inspection_fuel' => 'fuel_level BETWEEN 0 AND 100',
        ],

    ];

    public function up(): void
    {
        foreach (self::CHECKS as $table => $constraints) {
            foreach ($constraints as $name => $condition) {
                DB::statement(
                    "ALTER TABLE `$table`
                     ADD CONSTRAINT `$name`
                     CHECK ($condition)"
                );
            }
        }
    }

    public function down(): void
    {
        $version = DB::selectOne('SELECT VERSION() AS version')->version;
        $drop = str_contains(strtolower($version), 'mariadb') ? 'DROP CONSTRAINT' : 'DROP CHECK';
        foreach (self::CHECKS as $table => $constraints) {
            foreach ($constraints as $name => $condition) {
                DB::statement(
                    "ALTER TABLE `$table`
                     $drop `$name`"
                );
            }
        }
    }
};
