<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        // Liberação automática de escrow após o prazo de repasse (platform.payout_days).
        $schedule->command('escrow:release')->hourly()->withoutOverlapping();

        // Expira ofertas pendentes cujo prazo (48h) venceu.
        $schedule->command('offers:expire')->hourly()->withoutOverlapping();

        // Cancela pedidos não pagos (Pix expirado) e devolve os produtos à vitrine.
        $schedule->command('orders:expire-unpaid')->everyFifteenMinutes()->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Confia no Cloudflare como proxy reverso (X-Forwarded-Proto: https, etc.)
        $middleware->trustProxies(at: '*');

        $middleware->statefulApi();
        $middleware->throttleApi();

        // Cabeçalhos de segurança em todas as respostas da API.
        $middleware->appendToGroup('api', \App\Http\Middleware\SecurityHeaders::class);

        // Spatie Permission middleware aliases
        $middleware->alias([
            'role'       => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        // Bloqueia usuários suspensos em todas as rotas autenticadas
        $middleware->appendToGroup('api', \App\Http\Middleware\EnsureUserIsNotSuspended::class);

        // Limita /sanctum/csrf-cookie (grupo web, inicia sessão) contra flood.
        $middleware->appendToGroup('web', \App\Http\Middleware\ThrottleCsrfCookie::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Os dados fornecidos são inválidos.',
                    'errors'  => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Recurso não encontrado.'], 404);
            }
        });
    })->create();
