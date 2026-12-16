<?php

namespace App\Enums;

enum TipoAcuerdo: string
{
    case Acuerdo = 'Acuerdo';
    case Entrevista = 'Entrevista';
    case Expediente = 'Expediente';
    case ActivacionProtocolo = 'Activación de protocolo';
    case Derivacion = 'Derivación a organismo externo';

    /**
     * Los acuerdos y las entrevistas llevan la firma del apoderado.
     */
    public function seFirma(): bool
    {
        return in_array($this, [self::Acuerdo, self::Entrevista], true);
    }
}
