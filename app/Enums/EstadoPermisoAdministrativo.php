<?php

namespace App\Enums;

enum EstadoPermisoAdministrativo: string
{
    case Pendiente = 'Pendiente de V°B°';
    case Aprobado = 'Aprobado';
    case Rechazado = 'Rechazado';
}
