<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $autor): bool
    {
        return $autor->tienePermiso('usuarios.ver');
    }

    public function create(User $autor): bool
    {
        return $autor->tienePermiso('usuarios.crear');
    }

    /**
     * Cambiar el correo o la contraseña de otra cuenta permite entrar con ella. Por eso,
     * las cuentas con un rol delicado solo las edita su titular o quien asigna cualquier rol.
     */
    public function update(User $autor, User $usuario): bool
    {
        if (! $autor->tienePermiso('usuarios.editar')) {
            return false;
        }

        return $autor->is($usuario)
            || $autor->tienePermiso('roles.asignar')
            || ! $usuario->tieneRolDelicado();
    }

    public function cambiarEstado(User $autor, User $usuario): bool
    {
        return ! $autor->is($usuario) && $this->update($autor, $usuario);
    }

    public function cambiarRoles(User $autor, User $usuario): bool
    {
        return $autor->tienePermiso('roles.asignar')
            || $autor->tienePermiso('roles.asignar_no_delicados')
            || $autor->tienePermiso('roles.solicitar');
    }
}
