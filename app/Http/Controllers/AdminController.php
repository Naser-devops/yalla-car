<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminRecordRequest;
use App\Http\Resources\RecordResource;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdminController extends Controller
{
    private function model(string $kind): string
    {
        return match ($kind) {
            'users' => User::class,'companies' => Company::class,'cars' => Car::class,'bookings' => Booking::class,'payments' => Payment::class,default => abort(404)
        };
    }

    public function index(Request $request, string $kind)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100', 'status' => 'nullable|string|max:30', 'sort' => 'nullable|in:id,created_at', 'direction' => 'nullable|in:asc,desc', 'per_page' => 'nullable|integer|min:1|max:100']);
        $query = $this->model($kind)::query();
        if ($term = $data['search'] ?? null) {
            $field = match ($kind) {
                'cars' => 'brand','bookings' => 'booking_reference','payments' => 'payment_reference',default => 'name'
            };
            $query->where($field, 'like', '%'.$term.'%');
        }
        if ($data['status'] ?? null) {
            $query->where('status', $data['status']);
        }

        return RecordResource::collection($query->orderBy($data['sort'] ?? 'id', $data['direction'] ?? 'desc')->paginate($data['per_page'] ?? 15));
    }

    public function show(string $kind, int $id)
    {
        return new RecordResource($this->model($kind)::findOrFail($id));
    }

    public function store(AdminRecordRequest $request, string $kind)
    {
        abort_unless(in_array($kind, ['users', 'companies', 'cars']), 405);

        return $this->save($request, $kind);
    }

    public function update(AdminRecordRequest $request, string $kind, int $id)
    {
        abort_unless(in_array($kind, ['users', 'companies', 'cars']), 405);

        return $this->save($request, $kind, $id);
    }

    private function save(AdminRecordRequest $request, string $kind, ?int $id = null)
    {
        $record = DB::transaction(function () use ($request, $kind, $id) {
            $class = $this->model($kind);
            $record = $id ? $class::lockForUpdate()->findOrFail($id) : new $class;
            $previousCompanyStatus = $kind === 'companies' && $record->exists ? $record->status->value : null;
            if ($id) {
                Gate::authorize('manage', $record);
            }
            $data = $request->validated();
            $createdUser = $kind === 'users' && ! $id;
            $userEmailChanged = $kind === 'users' && $id && isset($data['email']) && $data['email'] !== $record->email;
            if ($userEmailChanged) {
                $record->email_verified_at = null;
            }
            if ($kind === 'users' && $id === $request->user()->id && ($data['status'] ?? 'active') !== 'active') {
                abort(422, 'You cannot deactivate your own account.');
            }
            if ($kind === 'users' && $record->role?->value === 'admin' && $record->id !== $request->user()->id) {
                abort(403, 'Administrator accounts are not managed here.');
            }
            $record->forceFill($data);
            if ($kind === 'users' && ! $id) {
                $record->role = 'customer';
            }
            $verification = app(VerificationService::class);
            if ($kind === 'companies' && ($data['status'] ?? null) === 'approved') {
                $verification->require($id && $verification->company($record));
                $record->approved_by = $request->user()->id;
                $record->approved_at = now();
                $record->rejection_reason = null;
            }
            if ($kind === 'cars' && $id && $record->isDirty(['brand', 'model', 'year', 'registration_number'])) {
                $record->verification_status = 'pending';
                abort_if($record->bookings()->whereIn('status', ['pending', 'awaiting_payment', 'confirmed', 'active'])->exists(), 422, 'Resolve existing rentals before changing vehicle identity.');
                $record->documents()->whereNull('superseded_at')->update(['superseded_at' => now()]);
            } elseif ($kind === 'cars' && ($data['verification_status'] ?? null) === 'verified') {
                $verification->require($id && $verification->car($record));
            }
            $record->save();
            if ($kind === 'users' && $record->status->value !== 'active') {
                $record->tokens()->delete();
                DB::table('sessions')->where('user_id', $record->id)->delete();
            }
            if ($createdUser || $userEmailChanged) {
                DB::afterCommit(fn () => $record->sendEmailVerificationNotification());
            }
            $action = match (true) {
                $kind === 'companies' && $previousCompanyStatus !== 'approved' && $record->status->value === 'approved' => 'company.approved',
                $kind === 'companies' && $previousCompanyStatus !== 'rejected' && $record->status->value === 'rejected' => 'company.rejected',
                default => $id ? 'admin.updated' : 'admin.created',
            };
            app(ActivityLogService::class)->record($action, $record, $request->user()->id);

            return $record->refresh();
        });

        return (new RecordResource($record))->response()->setStatusCode($id ? 200 : 201);
    }

    public function destroy(Request $request, string $kind, int $id)
    {
        abort_unless(in_array($kind, ['users', 'companies', 'cars']), 405);
        DB::transaction(function () use ($request, $kind, $id) {
            $record = $this->model($kind)::lockForUpdate()->findOrFail($id);
            Gate::authorize('manage', $record);
            if ($record instanceof User) {
                abort_if($record->role->value === 'admin', 403);
                $record->status = 'inactive';
                $record->tokens()->delete();
                DB::table('sessions')->where('user_id', $record->id)->delete();
            } elseif ($record instanceof Company) {
                $record->status = 'archived';
            } else {
                $record->status = 'inactive';
            }
            $record->save();
            // Keep live rental records accessible until operations have settled.
            if ($record instanceof Company) {
                $live = Booking::whereHas('car', fn ($q) => $q->where('company_id', $record->id))->whereIn('status', ['pending', 'awaiting_payment', 'confirmed', 'active'])->exists();
            } elseif ($record instanceof Car) {
                $live = $record->bookings()->whereIn('status', ['pending', 'awaiting_payment', 'confirmed', 'active'])->exists();
            } else {
                $live = $record->bookings()->whereIn('status', ['pending', 'awaiting_payment', 'confirmed', 'active'])->exists();
                $live = $live || $record->company()->exists();
                abort_if($live, 422, 'Resolve current rentals or company ownership before archiving this account.');
            }
            if (! $live && ! ($record instanceof Company)) {
                $record->delete();
            }
            app(ActivityLogService::class)->record('admin.archived', $record, $request->user()->id);
        });

        return response()->noContent();
    }

    public function dashboard()
    {
        return response()->json(['counts' => ['companies' => Company::count(), 'cars' => Car::count(), 'bookings' => Booking::count(), 'customers' => User::where('role', 'customer')->count()], 'paid_jod' => Payment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])->sum('amount'), 'recent_bookings' => Booking::latest()->limit(8)->get(), 'activities' => ActivityLog::latest('id')->limit(15)->get()]);
    }
}
