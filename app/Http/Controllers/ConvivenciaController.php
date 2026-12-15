<?php

namespace App\Http\Controllers;

use App\Enums\TipoDocumento;
use App\Http\Requests\FiltrarConvivenciaRequest;
use App\Http\Requests\GuardarConvivenciaRequest;
use App\Models\AcuerdoApoderado;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Services\ConvivenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ConvivenciaController extends Controller
{
    public function __construct(private ConvivenciaService $convivencia) {}

    public function index(FiltrarConvivenciaRequest $request): View
    {
        $filtros = $request->validated();

        return view('convivencia.index', [
            'registros' => AcuerdoApoderado::with('documento', 'estudiante')
                ->whereHas('documento', fn ($consulta) => $consulta->visiblesPara($request->user())
                    ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->where('fecha', '>=', $desde))
                    ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->where('fecha', '<=', $hasta)))
                ->when($filtros['tipo'] ?? null, fn ($consulta, $tipo) => $consulta->where('tipo', $tipo))
                ->when($filtros['estudiante_id'] ?? null, fn ($consulta, $id) => $consulta->where('estudiante_id', $id))
                ->when($filtros['estudiante'] ?? null, fn ($consulta, $texto) => $consulta
                    ->whereHas('estudiante', fn ($q) => $q->buscar($texto)))
                ->orderByDesc(Documento::select('fecha')->whereColumn('documentos.id', 'acuerdos_apoderados.documento_id'))
                ->latest('id')
                ->paginate(20)->withQueryString(),
            'filtros' => array_filter($filtros),
            'estudiante' => isset($filtros['estudiante_id']) ? Estudiante::find($filtros['estudiante_id']) : null,
        ]);
    }

    public function create(Request $request): View
    {
        return view('convivencia.crear', [
            'roles' => $request->user()->rolesCon(TipoDocumento::Convivencia->permiso('crear')),
            'estudiantes' => $this->estudiantes(),
            'elegido' => $request->integer('estudiante_id') ?: null,
        ]);
    }

    public function store(GuardarConvivenciaRequest $request): RedirectResponse
    {
        $documento = $this->convivencia->registrar($request->user(), $request->rolEmisor(), $request->datos(), $request->file('archivo'));

        return redirect()->route('documentos.show', $documento)->with('exito', 'El registro fue guardado en Convivencia como confidencial.');
    }

    public function edit(Documento $documento): View
    {
        abort_unless($documento->tipo === TipoDocumento::Convivencia, 404);

        return view('convivencia.editar', [
            'documento' => $documento->load('acuerdoApoderado'),
            'estudiantes' => $this->estudiantes($documento->acuerdoApoderado->estudiante_id),
        ]);
    }

    public function update(GuardarConvivenciaRequest $request, Documento $documento): RedirectResponse
    {
        $this->convivencia->actualizar($request->user(), $documento, $request->datos());

        return redirect()->route('documentos.show', $documento)->with('exito', 'Los datos del registro fueron actualizados.');
    }

    /**
     * @return Collection<int, string>
     */
    private function estudiantes(?int $actual = null): Collection
    {
        return Estudiante::elegibles($actual)->orderBy('nombre')->get()
            ->mapWithKeys(fn (Estudiante $e) => [$e->id => "{$e->nombre} · {$e->runFormateado()} · {$e->curso}"]);
    }
}
