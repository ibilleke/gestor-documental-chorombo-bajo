<?php

namespace App\Support;

/**
 * Estado de la página de protección de datos personales (PROTECCION_DATOS.md, B3).
 */
class ProteccionDatos
{
    private const OBLIGATORIOS = ['actualizada', 'responsable', 'representante', 'domicilio', 'correo', 'conservacion', 'alojamiento'];

    /**
     * No basta con activarla: sin todos los datos exigidos, sigue siendo un borrador.
     */
    public static function publicada(): bool
    {
        return config('proteccion_datos.publicada')
            && array_all(self::OBLIGATORIOS, fn (string $dato) => filled(config("proteccion_datos.{$dato}")));
    }

    /**
     * El borrador se puede revisar en desarrollo, pero nunca se muestra en producción.
     */
    public static function visible(): bool
    {
        return self::publicada() || ! app()->isProduction();
    }
}
