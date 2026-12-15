<?php

namespace App\Http\Controllers;

use App\Enums\ClaseCorrespondencia;
use App\Enums\TipoDocumento;
use App\Models\Citacion;
use App\Models\Compromiso;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Models\User;
use App\Services\CorrespondenciaService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            'citaciones' => $request->user()->can('citaciones.ver') ? [
                'proximas' => Citacion::proximas()->with('documento', 'estudiante')
                    ->whereHas('documento', fn ($consulta) => $consulta->visiblesPara($request->user()))
                    ->orderBy('fecha_hora')->limit(10)->get(),
                'sin_asistencia' => Citacion::sinAsistencia()
                    ->whereHas('documento', fn ($consulta) => $consulta->visiblesPara($request->user()))->count(),
            ] : null,
            'compromisos' => $request->user()->can('reuniones.ver')
                ? Compromiso::porVencer()->with('reunionComunal')
                    ->whereHas('reunionComunal.documento', fn ($consulta) => $consulta->visiblesPara($request->user()))
                    ->orderBy('fecha_limite')->limit(5)->get()
                : collect(),
            'saldo' => $request->user()->can('create', PermisoAdministrativo::class) && $request->user()->funcionario
                ? Funcionario::conDiasPermiso(today()->year)->find($request->user()->funcionario->id)
                : null,
            'ultimos' => $this->ultimosDocumentos($request->user()),
        ]);
    }

    /**
     * Quien supervisa la plataforma (bitácora) ve lo último de todos los módulos que puede consultar;
     * quien solo trabaja en Convivencia, lo último de su módulo.
     *
     * @return array{titulo: string, documentos: Collection<int, Documento>, enlace: string, textoEnlace: string}|null
     */
    private function ultimosDocumentos(User $usuario): ?array
    {
        $supervisa = $usuario->can('bitacora.ver') && $usuario->can('viewAny', Documento::class);

        if (! $supervisa && ! $usuario->can('acuerdos.ver')) {
            return null;
        }

        return [
            'documentos' => Documento::visiblesPara($usuario)
                ->when(! $supervisa, fn ($consulta) => $consulta->where('tipo', TipoDocumento::Convivencia))
                ->with('user', 'correspondencia', 'acuerdoApoderado', 'citacion', 'reunionComunal')
                ->latest('id')->limit(5)->get(),
            ...$supervisa
                ? ['titulo' => 'Últimos documentos registrados', 'enlace' => route('buscador.index'), 'textoEnlace' => 'Ver todos en el buscador']
                : ['titulo' => 'Últimos registros de Convivencia', 'enlace' => route('convivencia.index'), 'textoEnlace' => 'Ver todos en Convivencia'],
        ];
    }
}
