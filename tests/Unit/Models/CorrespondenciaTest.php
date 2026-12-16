<?php

namespace Tests\Unit\Models;

use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use App\Models\Correspondencia;
use PHPUnit\Framework\TestCase;

class CorrespondenciaTest extends TestCase
{
    public function test_identifica_la_emitida_por_folio_y_anio(): void
    {
        $oficio = new Correspondencia([
            'sentido' => SentidoCorrespondencia::Emitida, 'clase' => ClaseCorrespondencia::Oficio, 'folio' => 15, 'anio_escolar' => 2026,
        ]);

        $this->assertFalse($oficio->esRecibida());
        $this->assertSame('Oficio N° 15/2026', $oficio->identificacion());
    }

    public function test_identifica_la_recibida_por_su_numero_de_origen(): void
    {
        $recibida = new Correspondencia(['sentido' => SentidoCorrespondencia::Recibida, 'clase' => ClaseCorrespondencia::Memo, 'numero_origen' => '345-A']);

        $this->assertTrue($recibida->esRecibida());
        $this->assertSame('Memo recibido N° 345-A', $recibida->identificacion());
        $this->assertSame('Memo recibido sin número', $recibida->fill(['numero_origen' => null])->identificacion());
    }

    public function test_un_folio_sin_documento_esta_reservado(): void
    {
        $this->assertTrue((new Correspondencia)->estaReservada());
        $this->assertFalse((new Correspondencia(['documento_id' => 1]))->estaReservada());
    }
}
