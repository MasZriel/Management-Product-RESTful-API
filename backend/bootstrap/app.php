<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Middleware\JwtMiddleware;
use App\Helpers\ApiResponseHelper; // <-- Tambahkan ini
use Carbon\Carbon;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'varified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'jwt' => JwtMIddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($request->wantsJson()) {
                return ApiResponseHelper::notFound('Gagal ambil data');
            }
        });

        $exceptions->renderable(function (ValidationException $e, Request $request) {
            if ($request->wantsJson()) {
                return ApiResponseHelper::validationError($e->errors(), 'Gagal validasi data');
            }
        });

        $exceptions->renderable(function (Throwable $e, Request $request) {
            if ($request->wantsJson()) {
                $statusCode = ($e instanceof HttpException) ? $e->getStatusCode() : 500;
                $errorMessage = config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan pada server.';

                return ApiResponseHelper::error($errorMessage, $statusCode);
            }
        });
    })->create();
