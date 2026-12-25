<?php
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->web(append: [HandleInertiaRequests::class, AddLinkHeadersForPreloadedAssets::class, SecurityHeaders::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/razorpay']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->expectsJson()) return null;
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            if (!in_array($status, [403, 404, 419, 500, 503], true)) return null;
            if ($status === 500 && config('app.debug')) return null;
            try {
                return Inertia::render('errors/error', ['status' => $status])->toResponse($request)->setStatusCode($status);
            } catch (Throwable) { return null; }
        });
    })->create();
