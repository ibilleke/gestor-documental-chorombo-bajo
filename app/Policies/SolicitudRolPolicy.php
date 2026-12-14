<?php

namespace App\Policies;

use App\Models\SolicitudRol;
use App\Models\User;

class SolicitudRolPolicy
{
    public function viewAny(User $autor): bool
    {
        return $autor->tienePermiso('roles.asignar');
    }

    /**
     * Nadie resuelve su propia solicitud (BRIEF §5).
     */
    public function resolver(User $autor, SolicitudRol $solicitud): bool
    {
        return $autor->tienePermiso('roles.asignar')
            && $solicitud->solicitada_por !== $autor->id;
    }
}
