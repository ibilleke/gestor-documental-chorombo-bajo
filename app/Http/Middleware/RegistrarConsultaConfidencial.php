<?php

namespace App\Http\Middleware;

use App\Enums\AccionBitacora;
use App\Models\Documento;
use App\Services\BitacoraService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja en la bitácora quién vio en pantalla un documento confidencial, tanto en el detalle como en la
 * edición (PROTECCION_DATOS.md, B1). Se aplica a todo el grupo de rutas para incluir las pantallas nuevas.
 */
class RegistrarConsultaConfidencial
{
    public function __construct(private BitacoraService $bitacora) {}

    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $documento = $request->route('documento');

        // La descarga tiene su propio registro
        if ($request->isMethod('GET') && $respuesta->isSuccessful() && ! $request->routeIs('documentos.archivo')
            && $documento instanceof Documento && $documento->confidencial) {
            $this->bitacora->registrar(AccionBitacora::DocumentoConsultado, $request->user(), documento: $documento);
        }

        return $respuesta;
    }
}
