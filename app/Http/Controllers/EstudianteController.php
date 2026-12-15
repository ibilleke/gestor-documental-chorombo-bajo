<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltrarPersonasRequest;
use App\Http\Requests\GuardarEstudianteRequest;
use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Services\PersonaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstudianteController extends Controller
{
    public function __construct(private readonly PersonaService $personas) {}

    public function index(FiltrarPersonasRequest $request): View
    {
        return view('personas.estudiantes.index', [
            'buscar' => $request->validated('buscar'),
            'estado' => $request->estado(),
            'estudiantes' => Estudiante::with('apoderado')
                ->tap($request->aplicar(...))
                ->orderBy('nombre')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->formulario($request, new Estudiante);
    }

    public function store(GuardarEstudianteRequest $request): RedirectResponse
    {
        $this->personas->guardar($request->user(), new Estudiante, $request->validated());

        return redirect()->route('personas.estudiantes.index')->with('exito', 'El estudiante fue registrado correctamente.');
    }

    public function edit(Request $request, Estudiante $estudiante): View
    {
        return $this->formulario($request, $estudiante);
    }

    public function update(GuardarEstudianteRequest $request, Estudiante $estudiante): RedirectResponse
    {
        $this->personas->guardar($request->user(), $estudiante, $request->validated());

        return redirect()->route('personas.estudiantes.index')->with('exito', 'Los datos del estudiante fueron actualizados.');
    }

    private function formulario(Request $request, Estudiante $estudiante): View
    {
        return view('personas.estudiantes.formulario', [
            'estudiante' => $estudiante,
            'elegido' => $request->integer('apoderado_id') ?: null,
            'apoderados' => Apoderado::elegibles($estudiante->apoderado_id)->orderBy('nombre')->get()
                ->mapWithKeys(fn (Apoderado $apoderado) => [$apoderado->id => "{$apoderado->nombre} ({$apoderado->runFormateado()})"]),
            'cursos' => ['Prekínder', 'Kínder', ...array_map(fn (int $nivel) => "{$nivel}° básico", range(1, 8))],
        ]);
    }
}
