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
     * Ruta del listado de su módulo, o la de inicio si el módulo todavía no tiene pantallas.
     */
    public function rutaListado(): string
    {
        return match ($this) {
            self::Correspondencia => 'correspondencia.index',
            self::PermisoAdministrativo => 'permisos-administrativos.index',
            self::Convivencia => 'convivencia.index',
            self::Citacion => 'citaciones.index',
            self::ReunionComunal => 'reuniones.index',
            default => 'panel',
        };
    }

    /**
     * Nombre del módulo, como aparece en el menú.
     */
    public function modulo(): string
    {
        return match ($this) {
            self::PermisoAdministrativo => 'Permisos administrativos',
            self::Citacion => 'Citaciones',
            self::ReunionComunal => 'Reuniones comunales',
            default => $this->value,
        };
    }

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
