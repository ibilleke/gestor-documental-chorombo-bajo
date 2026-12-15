<?php

namespace App\Http\Controllers;

use App\Enums\ClaseCorrespondencia;
use App\Enums\TipoDocumento;
use App\Http\Requests\FiltrarCorrespondenciaRequest;
use App\Http\Requests\GuardarCorrespondenciaRequest;
use App\Http\Requests\ReservarFolioRequest;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Services\CorrespondenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CorrespondenciaController extends Controller
{
    public function __construct(private CorrespondenciaService $correspondencia) {}

    public function index(FiltrarCorrespondenciaRequest $request): View
    {
        $filtros = $request->validated();

        return view('correspondencia.index', [
            'documentos' => Documento::visiblesPara($request->user())
                ->where('tipo', TipoDocumento::Correspondencia)
                ->whereHas('correspondencia', fn ($consulta) => $consulta->filtrar($filtros['clase'] ?? null, $filtros['sentido'] ?? null, $filtros['texto'] ?? null))
                ->when($filtros['desde'] ?? null, fn ($consulta, $desde) => $consulta->where('fecha', '>=', $desde))
                ->when($filtros['hasta'] ?? null, fn ($consulta, $hasta) => $consulta->where('fecha', '<=', $hasta))
                ->with('correspondencia')
                ->latest('fecha')->latest('id')
                ->paginate(20)->withQueryString(),
            'filtros' => array_filter($filtros),
            'reservados' => Correspondencia::whereNull('documento_id')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $reserva = null;

        if ($request->filled('reserva')) {
            Gate::authorize('correspondencia.reservar_folio');
            $reserva = Correspondencia::whereNull('documento_id')->findOrFail($request->integer('reserva'));
        }

        return view('correspondencia.crear', [
            'reserva' => $reserva,
            'recibida' => ! $reserva && $request->boolean('recibida'),
            'roles' => $request->user()->rolesCon('correspondencia.crear'),
            'folios' => $this->foliosSugeridos(),
        ]);
    }

    public function store(GuardarCorrespondenciaRequest $request): RedirectResponse
    {
        $documento = $this->correspondencia->registrar(
            $request->user(), $request->rolEmisor(), $request->datos(), $request->file('archivo'), $request->reserva(),
        );

        return redirect()->route('documentos.show', $documento)
            ->with('exito', "El {$documento->titulo} fue registrado correctamente en Correspondencia.");
    }

    public function edit(Documento $documento): View
    {
        abort_unless($documento->tipo === TipoDocumento::Correspondencia, 404);

        return view('correspondencia.editar', ['documento' => $documento->load('correspondencia')]);
    }

    public function update(GuardarCorrespondenciaRequest $request, Documento $documento): RedirectResponse
    {
        $this->correspondencia->actualizar($request->user(), $documento, $request->datos());

        return redirect()->route('documentos.show', $documento)->with('exito', 'Los datos del documento fueron actualizados.');
    }

    public function reservas(): View
    {
        return view('correspondencia.reservas', [
            'reservas' => Correspondencia::whereNull('documento_id')->with('reservante')
                ->orderByDesc('anio_escolar')->orderBy('clase')->orderBy('folio')->paginate(20),
        ]);
    }

    public function reservar(ReservarFolioRequest $request): RedirectResponse
    {
        $reserva = $this->correspondencia->reservar(
            $request->user(), $request->enum('clase', ClaseCorrespondencia::class), $request->validated('motivo'),
        );

        return redirect()->route('correspondencia.reservas')->with('exito', "Número reservado: {$reserva->identificacion()}.");
    }

    /**
     * Siguiente número por año y clase. Incluye el año anterior, para los documentos que se registran en enero.
     *
     * @return array<int, array<string, int>>
     */
    private function foliosSugeridos(): array
    {
        $folios = [];
        foreach ([today()->year, today()->year - 1] as $anio) {
            foreach (ClaseCorrespondencia::cases() as $clase) {
                $folios[$anio][$clase->value] = $this->correspondencia->siguienteFolio($clase, $anio);
            }
        }

        return $folios;
    }
}
