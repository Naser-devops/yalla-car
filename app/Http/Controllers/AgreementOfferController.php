<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AgreementOfferController extends Controller
{
    public function update(Request $request, Company $company)
    {
        $data = $request->validate(['commission_rate' => 'required|decimal:0,2|between:0,100']);

        return DB::transaction(function () use ($request, $company, $data) {
            $company = Company::lockForUpdate()->findOrFail($company->id);
            $company->offered_commission_rate = $data['commission_rate'];
            $company->offered_agreement_version = 'offer-'.Str::ulid();
            $company->save();
            app(ActivityLogService::class)->record('agreement.offered', $company, $request->user()->id);

            return response()->json(['data' => $company]);
        });
    }
}
