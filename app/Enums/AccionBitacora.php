<?php

namespace App\Enums;

enum AccionBitacora: string
{
    case AccesoDenegado = 'acceso_denegado';
    case UsuarioCreado = 'usuario_creado';
    case UsuarioEditado = 'usuario_editado';
    case UsuarioActivado = 'usuario_activado';
    case UsuarioDesactivado = 'usuario_desactivado';
    case ClaveCambiada = 'clave_cambiada';
    case DocumentoRegistrado = 'documento_registrado';
    case DocumentoEditado = 'documento_editado';
    case DocumentoArchivoAdjuntado = 'documento_archivo_adjuntado';
    case DocumentoConsultado = 'documento_consultado';
    case DocumentoDescargado = 'documento_descargado';
    case DocumentoEliminado = 'documento_eliminado';
    case DocumentoRestaurado = 'documento_restaurado';
    case PermisoAprobado = 'permiso_aprobado';
    case PermisoRechazado = 'permiso_rechazado';
    case FolioReservado = 'folio_reservado';
    case CitacionEstadoCambiado = 'citacion_estado_cambiado';
    case PersonaRegistrada = 'persona_registrada';
    case PersonaEditada = 'persona_editada';
    case ApoderadoCambiado = 'apoderado_cambiado';
    case RolCreado = 'rol_creado';
    case RolEditado = 'rol_editado';
    case RolAsignado = 'rol_asignado';
    case RolRetirado = 'rol_retirado';
    case RolSolicitado = 'rol_solicitado';
    case SolicitudRolAprobada = 'solicitud_rol_aprobada';
    case SolicitudRolRechazada = 'solicitud_rol_rechazada';

    /**
     * Los registros de gestión de roles y los cambios de apoderado solo los ve Dirección (BRIEF §5).
     */
    public function esReservada(): bool
    {
        return match ($this) {
            self::AccesoDenegado,
            self::UsuarioCreado,
            self::UsuarioEditado,
            self::UsuarioActivado,
            self::UsuarioDesactivado,
            self::ClaveCambiada,
            self::DocumentoRegistrado,
            self::DocumentoEditado,
            self::FolioReservado,
            self::PermisoAprobado,
            self::PermisoRechazado,
            self::CitacionEstadoCambiado,
            self::PersonaRegistrada,
            self::PersonaEditada,
            self::DocumentoArchivoAdjuntado,
            self::DocumentoConsultado,
            self::DocumentoDescargado,
            self::DocumentoRestaurado,
            self::DocumentoEliminado => false,
            default => true,
        };
    }

    /**
     * Texto para la interfaz: 'documento_registrado' => 'Documento registrado'.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::DocumentoArchivoAdjuntado => 'Archivo adjuntado',
            self::ClaveCambiada => 'Contraseña cambiada',
            self::CitacionEstadoCambiado => 'Estado de la citación cambiado',
            self::ApoderadoCambiado => 'Apoderado del estudiante cambiado',
            default => ucfirst(str_replace('_', ' ', $this->value)),
        };
    }
}
