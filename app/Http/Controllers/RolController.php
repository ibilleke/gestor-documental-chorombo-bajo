<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarRolRequest;
use App\Models\Permiso;
use App\Models\Rol;
use App\Services\GestionRolesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RolController extends Controller
{
    public function __construct(private readonly GestionRolesService $gestionRoles) {}

    public function index(): View
    {
        return view('roles.index', [
            'roles' => Rol::with('permisos')->withCount('users')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Rol);
    }

    public function store(GuardarRolRequest $request): RedirectResponse
    {
        $this->gestionRoles->guardarRol($request->user(), new Rol, $request->datos(), $request->idsPermisos());

        return redirect()->route('roles.index')->with('exito', 'El rol fue creado correctamente.');
    }

    public function edit(Rol $rol): View
    {
        return $this->formulario($rol);
    }

    public function update(GuardarRolRequest $request, Rol $rol): RedirectResponse
    {
        $this->gestionRoles->guardarRol($request->user(), $rol, $request->datos(), $request->idsPermisos());

        return redirect()->route('roles.index')->with('exito', 'El rol fue actualizado correctamente.');
    }

    private function formulario(Rol $rol): View
    {
        return view('roles.formulario', [
            'rol' => $rol,
            'permisosPorModulo' => Permiso::orderBy('id')->get()->groupBy(fn (Permiso $permiso) => $permiso->modulo()),
        ]);
    }
}
