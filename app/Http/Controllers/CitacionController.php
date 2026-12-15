<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCitacion;
use App\Enums\TipoDocumento;
use App\Http\Requests\CambiarEstadoCitacionRequest;
use App\Http\Requests\FiltrarCitacionesRequest;
use App\Http\Requests\GuardarCitacionRequest;
use App\Models\Citacion;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Services\CitacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CitacionController extends Controller
{
    public function __construct(private CitacionService $citaciones) {}

    public function index(FiltrarCitacionesRequest $request): View
    {
        $filtros = $request->validated();
        $estado = $filtros['estado'] ?? null;

        return view('citaciones.index', [
            'citaciones' => Citacion::with('documento', 'estudiante', 'apoderado', 'funcionario')
                ->whereHas('documento', fn ($consulta) => $consulta->visiblesPara($request->user()))
                ->when($estado === 'sin_asistencia', fn ($consulta) => $consulta->sinAsistencia())
                ->when($estado && $estado !== 'sin_asistencia', fn ($consulta) => $consulta->where('estado', $estado))
                ->when($filtros['motivo'] ?? null, fn ($consulta, $motivo) => $consulta->where('motivo', $motivo))
                ->when($filtros['estudiante'] ?? null, fn ($consulta, $texto) => $consulta->whereHas('estudiante', fn ($q) => $q->buscar($texto)))
                ->when($filtros['desde'] ?? null, fn ($consulta, $desde) => $consulta->where('fecha_hora', '>=', $desde))
                ->when($filtros['hasta'] ?? null, fn ($consulta, $hasta) => $consulta->where('fecha_hora', '<', today()->parse($hasta)->addDay()))
                ->orderByDesc('fecha_hora')->latest('id')
                ->paginate(20)->withQueryString(),
            'filtros' => array_filter($filtros),
        ]);
    }

    public function create(Request $request): View
    {
        return view('citaciones.crear', [
            'roles' => $request->user()->rolesCon(TipoDocumento::Citacion->permiso('crear')),
            'estudiantes' => Estudiante::with('apoderado')->elegibles()->orderBy('nombre')->get(),
            'funcionarios' => $this->funcionarios(),
            'propio' => $request->user()->funcionario?->id,
        ]);
    }

    public function store(GuardarCitacionRequest $request): RedirectResponse
    {
        $documento = $this->citaciones->registrar($request->user(), $request->rolEmisor(), $request->datos(), $request->file('archivo'));

        return redirect()->route('documentos.show', $documento)->with('exito', 'La citación fue registrada como programada.');
    }

    public function edit(Documento $documento): View
    {
        abort_unless($documento->tipo === TipoDocumento::Citacion, 404);

        return view('citaciones.editar', [
            'documento' => $documento->load('citacion.estudiante.apoderado'),
            'funcionarios' => $this->funcionarios($documento->citacion->funcionario_id),
        ]);
    }

    public function update(GuardarCitacionRequest $request, Documento $documento): RedirectResponse
    {
        $this->citaciones->actualizar($request->user(), $documento, $request->datos());

        return redirect()->route('documentos.show', $documento)->with('exito', 'Los datos de la citación fueron actualizados.');
    }

    public function estado(CambiarEstadoCitacionRequest $request, Documento $documento): RedirectResponse
    {
        abort_unless($documento->tipo === TipoDocumento::Citacion, 404);
        $estado = $request->enum('estado', EstadoCitacion::class);
        $this->citaciones->cambiarEstado($request->user(), $documento, $estado, $request->validated('nueva_fecha_hora'));

        return redirect()->route('documentos.show', $documento)->with('exito', "Estado registrado: {$estado->value}.");
    }

    /**
     * @return Collection<int, string>
     */
    private function funcionarios(?int $actual = null): Collection
    {
        return Funcionario::elegibles($actual)->orderBy('nombre')->get()->mapWithKeys(fn (Funcionario $f) => [$f->id => "{$f->nombre} ({$f->cargo})"]);
    }
}
