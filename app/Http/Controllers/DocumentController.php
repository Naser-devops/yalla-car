<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CarDocument;
use App\Models\Company;
use App\Models\CompanyDocument;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    private function parent(string $kind, int $id)
    {
        return match ($kind) {
            'companies' => Company::findOrFail($id),'cars' => Car::findOrFail($id),default => abort(404)
        };
    }

    private function document(string $kind, int $id)
    {
        return match ($kind) {
            'companies' => CompanyDocument::findOrFail($id),'cars' => CarDocument::findOrFail($id),default => abort(404)
        };
    }

    public function index(string $kind, int $id)
    {
        $parent = $this->parent($kind, $id);
        Gate::authorize('manage', $parent);

        return response()->json(['data' => $parent->documents()->latest()->get()]);
    }

    public function store(Request $request, string $kind, int $id)
    {
        $parent = $this->parent($kind, $id);
        Gate::authorize('manage', $parent);
        $types = $kind === 'companies' ? 'company_registration,business_license,transport_license,tax_certificate,signatory_id,authorization_letter,bank_proof' : 'vehicle_registration,insurance_policy';
        $data = $request->validate(['type' => 'required|in:'.$types, 'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:8192', 'document_number' => 'nullable|string|max:100', 'issued_at' => 'nullable|date|before_or_equal:today', 'expires_at' => ($kind === 'cars' ? 'required' : 'nullable').'|date|after_or_equal:today'.($request->filled('issued_at') ? '|after_or_equal:issued_at' : '')]);
        $file = $request->file('file');
        $path = $file->store('documents', 'local');
        abort_unless($path, 500, 'Upload failed.');
        try {
            $document = DB::transaction(function () use ($parent, $data, $path, $file, $request) {
                $parent->newQuery()->whereKey($parent->id)->lockForUpdate()->firstOrFail();
                $parent->documents()->where('type', $data['type'])->where('status', 'pending')->whereNull('superseded_at')->update(['superseded_at' => now()]);
                $doc = $parent->documents()->make();
                $doc->forceFill(collect($data)->except('file')->all() + ['file_path' => $path, 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(), 'status' => 'pending']);
                $doc->save();
                app(ActivityLogService::class)->record('document.submitted', $doc, $request->user()->id);

                return $doc;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['data' => $document], 201);
    }

    public function download(string $kind, int $id)
    {
        $doc = $this->document($kind, $id);
        Gate::authorize('manage', $kind === 'companies' ? $doc->company : $doc->car);
        abort_unless(Storage::disk('local')->exists($doc->file_path), 404);

        return Storage::disk('local')->download($doc->file_path, 'document-'.$doc->id.'.'.match ($doc->mime_type) {
            'application/pdf' => 'pdf','image/png' => 'png','text/plain' => 'txt',default => 'jpg'
        }, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function review(Request $request, string $kind, int $id)
    {
        abort_unless($request->user()->role->value === 'admin', 403);
        $data = $request->validate(['status' => 'required|in:verified,rejected', 'rejection_reason' => 'required_if:status,rejected|nullable|string|max:2000']);
        $doc = $this->document($kind, $id);

        return DB::transaction(function () use ($doc, $data, $request, $kind) {
            $parent = $kind === 'companies' ? $doc->company : $doc->car;
            $parent->newQuery()->whereKey($parent->id)->lockForUpdate()->firstOrFail();
            $doc = $doc->newQuery()->lockForUpdate()->findOrFail($doc->id);
            abort_if($doc->superseded_at || $doc->status->value !== 'pending', 422, 'Only current pending submissions may be reviewed.');
            abort_if($data['status'] === 'verified' && $doc->expires_at?->isBefore(today()), 422, 'Document has expired.');
            if ($data['status'] === 'verified') {
                $parent->documents()->where('type', $doc->type->value)->where('id', '!=', $doc->id)->whereNull('superseded_at')->where('status', 'verified')->update(['superseded_at' => now()]);
                $data['rejection_reason'] = null;
            }
            $doc->forceFill($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            $doc->save();
            app(ActivityLogService::class)->record('document.reviewed', $doc, $request->user()->id);

            return response()->json(['data' => $doc]);
        });
    }
}
