<?php

namespace App\Services;

use App\Models\Car;
use App\Models\Company;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function validDocuments($relation, array $types, string $through): bool
    {
        if ($relation instanceof Collection) {
            foreach ($types as $type) {
                if (! $relation->contains(fn ($document) => $document->type->value === $type && $document->status->value === 'verified' && ! $document->superseded_at && (! $document->issued_at || $document->issued_at->toDateString() <= now()->timezone('Asia/Amman')->toDateString()) && (! $document->expires_at || $document->expires_at->toDateString() >= $through))) {
                    return false;
                }
            }

            return true;
        }
        foreach ($types as $type) {
            if (! (clone $relation)->where('type', $type)->where('status', 'verified')->whereNull('superseded_at')->where(fn ($q) => $q->whereNull('issued_at')->orWhereDate('issued_at', '<=', now()->timezone('Asia/Amman')->toDateString()))->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', $through))->exists()) {
                return false;
            }
        }

        return true;
    }

    public function company(Company $company, ?string $through = null): bool
    {
        return $this->validDocuments($company->relationLoaded('documents') ? $company->documents : $company->documents(), ['company_registration', 'business_license', 'transport_license', 'signatory_id', 'bank_proof'], $through ?? now()->timezone('Asia/Amman')->toDateString());
    }

    public function car(Car $car, ?string $through = null): bool
    {
        return $this->validDocuments($car->relationLoaded('documents') ? $car->documents : $car->documents(), ['vehicle_registration', 'insurance_policy'], $through ?? now()->timezone('Asia/Amman')->toDateString());
    }

    public function require(bool $condition): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['status' => 'Required current verified documents are missing.']);
        }
    }
}
