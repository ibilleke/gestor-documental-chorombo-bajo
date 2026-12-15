<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\AccionSolicitudRol;
use App\Enums\EstadoSolicitudRol;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de asignación, solicitud y configuración de roles (BRIEF §5).
 */
class GestionRolesService
{
    public function __construct(private readonly BitacoraService $bitacora) {}

    /**
     * Crea la cuenta. Si algún rol requiere aprobación, queda inactiva hasta que Dirección resuelva.
     *
     * @param  array{name: string, email: string, password: string}  $datos
     * @param  list<int>  $idsRoles
     */
    public function crearUsuario(User $autor, array $datos, array $idsRoles): User
    {
        return DB::transaction(function () use ($autor, $datos, $idsRoles) {
            $this->bloquearRoles();

            $usuario = User::create([...$datos, 'activo' => false]);
            $this->bitacora->registrar(AccionBitacora::UsuarioCreado, $autor, $usuario);

            $solicitudes = 0;
            foreach (Rol::with('permisos')->findMany($idsRoles) as $rol) {
                $solicitudes += (int) $this->aplicarOSolicitar($autor, $usuario, $rol, AccionSolicitudRol::Asignar);
            }

            $usuario->forceFill([
                'activo' => $solicitudes === 0,
                'debe_cambiar_clave' => true,
                'pendiente_aprobacion' => $solicitudes > 0,
            ])->save();

            return $usuario;
        });
    }

