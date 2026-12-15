<?php

namespace App\Policies;

use App\Models\User;

/**
 * Acciones sobre el módulo. Las de cada permiso están en DocumentoPolicy.
 */
class PermisoAdministrativoPolicy
{
    /**
     * Quien solo solicita ve el listado con sus propios permisos.
     */
    public function viewAny(User $usuario): bool
    {
        return $usuario->tienePermiso('permisos_administrativos.ver')
            || $usuario->tienePermiso('permisos_administrativos.crear');
    }

    public function create(User $usuario): bool
    {
        return $usuario->tienePermiso('permisos_administrativos.crear');
    }

    /**
     * Registrar el permiso de otra persona, por ejemplo, de un asistente sin cuenta (BRIEF §15, D13).
     */
    public function registrarDeOtros(User $usuario): bool
    {
        return $this->create($usuario) && $usuario->tienePermiso('permisos_administrativos.editar');
    }
}
