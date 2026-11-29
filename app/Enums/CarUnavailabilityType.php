<?php

namespace App\Enums;

enum CarUnavailabilityType: string
{
    case MAINTENANCE = 'maintenance';
    case MANUAL_BLOCK = 'manual_block';
    case EXTERNAL_BOOKING = 'external_booking';
}