    /**
     * Crea la cuenta que inicia la plataforma. Solo si no hay otra de Dirección activa que pueda crearla.
     *
     * @param  array{name: string, email: string, password: string}  $datos
     */
    public function crearDireccion(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $this->bloquearRoles();

            if ($this->hayDireccionActiva()) {
                $this->rechazarCambio('Ya hay una cuenta de Dirección activa.');
            }

            // El nombre del rol se puede editar: se reconoce por sus permisos
            $rol = Rol::whereHas('permisos', $this->permiso('roles.asignar'))
                ->whereHas('permisos', $this->permiso('roles.configurar'))->orderBy('id')->first();
            if (! $rol) {
                $this->rechazarCambio('Falta cargar los roles base. Ejecute primero: php artisan db:seed');
            }

            $usuario = User::create([...$datos, 'activo' => true]);
            $usuario->forceFill(['debe_cambiar_clave' => true])->save();
            $usuario->roles()->attach($rol);

            $this->bitacora->registrar(AccionBitacora::UsuarioCreado, null, $usuario, detalle: 'Creado desde el servidor');
            $this->bitacora->registrar(AccionBitacora::RolAsignado, null, $usuario, $rol, 'Asignado desde el servidor');

            return $usuario;
        });
    }

    /**
     * Si hay un usuario activo que pueda configurar y asignar roles (rol Dirección).
     */
    public function hayDireccionActiva(): bool
    {
        return User::where('activo', true)
            ->whereHas('roles', fn (Builder $roles) => $roles->whereHas('permisos', $this->permiso('roles.asignar')))
            ->whereHas('roles', fn (Builder $roles) => $roles->whereHas('permisos', $this->permiso('roles.configurar')))
            ->exists();
    }

    /**
     * Ajusta los roles del usuario a la selección recibida. Devuelve cuántos cambios quedaron solicitados.
     *
     * @param  list<int>  $idsRoles
     */
    public function cambiarRoles(User $autor, User $usuario, array $idsRoles): int
    {
        return DB::transaction(function () use ($autor, $usuario, $idsRoles) {
            $this->bloquearRoles();

            if ($autor->tienePermiso('roles.asignar') && $usuario->solicitudesRol()->pendientes()->exists()) {
                $this->rechazarCambio('El usuario tiene solicitudes de rol pendientes. Primero debe aprobarlas o rechazarlas.');
            }

            $actuales = $usuario->roles()->pluck('roles.id')->all();
            $agregar = Rol::with('permisos')->findMany(array_diff($idsRoles, $actuales));
            $retirar = Rol::with('permisos')->findMany(array_diff($actuales, $idsRoles));

            $solicitudes = 0;
            foreach ($agregar as $rol) {
                $solicitudes += (int) $this->aplicarOSolicitar($autor, $usuario, $rol, AccionSolicitudRol::Asignar);
            }
            foreach ($retirar as $rol) {
                $solicitudes += (int) $this->aplicarOSolicitar($autor, $usuario, $rol, AccionSolicitudRol::Retirar);
            }

            // Una cuenta nueva pendiente todavía puede no tener roles vigentes
            if (! $usuario->pendiente_aprobacion) {
                $this->asegurarQueTengaRol($usuario);
            }
            $this->asegurarQueAlguienApruebe();

            return $solicitudes;
        });
    }

    public function resolver(User $autor, SolicitudRol $solicitud, bool $aprobar): void
    {
        DB::transaction(function () use ($autor, $solicitud, $aprobar) {
            $this->bloquearRoles();
            $solicitud->refresh();

            if (! $solicitud->estaPendiente()) {
                $this->rechazarCambio('La solicitud ya fue resuelta.');
            }

            $usuario = $solicitud->user;

            $solicitud->update([
                'estado' => $aprobar ? EstadoSolicitudRol::Aprobada : EstadoSolicitudRol::Rechazada,
                'resuelta_por' => $autor->id,
                'resuelta_en' => now(),
            ]);
            $this->bitacora->registrar(
                $aprobar ? AccionBitacora::SolicitudRolAprobada : AccionBitacora::SolicitudRolRechazada,
                $autor, $usuario, $solicitud->rol, "Solicitud N° {$solicitud->id}: {$solicitud->accion->value}",
            );

            if ($aprobar) {
                $this->aplicar($autor, $usuario, $solicitud->rol, $solicitud->accion);

                if ($solicitud->accion === AccionSolicitudRol::Retirar) {
                    $this->asegurarQueTengaRol($usuario);
                }
                $this->asegurarQueAlguienApruebe();
            }

            $this->habilitarCuentaNueva($autor, $usuario);
        });
    }

    public function cambiarEstado(User $autor, User $usuario, bool $activo): void
    {
        DB::transaction(function () use ($autor, $usuario, $activo) {
            $this->bloquearRoles();
            $usuario->refresh();

            if ($activo && $usuario->pendiente_aprobacion) {
                $this->rechazarCambio('La cuenta no se puede activar hasta que Dirección resuelva sus solicitudes de rol.');
            }
            if ($activo) {
                $this->asegurarQueTengaRol($usuario);
            }

            $usuario->update(['activo' => $activo]);
            $this->asegurarQueAlguienApruebe();

            $this->bitacora->registrar(
                $activo ? AccionBitacora::UsuarioActivado : AccionBitacora::UsuarioDesactivado, $autor, $usuario,
            );
        });
    }

    /**
     * Crea o modifica un rol. Con un permiso sensible queda siempre marcado como delicado.
     *
     * @param  array{nombre: string, descripcion: ?string, delicado: bool}  $datos
     * @param  list<int>  $idsPermisos
     */
    public function guardarRol(User $autor, Rol $rol, array $datos, array $idsPermisos): Rol
    {
        return DB::transaction(function () use ($autor, $rol, $datos, $idsPermisos) {
            $this->bloquearRoles();

            $esNuevo = ! $rol->exists;
            $rol->fill($datos)->save();
            $cambios = $rol->permisos()->sync($idsPermisos);

            $rol->load('permisos');
            $rol->update(['delicado' => $rol->esDelicado()]);

            $this->asegurarQueAlguienApruebe();

            $this->bitacora->registrar(
                $esNuevo ? AccionBitacora::RolCreado : AccionBitacora::RolEditado,
                $autor, null, $rol, $this->describirCambios($rol, $cambios),
            );

            return $rol;
        });
    }

    /**
     * Aplica el cambio si el autor puede hacerlo directamente; si no, lo solicita a Dirección.
     * Devuelve verdadero cuando quedó una solicitud nueva.
     */
    private function aplicarOSolicitar(User $autor, User $usuario, Rol $rol, AccionSolicitudRol $accion): bool
    {
        if ($this->puedeAplicarDirectamente($autor, $usuario, $rol)) {
            $this->aplicar($autor, $usuario, $rol, $accion);

            return false;
        }

        if (! $autor->tienePermiso('roles.solicitar')) {
            $this->rechazarCambio("No tiene permiso para asignar o retirar el rol {$rol->nombre}.");
        }

        $solicitud = SolicitudRol::pendientes()->firstOrCreate(
            ['user_id' => $usuario->id, 'rol_id' => $rol->id, 'accion' => $accion],
            ['estado' => EstadoSolicitudRol::Pendiente, 'solicitada_por' => $autor->id],
        );

        if ($solicitud->wasRecentlyCreated) {
            $this->bitacora->registrar(AccionBitacora::RolSolicitado, $autor, $usuario, $rol, $accion->value);
        }

        return $solicitud->wasRecentlyCreated;
    }

    private function puedeAplicarDirectamente(User $autor, User $usuario, Rol $rol): bool
    {
        if ($autor->tienePermiso('roles.asignar')) {
            return true;
        }

        return ! $autor->is($usuario)
            && ! $rol->esDelicado()
            && $autor->tienePermiso('roles.asignar_no_delicados');
    }

    private function aplicar(User $autor, User $usuario, Rol $rol, AccionSolicitudRol $accion): void
    {
        if ($accion === AccionSolicitudRol::Asignar) {
            $usuario->roles()->syncWithoutDetaching([$rol->id]);
        } else {
            $usuario->roles()->detach($rol->id);
        }
        $usuario->unsetRelation('roles');

        $this->bitacora->registrar(
            $accion === AccionSolicitudRol::Asignar ? AccionBitacora::RolAsignado : AccionBitacora::RolRetirado,
            $autor, $usuario, $rol,
        );
    }

    /**
     * Una cuenta nueva se activa al resolver su última solicitud, si quedó con algún rol.
     */
    private function habilitarCuentaNueva(User $autor, User $usuario): void
    {
        if (! $usuario->pendiente_aprobacion || $usuario->solicitudesRol()->pendientes()->exists()) {
            return;
        }

        $activo = $usuario->roles()->exists();
        $usuario->forceFill(['pendiente_aprobacion' => false, 'activo' => $activo])->save();

        if ($activo) {
            $this->bitacora->registrar(AccionBitacora::UsuarioActivado, $autor, $usuario);
        }
    }

    private function asegurarQueTengaRol(User $usuario): void
    {
        if (! $usuario->roles()->exists()) {
            $this->rechazarCambio('El usuario debe conservar al menos un rol vigente.');
        }
    }

    private function permiso(string $nombre): Closure
    {
        return fn (Builder $permisos) => $permisos->where('nombre', $nombre);
    }

    private function asegurarQueAlguienApruebe(): void
    {
        if (! $this->hayDireccionActiva()) {
            $this->rechazarCambio('Debe quedar al menos un usuario activo con el rol Dirección.');
        }
    }

    /**
     * Serializa los cambios: dos operaciones simultáneas no pueden dejar la plataforma sin Dirección.
     */
    private function bloquearRoles(): void
    {
        Rol::query()->orderBy('id')->lockForUpdate()->pluck('id');
    }

    /**
     * @param  array{attached: array<int>, detached: array<int>, updated: array<int>}  $cambios
     */
    private function describirCambios(Rol $rol, array $cambios): string
    {
        $nombres = fn (array $ids) => Permiso::findMany($ids)->pluck('nombre')->join(', ') ?: 'ninguno';

        return "Rol {$rol->nombre}. Permisos agregados: {$nombres($cambios['attached'])}. "
            ."Permisos retirados: {$nombres($cambios['detached'])}.";
    }

    /**
     * @throws ValidationException
     */
    private function rechazarCambio(string $mensaje): never
    {
        throw ValidationException::withMessages(['roles' => $mensaje]);
    }
}
