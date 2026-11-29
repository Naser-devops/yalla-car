<?php

namespace App\Enums;

enum BookingInspectionStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case CONFIRMED = 'confirmed';
    case DISPUTED = 'disputed';
}
