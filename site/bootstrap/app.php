<?php

use App\Http\Middleware\AdminAppSession;
use App\Http\Middleware\ApiLocale;
use App\Http\Middleware\CaptureSalesUnit;
use App\Http\Middleware\EnsureLoyaltyManager;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\OpsArabic;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            CaptureSalesUnit::class,
        ]);
        $middleware->alias([
            'staff' => EnsureStaff::class,
            'owner' => EnsureOwner::class,
            'loyalty' => EnsureLoyaltyManager::class,
            'ops.arabic' => OpsArabic::class,
            'api.locale' => ApiLocale::class,
        ]);
        // The web admin inside the dashboard app: 15 minutes without use ends the session (Livewire requests).
        $middleware->appendToGroup('web', AdminAppSession::class);
        $middleware->redirectGuestsTo(fn (): string => route('ops.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
