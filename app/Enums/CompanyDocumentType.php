<?php

namespace App\Enums;

enum CompanyDocumentType: string
{
    case COMPANY_REGISTRATION = 'company_registration';
    case BUSINESS_LICENSE = 'business_license';
    case TRANSPORT_LICENSE = 'transport_license';
    case TAX_CERTIFICATE = 'tax_certificate';
    case SIGNATORY_ID = 'signatory_id';
    case AUTHORIZATION_LETTER = 'authorization_letter';
    case BANK_PROOF = 'bank_proof';
}
