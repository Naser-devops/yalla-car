<?php

namespace App\Http\Controllers;

use App\Models\CompanyBankAccount;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankReviewController extends Controller
{
    public function index()
    {
        return response()->json(['data' => CompanyBankAccount::with('company')->latest()->get()]);
    }

    public function update(Request $request, CompanyBankAccount $bank)
    {
        $data = $request->validate(['status' => 'required|in:verified,rejected']);

        return DB::transaction(function () use ($request, $bank, $data) {
            $bank = CompanyBankAccount::lockForUpdate()->findOrFail($bank->id);
            $bank->status = $data['status'];
            $bank->verified_by = $request->user()->id;
            $bank->verified_at = $data['status'] === 'verified' ? now() : null;
            $bank->save();
            app(ActivityLogService::class)->record('bank.reviewed', $bank, $request->user()->id);

            return response()->json(['data' => $bank]);
        });
    }
}
