<?php

namespace App\Enums;

enum EstadoSolicitudRol: string
{
    case Pendiente = 'Pendiente';
    case Aprobada = 'Aprobada';
    case Rechazada = 'Rechazada';
}
