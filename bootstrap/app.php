<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'bale.webhook',
            '/webhook/bale/104126483:hKdbSV6_tfj_oHHRKcAmlD6xSmyx7UovMF8',
            '/webhook/bale/1634375749:CEiScwF7gKQDzUpGGJS-WTYOG_9Zwcz4SDU',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
