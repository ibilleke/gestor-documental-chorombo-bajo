<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltrarPersonasRequest;
use App\Http\Requests\GuardarFuncionarioRequest;
use App\Models\Funcionario;
use App\Models\User;
use App\Services\PersonaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FuncionarioController extends Controller
{
    public function __construct(private readonly PersonaService $personas) {}

    public function index(FiltrarPersonasRequest $request): View
    {
        $buscar = $request->validated('buscar');

        return view('personas.funcionarios.index', [
            'buscar' => $buscar,
            'funcionarios' => Funcionario::with('user')
                ->when($buscar, fn ($consulta) => $consulta->buscar($buscar))
                ->orderBy('nombre')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->formulario($request, new Funcionario);
    }

    public function store(GuardarFuncionarioRequest $request): RedirectResponse
    {
        $this->personas->guardar($request->user(), new Funcionario, $request->validated());

        return redirect()->route('personas.funcionarios.index')->with('exito', 'El funcionario fue registrado correctamente.');
    }

    public function edit(Request $request, Funcionario $funcionario): View
    {
        return $this->formulario($request, $funcionario);
    }

    public function update(GuardarFuncionarioRequest $request, Funcionario $funcionario): RedirectResponse
    {
        $this->personas->guardar($request->user(), $funcionario, $request->validated());

        return redirect()->route('personas.funcionarios.index')->with('exito', 'Los datos del funcionario fueron actualizados.');
    }

    private function formulario(Request $request, Funcionario $funcionario): View
    {
        return view('personas.funcionarios.formulario', [
            'funcionario' => $funcionario,
            'esPropia' => $request->user()->id === $funcionario->user_id,
            'cuentas' => $this->cuentasDisponibles($request->user(), $funcionario),
        ]);
    }

    /**
     * Cuentas sin ficha de funcionario, más la vinculada a esta ficha. Nadie vincula la propia.
     *
     * @return Collection<int, string>
     */
    private function cuentasDisponibles(User $autor, Funcionario $funcionario): Collection
    {
        return User::where(fn ($libres) => $libres->whereDoesntHave('funcionario')->whereKeyNot($autor->id))
            ->orWhere('id', $funcionario->user_id)
            ->orderBy('name')->get()
            ->mapWithKeys(fn (User $usuario) => [$usuario->id => "{$usuario->name} ({$usuario->email})"]);
    }
}
