<?php

namespace App\Enums;

enum TipoRed: string
{
    case Utp = 'Red de UTP';
    case Directores = 'Reunión de Directores';
    case Convivencia = 'Mesa Comunal de Convivencia';
    case General = 'DAEM/SLEP General';
}
