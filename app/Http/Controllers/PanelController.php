<?php

namespace App\Http\Controllers;

use App\Enums\ClaseCorrespondencia;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Services\CorrespondenciaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    /**
     * Cada módulo agrega aquí los datos de su tarjeta, solo para quien tiene el permiso (DESIGN §5.2).
     */
    public function __invoke(Request $request, CorrespondenciaService $correspondencia): View
    {
        return view('panel', [
            'folios' => $request->user()->can('correspondencia.crear')
                ? collect(ClaseCorrespondencia::cases())->mapWithKeys(
                    fn ($clase) => [$clase->value => $correspondencia->siguienteFolio($clase, today()->year)])
                : null,
            'saldo' => $request->user()->can('create', PermisoAdministrativo::class) && $request->user()->funcionario
                ? Funcionario::conDiasPermiso(today()->year)->find($request->user()->funcionario->id)
                : null,
        ]);
    }
}
