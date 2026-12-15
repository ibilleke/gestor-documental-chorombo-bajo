<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCompromiso;
use App\Enums\TipoDocumento;
use App\Http\Requests\FiltrarReunionesRequest;
use App\Http\Requests\GuardarReunionRequest;
use App\Models\Compromiso;
use App\Models\Documento;
use App\Services\ReunionComunalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReunionComunalController extends Controller
{
    public function __construct(private ReunionComunalService $reuniones) {}

    public function index(FiltrarReunionesRequest $request): View
    {
        $filtros = $request->validated();

        return view('reuniones.index', [
            'documentos' => Documento::visiblesPara($request->user())
                ->where('tipo', TipoDocumento::ReunionComunal)
                ->whereHas('reunionComunal', fn ($consulta) => $consulta
                    ->when($filtros['tipo_red'] ?? null, fn ($q, $red) => $q->where('tipo_red', $red)))
                ->when($filtros['texto'] ?? null, fn ($consulta, $texto) => $consulta->where('titulo', 'like', '%'.addcslashes($texto, '%_\\').'%'))
                ->when($filtros['desde'] ?? null, fn ($consulta, $desde) => $consulta->where('fecha', '>=', $desde))
                ->when($filtros['hasta'] ?? null, fn ($consulta, $hasta) => $consulta->where('fecha', '<=', $hasta))
                ->with(['reunionComunal' => fn ($q) => $q->withCount([
                    'compromisos as pendientes' => fn ($c) => $c->where('estado', EstadoCompromiso::Pendiente),
                    'compromisos as vencidos' => fn ($c) => $c->vencidos(),
                ])])
                ->latest('fecha')->latest('id')
                ->paginate(20)->withQueryString(),
            'filtros' => array_filter($filtros),
        ]);
    }

    /**
     * Compromisos pendientes de todas las reuniones, por fecha límite.
     */
    public function compromisos(Request $request): View
    {
        return view('reuniones.compromisos', [
            'compromisos' => Compromiso::where('estado', EstadoCompromiso::Pendiente)
                ->whereHas('reunionComunal.documento', fn ($consulta) => $consulta->visiblesPara($request->user()))
                ->with('reunionComunal.documento')
                ->orderBy('fecha_limite')->paginate(30),
        ]);
    }

    public function create(Request $request): View
    {
        return view('reuniones.crear', ['roles' => $request->user()->rolesCon(TipoDocumento::ReunionComunal->permiso('crear'))]);
    }

    public function store(GuardarReunionRequest $request): RedirectResponse
    {
        $documento = $this->reuniones->registrar($request->user(), $request->rolEmisor(), $request->datos(), $request->file('archivo'));

        return redirect()->route('documentos.show', $documento)->with('exito', 'La reunión fue registrada. Ahora puede agregar sus compromisos.');
    }

    public function edit(Documento $documento): View
    {
        abort_unless($documento->tipo === TipoDocumento::ReunionComunal, 404);

        return view('reuniones.editar', ['documento' => $documento->load('reunionComunal')]);
    }

    public function update(GuardarReunionRequest $request, Documento $documento): RedirectResponse
    {
        $this->reuniones->actualizar($request->user(), $documento, $request->datos());

        return redirect()->route('documentos.show', $documento)->with('exito', 'Los datos de la reunión fueron actualizados.');
    }

    public function agregarCompromiso(Request $request, Documento $documento): RedirectResponse
    {
        abort_unless($documento->tipo === TipoDocumento::ReunionComunal, 404);
        $datos = $request->validate([
            'descripcion' => ['required', 'string', 'max:255'],
            'fecha_limite' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$documento->reunionComunal->fecha->toDateString(),
                'before_or_equal:'.today()->addYears(2)->toDateString()],
        ], [
            'descripcion.required' => 'Describa el compromiso.',
            'fecha_limite.required' => 'Indique la fecha límite.',
            'fecha_limite.after_or_equal' => 'La fecha límite no puede ser anterior a la reunión.',
            'fecha_limite.before_or_equal' => 'La fecha límite es demasiado lejana.',
        ]);

        $this->reuniones->agregarCompromiso($request->user(), $documento, $datos['descripcion'], $datos['fecha_limite']);

        return redirect()->route('documentos.show', $documento)->with('exito', 'El compromiso fue agregado.');
    }

    public function estadoCompromiso(Request $request, Compromiso $compromiso): RedirectResponse
    {
        $documento = $this->autorizarCompromiso($compromiso);
        $estado = EstadoCompromiso::from($request->validate(['estado' => ['required', Rule::enum(EstadoCompromiso::class)]])['estado']);

        $this->reuniones->cambiarEstado($request->user(), $compromiso, $estado);

        return back(fallback: route('documentos.show', $documento))->with('exito', "Compromiso marcado como {$estado->value}.");
    }

    public function eliminarCompromiso(Request $request, Compromiso $compromiso): RedirectResponse
    {
        $documento = $this->autorizarCompromiso($compromiso);
        $this->reuniones->eliminarCompromiso($request->user(), $compromiso);

        return redirect()->route('documentos.show', $documento)->with('exito', 'El compromiso fue eliminado.');
    }

    /**
     * Los compromisos se gestionan con el permiso de editar la reunión.
     */
    private function autorizarCompromiso(Compromiso $compromiso): Documento
    {
        $documento = $compromiso->reunionComunal->documento;
        abort_unless($documento, 404);
        Gate::authorize('update', $documento);

        return $documento;
    }
}
