<?php

namespace App\Enums;

enum EstadoCitacion: string
{
    case Programada = 'Programada';
    case Asistio = 'Asistió';
    case NoAsistio = 'No asistió / Justificada';
    case Reprogramada = 'Reprogramada';
}
