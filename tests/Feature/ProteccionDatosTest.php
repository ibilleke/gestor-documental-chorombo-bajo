<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProteccionDatosTest extends TestCase
{
    use RefreshDatabase;

    private function completar(array $cambios = []): void
    {
        config(['proteccion_datos' => [
            ...config('proteccion_datos'),
            'publicada' => true, 'actualizada' => '14-12-2026', 'responsable' => 'Sostenedor ficticio', 'representante' => 'Persona Ficticia',
            'domicilio' => 'Calle Ficticia 123', 'correo' => 'datos@ejemplo.cl', 'conservacion' => 'Plazo ficticio de prueba', 'alojamiento' => 'Servidor ficticio',
            ...$cambios,
        ]]);
    }

    private function enProduccion(): void
    {
        $this->app['env'] = 'production';
    }

    public function test_cualquier_persona_la_lee_sin_iniciar_sesion(): void
    {
        $this->completar();
        $this->enProduccion();

        $this->get(route('proteccion-datos'))->assertOk()
            ->assertSee(['Sostenedor ficticio', 'Persona Ficticia', 'Calle Ficticia 123', 'datos@ejemplo.cl', 'Plazo ficticio de prueba', 'Servidor ficticio'])
            ->assertDontSee('Borrador')->assertDontSee('[Por definir]');
        $this->get(route('login'))->assertSee(route('proteccion-datos'));
    }

    public function test_el_borrador_no_se_muestra_en_produccion(): void
    {
        $this->get(route('proteccion-datos'))->assertOk()->assertSee('Borrador')->assertSee('[Por definir]');

        $this->enProduccion();
        $this->get(route('proteccion-datos'))->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee(route('proteccion-datos'));
    }

    public function test_no_se_publica_si_falta_un_dato_o_la_autorizacion(): void
    {
        $this->enProduccion();

        foreach (['publicada' => false, 'actualizada' => null, 'responsable' => '', 'representante' => null, 'domicilio' => null, 'correo' => '', 'conservacion' => null, 'alojamiento' => ' '] as $dato => $valor) {
            $this->completar([$dato => $valor]);
            $this->get(route('proteccion-datos'))->assertNotFound();
        }
    }

    public function test_tambien_se_abre_desde_la_plataforma(): void
    {
        $this->seed();

        $this->actingAs(User::firstWhere('email', 'docente@ejemplo.cl'))->get(route('panel'))->assertSee(route('proteccion-datos'));
        $this->get(route('proteccion-datos'))->assertOk();
    }
}
