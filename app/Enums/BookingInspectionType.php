<?php

namespace App\Enums;

enum BookingInspectionType: string
{
    case PICKUP = 'pickup';
    case RETURN = 'return';
}
