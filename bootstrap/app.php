<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->alias(['active' => \App\Http\Middleware\ActiveAccount::class, 'role' => \App\Http\Middleware\Role::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['driver_license_number', 'document_number', 'iban', 'account_holder_name']);
        $exceptions->render(function (\Stripe\Exception\ApiErrorException $error, \Illuminate\Http\Request $request) {
            return response()->json(['message'=>'Stripe test request could not be completed. Retry the same operation; contact the administrator if it persists.'],502);
        });
    })->create();
