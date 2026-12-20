<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ClientMiddleware;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SuperAdminMiddleware;
use App\Http\Middleware\TrackPageVisit;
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
        $middleware->web(append: [
            HandleInertiaRequests::class,
            TrackPageVisit::class,
        ]);
        $middleware->alias([
            'super_admin' => SuperAdminMiddleware::class,
            'admin' => AdminMiddleware::class,
            'client' => ClientMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() === 419) {
                if (! $request->header('X-Inertia') && ! $request->expectsJson()) {
                    return redirect()->back()
                        ->withInput($request->except(['password', 'password_confirmation', '_token']))
                        ->with('warning', 'Your session expired for security. Please submit again.');
                }
            }

            if (
                $response->getStatusCode() === 404
                && $request->isMethod('GET')
                && ! $request->expectsJson()
                && ! str_starts_with($request->path(), 'api/')
                && ! preg_match('/\.(?:js|css|map|png|jpe?g|gif|webp|svg|ico|glb|gltf|woff2?|ttf|eot|pdf|mp4|webm)$/i', $request->path())
            ) {
                try {
                    return \Inertia\Inertia::render('Errors/NotFound', [
                        'status' => 404,
                    ])->toResponse($request)->setStatusCode(404);
                } catch (\Throwable $ignore) {
                    return $response;
                }
            }

            return $response;
        });
    })->create();
