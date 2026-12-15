<?php

namespace App\Http\Controllers;

use App\Enums\TipoDocumento;
use App\Http\Requests\FiltrarPermisosRequest;
use App\Http\Requests\GuardarPermisoAdministrativoRequest;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Services\PermisoAdministrativoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermisoAdministrativoController extends Controller
{
    public function __construct(private PermisoAdministrativoService $permisos) {}

    public function index(FiltrarPermisosRequest $request): View
    {
        $filtros = $request->validated();
        $propio = $request->user()->funcionario;

        return view('permisos-administrativos.index', [
            'permisos' => PermisoAdministrativo::with('documento', 'funcionario')
                ->whereHas('documento', fn ($consulta) => $consulta->visiblesPara($request->user()))
                ->when($filtros['estado'] ?? null, fn ($consulta, $estado) => $consulta->where('estado', $estado))
                ->when($filtros['anio'] ?? null, fn ($consulta, $anio) => $consulta->whereYear('fecha_inicio', $anio))
                ->when($filtros['nombre'] ?? null, fn ($consulta, $nombre) => $consulta
                    ->whereRelation('funcionario', 'nombre', 'like', '%'.addcslashes($nombre, '%_\\').'%'))
                ->latest('fecha_inicio')->latest('id')
                ->paginate(20)->withQueryString(),
            'filtros' => array_filter($filtros),
            'saldo' => $propio ? Funcionario::conDiasPermiso(today()->year)->find($propio->id) : null,
        ]);
    }

    /**
     * Días usados y disponibles de cada funcionario en un año.
     */
    public function resumen(Request $request): View
    {
        $anio = $request->integer('anio', today()->year);
        $anios = range(today()->year + 1, today()->year - 4);

        return view('permisos-administrativos.resumen', [
            'anio' => in_array($anio, $anios, true) ? $anio : today()->year,
            'anios' => $anios,
            'funcionarios' => Funcionario::conDiasPermiso(in_array($anio, $anios, true) ? $anio : today()->year)->orderBy('nombre')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('permisos-administrativos.crear', [
            'roles' => $request->user()->rolesCon(TipoDocumento::PermisoAdministrativo->permiso('crear')),
            'propio' => $request->user()->funcionario,
            'funcionarios' => $request->user()->can('registrarDeOtros', PermisoAdministrativo::class)
                ? Funcionario::elegibles()->orderBy('nombre')->get()->mapWithKeys(fn ($f) => [$f->id => "{$f->nombre} ({$f->cargo})"])
                : null,
        ]);
    }

    public function store(GuardarPermisoAdministrativoRequest $request): RedirectResponse
    {
        $autorizado = $request->boolean('autorizado_por_sostenedor');
        $documento = $this->permisos->registrar(
            $request->user(), $request->rolEmisor(), $request->funcionario(), $request->datos(), $request->file('archivo'), $autorizado,
        );

        return redirect()->route('documentos.show', $documento)->with('exito', $autorizado
            ? 'El permiso autorizado por el sostenedor fue registrado.'
            : 'La solicitud fue registrada y está pendiente del V°B° de Dirección.');
    }

    public function edit(Documento $documento): View
    {
        abort_unless($documento->tipo === TipoDocumento::PermisoAdministrativo, 404);

        return view('permisos-administrativos.editar', ['documento' => $documento->load('permisoAdministrativo.funcionario')]);
    }

    public function update(GuardarPermisoAdministrativoRequest $request, Documento $documento): RedirectResponse
    {
        $this->permisos->actualizar($request->user(), $documento, $request->datos());

        return redirect()->route('documentos.show', $documento)->with('exito', 'Los datos del permiso fueron actualizados.');
    }

    public function aprobar(Request $request, Documento $documento): RedirectResponse
    {
        $this->permisos->aprobar($request->user(), $documento);

        return redirect()->route('documentos.show', $documento)->with('exito', 'El permiso fue aprobado.');
    }

    public function rechazar(Request $request, Documento $documento): RedirectResponse
    {
        $datos = $request->validate(
            ['motivo_rechazo' => ['required', 'string', 'max:255']],
            ['motivo_rechazo.required' => 'Indique el motivo del rechazo.'],
        );
        $this->permisos->rechazar($request->user(), $documento, $datos['motivo_rechazo']);

        return redirect()->route('documentos.show', $documento)->with('exito', 'El permiso fue rechazado.');
    }
}
