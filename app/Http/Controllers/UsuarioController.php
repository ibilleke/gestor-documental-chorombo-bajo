<?php

namespace App\Http\Controllers;

use App\Enums\AccionBitacora;
use App\Http\Requests\ActualizarRolesUsuarioRequest;
use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\CrearUsuarioRequest;
use App\Models\Rol;
use App\Models\User;
use App\Services\BitacoraService;
use App\Services\GestionRolesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(private readonly GestionRolesService $gestionRoles) {}

    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::with([
                'roles',
                'solicitudesRol' => fn ($solicitudes) => $solicitudes->pendientes()->with('rol'),
            ])->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.crear', ['roles' => Rol::with('permisos')->orderBy('id')->get()]);
    }

    public function store(CrearUsuarioRequest $request): RedirectResponse
    {
        $usuario = $this->gestionRoles->crearUsuario(
            $request->user(), $request->safe()->only(['name', 'email', 'password']), $request->idsRoles(),
        );

        return redirect()->route('usuarios.index')->with('exito', $usuario->pendiente_aprobacion
            ? 'El usuario fue creado. Solicitud enviada a Dirección: la cuenta se activará cuando la apruebe.'
            : 'El usuario fue creado correctamente.');
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.editar', [
            'usuario' => $usuario,
            'roles' => Rol::with('permisos')->orderBy('id')->get(),
            'pendientes' => $usuario->solicitudesRol()->pendientes()->get()->keyBy('rol_id'),
        ]);
    }

    public function update(ActualizarUsuarioRequest $request, User $usuario, BitacoraService $bitacora): RedirectResponse
    {
        DB::transaction(function () use ($request, $usuario, $bitacora) {
            $usuario->fill($request->datos());
            $campos = implode(', ', array_keys($usuario->getDirty()));

            // La contraseña propia se cambia en ClaveController: aquí siempre es de otra persona
            if ($usuario->isDirty('password')) {
                $usuario->forceFill(['debe_cambiar_clave' => true]);
            }
            $usuario->save();

            if ($campos !== '') {
                $bitacora->registrar(AccionBitacora::UsuarioEditado, $request->user(), $usuario, detalle: "Campos: {$campos}");
            }
        });

        return redirect()->route('usuarios.index')->with('exito', 'Los datos del usuario fueron actualizados.');
    }

    public function updateRoles(ActualizarRolesUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $solicitudes = $this->gestionRoles->cambiarRoles($request->user(), $usuario, $request->idsRoles());

        return redirect()->route('usuarios.index')->with('exito', $solicitudes > 0
            ? 'Solicitud enviada a Dirección. Los roles que requieren aprobación se aplicarán cuando la apruebe.'
            : 'Los roles del usuario fueron actualizados.');
    }

    public function updateEstado(Request $request, User $usuario): RedirectResponse
    {
        $activo = $request->validate(['activo' => ['required', 'boolean']])['activo'];

        $this->gestionRoles->cambiarEstado($request->user(), $usuario, (bool) $activo);

        return redirect()->route('usuarios.index')
            ->with('exito', $activo ? 'La cuenta fue activada.' : 'La cuenta fue desactivada.');
    }
}
