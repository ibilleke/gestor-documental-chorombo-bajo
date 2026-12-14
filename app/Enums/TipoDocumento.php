<?php

namespace App\Enums;

enum TipoDocumento: string
{
    case Correspondencia = 'Correspondencia';
    case PermisoAdministrativo = 'Permiso administrativo';
    case Citacion = 'Citación';
    case Convivencia = 'Convivencia';
    case ReunionComunal = 'Reunión comunal';

    /**
     * Nombre del permiso del catálogo para una acción sobre este tipo: permiso('ver') => 'citaciones.ver'.
     */
    public function permiso(string $accion): string
    {
        return match ($this) {
            self::Correspondencia => 'correspondencia',
            self::PermisoAdministrativo => 'permisos_administrativos',
            self::Citacion => 'citaciones',
            self::Convivencia => 'acuerdos',
            self::ReunionComunal => 'reuniones',
        }.'.'.$accion;
    }
}
