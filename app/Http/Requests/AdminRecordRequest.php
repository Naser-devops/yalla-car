<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role->value === 'admin';
    }

    public function rules(): array
    {
        $kind = $this->route('kind');
        $id = $this->route('id');
        $required = $this->isMethod('post') ? 'required' : 'sometimes';
        $rules = match ($kind) {
            'users' => ['name' => "$required|string|max:150", 'email' => [$required, 'email', 'max:255', Rule::unique('users')->ignore($id)], 'phone' => "$required|string|max:25", 'password' => [$required, 'string', 'min:10'], 'status' => 'sometimes|in:active,inactive,suspended', 'role' => 'prohibited'],
            'companies' => ['name' => "$required|string|max:200", 'registration_number' => [$required, 'string', 'max:100', Rule::unique('companies')->ignore($id)], 'owner_id' => [$required, 'integer', Rule::exists('users', 'id')->where('role', 'company')->where('status', 'active')->whereNull('deleted_at'), Rule::unique('companies')->ignore($id)], 'founded_year' => "$required|integer|min:1900|max:".date('Y'), 'declared_fleet_size' => "$required|integer|min:1", 'email' => "$required|email|max:255", 'phone' => "$required|string|max:25", 'city' => "$required|string|max:100", 'address' => "$required|string|max:255", 'description' => 'nullable|string|max:10000', 'status' => 'sometimes|in:pending,approved,rejected,suspended,archived', 'rejection_reason' => 'required_if:status,rejected|nullable|string|max:2000'],
            'cars' => ['company_id' => [$required, 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')], 'brand' => "$required|string|max:100", 'model' => "$required|string|max:100", 'year' => "$required|integer|min:1980|max:".(date('Y') + 1), 'registration_number' => [$required, 'string', 'max:50', Rule::unique('cars')->ignore($id)], 'category' => "$required|in:economy,family,suv,luxury", 'transmission' => "$required|in:automatic,manual", 'fuel_type' => "$required|in:petrol,diesel,hybrid,electric", 'seats' => "$required|integer|min:1|max:50", 'daily_price' => "$required|decimal:0,3|gt:0|max:9999999", 'deposit_amount' => "$required|decimal:0,3|min:0|max:9999999", 'insurance_description' => "$required|string|max:10000", 'insurance_excess' => "$required|decimal:0,3|min:0|max:9999999", 'mandatory_fee' => "$required|decimal:0,3|min:0|max:9999999", 'fuel_policy' => "$required|string|max:100", 'pickup_city' => "$required|string|max:100", 'pickup_location' => "$required|string|max:255", 'description' => 'nullable|string|max:10000', 'mileage_limit' => 'nullable|integer|min:0', 'cancellation_policy' => 'nullable|string|max:10000', 'status' => 'sometimes|in:active,inactive,maintenance', 'verification_status' => 'sometimes|in:pending,verified,rejected'],
            default => []
        };
        if ($id && $kind === 'users') {
            $rules['password'] = 'sometimes|string|min:10';
        }
        if ($id && $kind === 'companies') {
            $rules['owner_id'] = 'prohibited';
        }
        if ($id && $kind === 'cars') {
            $rules['company_id'] = 'prohibited';
        }

        return $rules;
    }
}
