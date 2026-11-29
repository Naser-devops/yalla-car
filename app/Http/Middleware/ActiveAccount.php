<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && ! $request->user()->trashed() && $request->user()->status === UserStatus::ACTIVE, 403, 'Account is not active.');

        if ($request->user()->role->value === 'company') {
            abort_unless($request->user()->company()->exists(), 403, 'Company workspace is unavailable. Contact support.');
        }

        return $next($request);
    }
}
