<?php

namespace Tests\Unit\Rules;

use App\Rules\RunValido;
use PHPUnit\Framework\TestCase;

class RunValidoTest extends TestCase
{
    private function falla(mixed $valor): bool
    {
        $falla = false;
        (new RunValido)->validate('run', $valor, function () use (&$falla) {
            $falla = true;
        });

        return $falla;
    }

    public function test_acepta_un_run_correcto_y_rechaza_los_demas_valores(): void
    {
        $this->assertFalse($this->falla('12.345.678-5'));

        foreach (['12.345.678-9', '', null, 123456785, ['12.345.678-5']] as $valor) {
            $this->assertTrue($this->falla($valor), json_encode($valor));
        }
    }
}
