<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltrarPersonasRequest;
use App\Http\Requests\GuardarApoderadoRequest;
use App\Models\Apoderado;
use App\Services\PersonaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApoderadoController extends Controller
{
    public function __construct(private readonly PersonaService $personas) {}

    public function index(FiltrarPersonasRequest $request): View
    {
        $buscar = $request->validated('buscar');

        return view('personas.apoderados.index', [
            'buscar' => $buscar,
            'apoderados' => Apoderado::with(['estudiantes' => fn ($pupilos) => $pupilos->orderBy('nombre')])
                ->when($buscar, fn ($consulta) => $consulta->buscar($buscar))
                ->orderBy('nombre')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->formulario($request, new Apoderado);
    }

    public function store(GuardarApoderadoRequest $request): RedirectResponse
    {
        $this->personas->guardar($request->user(), new Apoderado, $request->validated());

        return redirect()->route('personas.apoderados.index')->with('exito', 'El apoderado fue registrado correctamente.');
    }

    public function edit(Request $request, Apoderado $apoderado): View
    {
        return $this->formulario($request, $apoderado);
    }

    public function update(GuardarApoderadoRequest $request, Apoderado $apoderado): RedirectResponse
    {
        $this->personas->guardar($request->user(), $apoderado, $request->validated());

        return redirect()->route('personas.apoderados.index')->with('exito', 'Los datos del apoderado fueron actualizados.');
    }

    private function formulario(Request $request, Apoderado $apoderado): View
    {
        return view('personas.apoderados.formulario', [
            'apoderado' => $apoderado,
        ]);
    }
}
