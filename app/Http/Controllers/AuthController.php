<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data + ['status' => 'active'])) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials or inactive account.']);
        }
        $request->session()->regenerate();

        return $this->redirectResponse($request, $this->loginDestination($request));
    }

    public function register(Request $request)
    {
        $company = $request->routeIs('company.register.store');
        $rules = ['name' => 'required|string|max:150', 'email' => 'required|email|max:255|unique:users', 'phone' => 'required|string|max:25', 'password' => ['required', 'confirmed', PasswordRule::min(10)], 'role' => 'prohibited', 'status' => 'prohibited'];
        if ($company) {
            $rules += ['company_name' => 'required|string|max:200', 'registration_number' => 'required|string|max:100|unique:companies', 'founded_year' => 'required|integer|min:1900|max:' . date('Y'), 'declared_fleet_size' => 'required|integer|min:1', 'city' => 'required|string|max:100', 'address' => 'required|string|max:255', 'terms' => 'accepted'];
        }
        $data = $request->validate($rules);
        $user = DB::transaction(function () use ($data, $company) {
            $user = new User(collect($data)->only(['name', 'email', 'phone', 'password'])->all());
            $user->role = $company ? UserRole::COMPANY : UserRole::CUSTOMER;
            $user->status = UserStatus::ACTIVE;
            $user->save();
            if ($company) {
                $record = new Company(collect($data)->only(['registration_number', 'founded_year', 'declared_fleet_size', 'city', 'address', 'email', 'phone'])->all());
                $record->name = $data['company_name'];
                $record->owner()->associate($user);
                $record->save();
            }

            return $user;
        });
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectResponse($request, $this->loginDestination($request), 201);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectResponse($request, '/login');
    }

    public function token(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'device_name' => 'required|string|max:100']);
        $user = User::where('email', $data['email'])->first();
        if (! $user || $user->status !== UserStatus::ACTIVE || ! $user->hasVerifiedEmail() || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials or inactive account.']);
        }

        return response()->json(['token' => $user->createToken($data['device_name'], ['*'], now()->addHours(8))->plainTextToken, 'expires_in' => 28800], 201);
    }

    public function revoke(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof \Laravel\Sanctum\PersonalAccessToken, 422, 'Use a bearer token to revoke the current API device.');
        $token->delete();

        return response()->noContent();
    }

    public function revokeAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->noContent();
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return $request->expectsJson()
            ? response()->json(['message' => 'If this account exists, a password reset link has been sent.'])
            : back()->with('notice', 'password-reset-link');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(10)]]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->remember_token = Str::random(60);
            $user->save();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return $this->redirectResponse($request, '/login');
    }

    private function redirectResponse(Request $request, string $destination, int $status = 200)
    {
        // Native forms must navigate, not display the API response as a page.
        return $request->expectsJson()
            ? response()->json(['redirect' => $destination], $status)
            : redirect()->to($destination, 303);
    }

    private function loginDestination(Request $request): string
    {
        $user = $request->user();
        $intended = $request->session()->pull('url.intended');
        // Only restore the known customer checkout route, not arbitrary redirect URLs.
        if ($user->role === UserRole::CUSTOMER && is_string($intended)) {
            $parts = parse_url($intended);
            if ($parts !== false && ($parts['path'] ?? '') === '/booking') {
                parse_str($parts['query'] ?? '', $query);
                $context = array_filter(array_intersect_key($query, array_flip(['car', 'pickup', 'return', 'city'])), 'is_string');
                return route('booking', $context, false);
            }
        }

        return $this->destination($user);
    }

    private function destination(User $user): string
    {
        return match ($user->role) {
            UserRole::ADMIN => '/admin/dashboard',
            UserRole::COMPANY => '/company/dashboard',
            default => '/customer/bookings'
        };
    }
}
