<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ApprovedMiddleware;
use App\Http\Middleware\CoachMiddleware;
use App\Http\Middleware\UserMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'coach' => CoachMiddleware::class,
            'user' => UserMiddleware::class,
            'approved' => ApprovedMiddleware::class,
        ]);

        // Stripe cannot send our form token. Its signature is checked instead.
        $middleware->preventRequestForgery(except: ['stripe/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
