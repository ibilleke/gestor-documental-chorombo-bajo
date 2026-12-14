<?php

namespace App\Policies;

use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\User;

/**
 * Los permisos de un documento dependen de su tipo, su confidencialidad y su autor.
 * Documento::visiblesPara() aplica las mismas reglas de consulta en los listados.
 */
class DocumentoPolicy
{
    /**
     * Incluye la descarga del archivo.
     */
    public function view(User $usuario, Documento $documento): bool
    {
        if ($documento->trashed()) {
            return false;
        }

        // Convivencia es confidencial por definición: la protege su propio permiso sensible, acuerdos.ver.
        // En los demás tipos, la marca exige además el permiso general.
        if ($documento->confidencial
            && $documento->tipo !== TipoDocumento::Convivencia
            && ! $usuario->tienePermiso('documentos.ver_confidenciales')) {
            return false;
        }

        return $usuario->tienePermiso($documento->tipo->permiso('ver'))
            || $this->esPermisoPropio($usuario, $documento);
    }

    public function update(User $usuario, Documento $documento): bool
    {
        return $this->view($usuario, $documento)
            && $usuario->tienePermiso($documento->tipo->permiso('editar'));
    }

    /**
     * Elimina quien registró el documento o quien tiene el permiso del módulo (BRIEF §15, D10).
     */
    public function delete(User $usuario, Documento $documento): bool
    {
        return $this->view($usuario, $documento)
            && ($documento->user_id === $usuario->id || $usuario->tienePermiso($documento->tipo->permiso('eliminar')));
    }

    /**
     * Cada persona consulta sus propias solicitudes de permiso administrativo, aunque no vea las demás.
     */
    private function esPermisoPropio(User $usuario, Documento $documento): bool
    {
        return $documento->tipo === TipoDocumento::PermisoAdministrativo
            && $usuario->tienePermiso('permisos_administrativos.crear')
            && ($documento->user_id === $usuario->id
                || $documento->permisoAdministrativo?->funcionario->user_id === $usuario->id);
    }
}
