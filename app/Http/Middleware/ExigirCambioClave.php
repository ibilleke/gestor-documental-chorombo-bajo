<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide usar la plataforma con una contraseña que definió otra persona.
 */
class ExigirCambioClave
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->debe_cambiar_clave) {
            return redirect()->route('clave.edit');
        }

        return $next($request);
    }
}
