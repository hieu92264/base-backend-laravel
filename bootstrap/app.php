<?php

use App\Exceptions\BusinessException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureUserHasPermission;

$apiRoutes = array_values(array_filter(
    glob(__DIR__.'/../routes/*.php') ?: [],
    static fn (string $routeFile): bool => ! in_array(basename($routeFile), ['console.php', 'web.php'], true)
));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: $apiRoutes,
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => EnsureUserHasPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $apiError = function (
            string $message = 'Error',
            mixed $errors = null,
            int $code = 400
        ) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'data'    => null,
                'errors'  => $errors,
                'meta'    => [
                    'timestamp' => now()->toIso8601String(),
                    'url' => request()->fullUrl(),
                ],
            ], $code);
        };

        $exceptions->render(function (BusinessException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError($e->getMessage(), $e->errors(), $e->status());
            }
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Validation error', $e->errors(), 422);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Unauthenticated', null, 401);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Forbidden', null, 403);
            }
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Resource not found', null, 404);
            }
        });

        $exceptions->render(function (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Token expired', null, 401);
            }
        });

        $exceptions->render(function (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Token invalid', null, 401);
            }
        });

        $exceptions->render(function (\Tymon\JWTAuth\Exceptions\JWTException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError('Token absent', null, 401);
            }
        });

        $exceptions->render(function (Throwable $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                $code = 500;

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    $code = $e->getStatusCode();
                }

                return $apiError(
                    config('app.debug') ? $e->getMessage() : 'Internal server error',
                    config('app.debug') ? [
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ] : null,
                    $code
                );
            }
        });
    })->create();
