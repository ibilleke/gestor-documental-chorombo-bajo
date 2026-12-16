<?php

namespace Tests\Unit\Support;

use App\Support\ProteccionDatos;
use Tests\TestCase;

class ProteccionDatosTest extends TestCase
{
    private const DATOS = ['actualizada', 'responsable', 'representante', 'domicilio', 'correo', 'conservacion', 'alojamiento'];

    private function completar(): void
    {
        config(['proteccion_datos.publicada' => true]);
        foreach (self::DATOS as $dato) {
            config(["proteccion_datos.{$dato}" => 'Dato ficticio']);
        }
    }

    public function test_se_publica_solo_con_todos_los_datos(): void
    {
        $this->completar();
        $this->assertTrue(ProteccionDatos::publicada());

        foreach (self::DATOS as $dato) {
            $this->completar();
            config(["proteccion_datos.{$dato}" => ' ']);
            $this->assertFalse(ProteccionDatos::publicada(), $dato);
        }
    }

    public function test_no_se_publica_si_no_esta_activada(): void
    {
        $this->completar();
        config(['proteccion_datos.publicada' => false]);

        $this->assertFalse(ProteccionDatos::publicada());
    }

    public function test_el_borrador_no_se_muestra_en_produccion(): void
    {
        config(['proteccion_datos.publicada' => false]);
        $this->assertTrue(ProteccionDatos::visible());

        $this->app['env'] = 'production';
        $this->assertFalse(ProteccionDatos::visible());

        $this->completar();
        $this->assertTrue(ProteccionDatos::visible());
    }
}
