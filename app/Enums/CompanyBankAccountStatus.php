<?php

namespace App\Enums;

enum CompanyBankAccountStatus: string
{
    case PENDING = 'pending';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
}
