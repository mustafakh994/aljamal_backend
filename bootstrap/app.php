<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [\Illuminate\Http\Middleware\HandleCors::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                $status = 500;
                if ($e instanceof HttpException) {
                    $status = $e->getStatusCode();
                } elseif ($e instanceof NotFoundHttpException) {
                    $status = 404;
                }
                $response = response()->json(['message' => $e->getMessage()], $status);
                $allowed = config('cors.allowed_origins', ['*']);
                $origin = $request->header('Origin');
                if ($origin && in_array($origin, $allowed, true)) {
                    $response->header('Access-Control-Allow-Origin', $origin);
                } elseif (!empty($allowed)) {
                    $response->header('Access-Control-Allow-Origin', $allowed[0]);
                }
                $response->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
                $response->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin');
                $response->header('Access-Control-Allow-Credentials', 'true');
                return $response;
            }
        });
    })->create();
