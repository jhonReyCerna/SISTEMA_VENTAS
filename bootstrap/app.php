<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Registrar alias de middleware
        $middleware->alias([
            'prevent.back' => \App\Http\Middleware\PreventBackHistory::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'check.status' => \App\Http\Middleware\CheckUserStatus::class,
            'role' => \App\Http\Middleware\CheckRole::class,
            'stock.check' => \App\Http\Middleware\CheckStockBajo::class,
            'track.session' => \App\Http\Middleware\TrackUserSession::class,
            'log.activity' => \App\Http\Middleware\LogActivity::class,
        ]);
        
        // Configurar redirección para invitados
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // MySQL 1451: no deja eliminar un registro que otros usan (por ejemplo, un producto ya vendido)
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->isMethod('DELETE') && ($e->errorInfo[1] ?? null) === 1451) {
                return back()->with('error', 'No se puede eliminar porque tiene registros relacionados, como ventas o movimientos.');
            }
        });
    })->create();
