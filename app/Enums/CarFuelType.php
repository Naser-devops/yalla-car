<?php

namespace App\Enums;

enum CarFuelType: string
{
    case PETROL = 'petrol';
    case DIESEL = 'diesel';
    case HYBRID = 'hybrid';
    case ELECTRIC = 'electric';
}
