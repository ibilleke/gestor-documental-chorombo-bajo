<?php

use App\Enums\AccionBitacora;
use App\Http\Middleware\ImpedirInsercionEnMarcos;
use App\Models\Documento;
use App\Services\BitacoraService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Al inicio, para incluir también las páginas de error
        $middleware->prepend(ImpedirInsercionEnMarcos::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('panel'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Todo acceso denegado queda en la bitácora; luego se muestra la página 403 habitual
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            $documento = $request->route('documento');

            app(BitacoraService::class)->registrar(
                AccionBitacora::AccesoDenegado, $request->user(), detalle: $request->method().' /'.$request->path(),
                documento: $documento instanceof Documento ? $documento : null,
            );

            return null;
        });
    })->create();
