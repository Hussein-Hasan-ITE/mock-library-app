<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // A short name for our role middleware: ->middleware('role:owner').
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* error is answered with JSON, never an HTML page.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * One error format for the whole API:
         *   { "message": "...", "errors": { "field": ["..."] } }
         * "errors" appears only for 422 (validation and business rules).
         * Messages are in Arabic (US-18).
         */
        $apiOnly = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->render(function (ValidationException $e, Request $request) use ($apiOnly) {
            if ($apiOnly($request)) {
                $errors = $e->errors();

                return response()->json([
                    // The first error is the most useful single message for the app.
                    'message' => collect($errors)->flatten()->first() ?? __('messages.validation_failed'),
                    'errors' => $errors,
                ], 422);
            }
        });

        // Missing or invalid token -> 401
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($apiOnly) {
            if ($apiOnly($request)) {
                return response()->json(['message' => __('messages.unauthenticated')], 401);
            }
        });

        // Logged in but not allowed (e.g. a borrower calling an owner route) -> 403
        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($apiOnly) {
            if ($apiOnly($request)) {
                return response()->json(['message' => __('messages.forbidden')], 403);
            }
        });

        // Unknown URL, or a model id that doesn't exist (route model binding)
        // or isn't yours (queries scoped to the user) -> 404
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) use ($apiOnly) {
            if ($apiOnly($request)) {
                return response()->json(['message' => __('messages.not_found')], 404);
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($apiOnly) {
            if ($apiOnly($request)) {
                return response()->json(['message' => __('messages.method_not_allowed')], 405);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($apiOnly) {
            if ($apiOnly($request)) {
                return response()->json(['message' => __('messages.too_many_requests')], 429);
            }
        });
    })->create();
