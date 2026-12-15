<?php

namespace App\Http\Controllers;

use App\Support\ProteccionDatos;
use Illuminate\View\View;

class ProteccionDatosController extends Controller
{
    /**
     * Pública: apoderados y otras personas sin cuenta también deben poder leerla.
     */
    public function __invoke(): View
    {
        abort_unless(ProteccionDatos::visible(), 404);

        return view('proteccion-datos', [
            'datos' => config('proteccion_datos'),
            'borrador' => ! ProteccionDatos::publicada(),
        ]);
    }
}
