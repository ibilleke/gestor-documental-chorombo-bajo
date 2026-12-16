<?php

namespace App\Policies;

use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\User;

/**
 * Los permisos de un documento dependen de su tipo, su confidencialidad y, en los permisos administrativos, de su titular.
 * Documento::visiblesPara() aplica las mismas reglas de consulta en los listados.
 */
class DocumentoPolicy
{
    /**
     * El buscador general es para quien consulta al menos un módulo. Docentes y apoderados no lo usan (DESIGN §4).
     */
    public function viewAny(User $usuario): bool
    {
        return array_any(TipoDocumento::cases(), fn (TipoDocumento $tipo) => $usuario->tienePermiso($tipo->permiso('ver')));
    }

    /**
     * El título de un documento confidencial puede incluir el nombre de un estudiante (BRIEF §15, D10).
     * Se usa en la bitácora y en la papelera, que también muestran documentos eliminados.
     */
    public function verTitulo(User $usuario, Documento $documento): bool
    {
        // Convivencia es confidencial por definición: la protege su propio permiso sensible, acuerdos.ver.
        // En los demás tipos, la marca exige además el permiso general.
        return ! $documento->confidencial
            || $usuario->tienePermiso($documento->tipo === TipoDocumento::Convivencia ? 'acuerdos.ver' : 'documentos.ver_confidenciales');
    }

    /**
     * Incluye la descarga del archivo.
     */
    public function view(User $usuario, Documento $documento): bool
    {
        if ($documento->trashed() || ! $this->verTitulo($usuario, $documento)) {
            return false;
        }

        return $usuario->tienePermiso($documento->tipo->permiso('ver'))
            || $this->esPermisoPropio($usuario, $documento);
    }

    /**
     * Un permiso administrativo resuelto no cambia: se perdería lo que aprobó Dirección.
     */
    public function update(User $usuario, Documento $documento): bool
    {
        return $this->view($usuario, $documento)
            && $usuario->tienePermiso($documento->tipo->permiso('editar'))
            && ! $this->estaResuelto($documento);
    }

    /**
     * Adjuntar o reemplazar el archivo. El respaldo firmado de un permiso puede llegar después de
     * aprobarlo; quien lo solicitó también lo adjunta mientras está pendiente.
     */
    public function adjuntar(User $usuario, Documento $documento): bool
    {
        return $this->view($usuario, $documento)
            && ($usuario->tienePermiso($documento->tipo->permiso('editar'))
                || ($this->esPermisoPropio($usuario, $documento) && ! $this->estaResuelto($documento)));
    }

    /**
     * V°B° de Dirección. Nadie resuelve su propio permiso (BRIEF §15, D4).
     */
    public function resolver(User $usuario, Documento $documento): bool
    {
        return $documento->tipo === TipoDocumento::PermisoAdministrativo
            && $this->view($usuario, $documento)
            && $usuario->tienePermiso('permisos_administrativos.aprobar')
            && ! $this->estaResuelto($documento)
            && ! $this->esPermisoPropio($usuario, $documento);
    }

    /**
     * Elimina quien tiene el permiso del módulo; haber registrado el documento no basta (BRIEF §15, R4).
     * Nadie elimina su propio permiso ya resuelto, salvo quien aprueba: de otro modo, recuperaría sus días.
     */
    public function delete(User $usuario, Documento $documento): bool
    {
        return $this->view($usuario, $documento)
            && $usuario->tienePermiso($documento->tipo->permiso('eliminar'))
            && (! $this->estaResuelto($documento)
                || ! $this->esPermisoPropio($usuario, $documento)
                || $usuario->tienePermiso('permisos_administrativos.aprobar'));
    }

    /**
     * Cada persona consulta sus propias solicitudes de permiso administrativo, aunque no vea las demás.
     */
    private function esPermisoPropio(User $usuario, Documento $documento): bool
    {
        return $documento->tipo === TipoDocumento::PermisoAdministrativo
            && $usuario->tienePermiso('permisos_administrativos.crear')
            && $documento->permisoAdministrativo?->funcionario->user_id === $usuario->id;
    }

    private function estaResuelto(Documento $documento): bool
    {
        return $documento->tipo === TipoDocumento::PermisoAdministrativo
            && $documento->permisoAdministrativo?->estaPendiente() === false;
    }
}
