<?php

namespace App\Enums;

enum TipoAcuerdo: string
{
    case Acuerdo = 'Acuerdo';
    case Entrevista = 'Entrevista';
    case Expediente = 'Expediente';
    case ActivacionProtocolo = 'Activación de protocolo';
}
