<?php

use App\Http\Middleware\CheckAbility;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureSecuritySetupCompleted;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\VerifySecurityPin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => CheckRole::class,
            'ability' => CheckAbility::class,
            'prevent-back-history' => PreventBackHistory::class,
            'security.ready' => EnsureSecuritySetupCompleted::class,
            'pin.confirm' => VerifySecurityPin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
