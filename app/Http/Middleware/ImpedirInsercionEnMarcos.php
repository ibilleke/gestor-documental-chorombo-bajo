<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide que otro sitio muestre la plataforma dentro de un marco para provocar clics involuntarios (clickjacking).
 * X-Frame-Options cubre los navegadores que no admiten frame-ancestors.
 */
class ImpedirInsercionEnMarcos
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('X-Frame-Options', 'DENY');
        $respuesta->headers->set('Content-Security-Policy', "frame-ancestors 'none'");

        return $respuesta;
    }
}
