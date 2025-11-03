<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',

        using: function () {

            // DEFINICION DE EL RATE LIMITER
            RateLimiter::for('api', function (Request $request) {
                return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
            });

            // Carga las rutas después de definir el limiter
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        
        // para todas las rutas de la API.
        $middleware->api([
            \Illuminate\Http\Middleware\HandleCors::class,
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // ? Para errores 404 (No Encontrado)
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'title' => 'ERROR 404',
                    'message' => 'La ruta o la vista no fue encontrada',
                    'error' => $e->getMessage()
                ], 404);
            }
        });

        // ? Para errores 500 (INTERNAL SERVER ERROR)
        $exceptions->renderable(function (Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'title' => 'ERROR 500',
                    'message' => 'Ha ocurrido un error interno en el servidor',
                    'error' => $e->getMessage()
                ], 500);
            }
        });
    })
    ->withProviders([
        //
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
