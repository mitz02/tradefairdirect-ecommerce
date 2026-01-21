<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\VendorMiddleware;
use App\Http\Middleware\VendorActiveMiddleware;
use App\Http\Middleware\VendorKycVerifiedMiddleware;
use App\Http\Middleware\BuyerMiddleware;
use App\Http\Middleware\LogisticsMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/buyer.php'));
            Route::middleware('web')
                ->group(base_path('routes/logistics.php'));
            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Existing web middleware
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // Register custom route middleware aliases
        $middleware->alias([
            'vendor'        => VendorMiddleware::class,
            'vendor.active' => VendorActiveMiddleware::class,
            'vendor.kyc'    => VendorKycVerifiedMiddleware::class,
            'buyer'         => BuyerMiddleware::class,
            'logistics'     => LogisticsMiddleware::class,
            'admin'         => \App\Http\Middleware\AdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle unauthenticated exceptions - redirect to buyer login by default
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            
            // Default to buyer login for unauthenticated users
            return redirect()->guest(route('buyer.login'));
        });

        // Handle 404 Not Found errors
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Resource not found.'], 404);
            }
            
            // Redirect to NotFound page for Inertia
            return \Inertia\Inertia::render('NotFound')
                ->toResponse($request)
                ->setStatusCode(404);
        });
    })
    ->create();
