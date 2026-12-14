<?php

namespace App\Policies;

use App\Models\Rol;
use App\Models\User;

class RolPolicy
{
    public function viewAny(User $autor): bool
    {
        return $autor->tienePermiso('roles.configurar');
    }

    public function create(User $autor): bool
    {
        return $autor->tienePermiso('roles.configurar');
    }

    public function update(User $autor, Rol $rol): bool
    {
        return $autor->tienePermiso('roles.configurar');
    }
}
