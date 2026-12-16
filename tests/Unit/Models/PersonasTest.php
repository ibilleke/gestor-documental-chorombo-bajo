<?php

namespace Tests\Unit\Models;

use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\Funcionario;
use PHPUnit\Framework\TestCase;

class PersonasTest extends TestCase
{
    public function test_todas_las_fichas_guardan_el_run_en_un_solo_formato(): void
    {
        foreach ([Funcionario::class, Estudiante::class, Apoderado::class] as $clase) {
            $persona = new $clase(['run' => ' 12.345.678-5 ', 'activo' => 1]);

            $this->assertSame('12345678-5', $persona->run);
            $this->assertSame('12.345.678-5', $persona->runFormateado());
            $this->assertTrue($persona->activo);
        }
    }

    public function test_los_dias_disponibles_descuentan_solo_los_aprobados(): void
    {
        $funcionario = (new Funcionario)->forceFill(['dias_permiso_anuales' => 6, 'dias_aprobados' => '2.5', 'dias_pendientes' => '1']);

        $this->assertSame(3.5, $funcionario->diasDisponibles());
    }

    public function test_sin_permisos_en_el_anio_conserva_todos_sus_dias(): void
    {
        $funcionario = (new Funcionario)->forceFill(['dias_permiso_anuales' => 6, 'dias_aprobados' => null, 'dias_pendientes' => null]);

        $this->assertSame(0.0, $funcionario->dias_pendientes);
        $this->assertSame(6.0, $funcionario->diasDisponibles());
    }

    public function test_el_saldo_es_negativo_si_se_redujeron_los_dias_anuales(): void
    {
        $this->assertSame(-1.0, (new Funcionario)->forceFill(['dias_permiso_anuales' => 2, 'dias_aprobados' => 3])->diasDisponibles());
    }
}
