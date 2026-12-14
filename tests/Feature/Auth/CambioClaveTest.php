<?php

namespace Tests\Feature\Auth;

use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CambioClaveTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE_NUEVA = 'Clave-Propia-2026';

    /**
     * @return array<string, string>
     */
    private function datos(string $actual = 'password', string $nueva = self::CLAVE_NUEVA): array
    {
        return ['clave_actual' => $actual, 'password' => $nueva, 'password_confirmation' => $nueva];
    }

    private function conClaveAjena(): User
    {
        return User::factory()->create(['debe_cambiar_clave' => true]);
    }

    public function test_una_cuenta_creada_por_otra_persona_debe_cambiar_la_clave(): void
    {
        $this->seed();
        $this->actingAs(User::firstWhere('email', 'administracion@ejemplo.cl'))->post(route('usuarios.store'), [
            'name' => 'Persona Nueva', 'email' => 'nueva@ejemplo.cl',
            'password' => 'Clave-Inicial-2026', 'password_confirmation' => 'Clave-Inicial-2026',
            'roles' => [Rol::firstWhere('nombre', 'Docente')->id],
        ])->assertSessionHasNoErrors();
        $this->post(route('logout'));

        $this->post(route('login.store'), ['email' => 'nueva@ejemplo.cl', 'password' => 'Clave-Inicial-2026']);
        $this->get(route('panel'))->assertRedirect(route('clave.edit'));

        $this->put(route('clave.update'), $this->datos('Clave-Inicial-2026'))->assertRedirect(route('panel'));
        $this->get(route('panel'))->assertOk()->assertSee('Su contraseña fue cambiada correctamente.');
    }

    public function test_no_se_accede_a_ningun_modulo_antes_de_cambiarla(): void
    {
        $this->seed();
        $direccion = User::firstWhere('email', 'direccion@ejemplo.cl');
        $direccion->forceFill(['debe_cambiar_clave' => true])->save();
        $this->actingAs($direccion);

        foreach (['panel', 'usuarios.index', 'roles.index', 'solicitudes-rol.index'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('clave.edit'));
        }
        $this->post(route('roles.store'), ['nombre' => 'Rol indebido'])->assertRedirect(route('clave.edit'));
        $this->assertDatabaseMissing('roles', ['nombre' => 'Rol indebido']);
    }

    public function test_puede_ver_la_pantalla_y_cerrar_sesion(): void
    {
        $this->actingAs($this->conClaveAjena())->get(route('clave.edit'))
            ->assertOk()->assertSee('Otra persona creó su contraseña actual');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_exige_la_clave_actual_correcta(): void
    {
        $usuario = $this->conClaveAjena();

        $this->actingAs($usuario)->put(route('clave.update'), $this->datos('incorrecta'))
            ->assertSessionHasErrors(['clave_actual' => 'La contraseña es incorrecta.']);

        $this->assertTrue($usuario->fresh()->debe_cambiar_clave);
        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
    }

    public function test_no_se_puede_conservar_la_misma_clave(): void
    {
        $usuario = User::factory()->create(['password' => self::CLAVE_NUEVA, 'debe_cambiar_clave' => true]);

        $this->actingAs($usuario)->put(route('clave.update'), $this->datos(self::CLAVE_NUEVA))
            ->assertSessionHasErrors(['password' => 'La contraseña nueva debe ser distinta de la actual.']);

        $this->assertTrue($usuario->fresh()->debe_cambiar_clave);
    }

    public function test_valida_la_seguridad_y_la_confirmacion(): void
    {
        $this->actingAs($this->conClaveAjena());

        $this->put(route('clave.update'), $this->datos(nueva: 'corta1'))->assertSessionHasErrors('password');
        $this->put(route('clave.update'), [...$this->datos(), 'password_confirmation' => 'otra'])->assertSessionHasErrors('password');
    }

    public function test_cualquier_usuario_cambia_su_clave_y_queda_en_la_bitacora_sin_el_valor(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->get(route('panel'))->assertSee(route('clave.edit'));
        $this->put(route('clave.update'), $this->datos())->assertRedirect(route('panel'));

        $this->assertTrue(Hash::check(self::CLAVE_NUEVA, $usuario->fresh()->password));
        $this->get(route('panel'))->assertOk();

        $registro = Bitacora::sole();
        $this->assertSame(AccionBitacora::ClaveCambiada, $registro->accion);
        $this->assertNull($registro->detalle);
    }

    public function test_restablecer_la_clave_de_otra_persona_exige_cambiarla(): void
    {
        $this->seed();
        $docente = User::firstWhere('email', 'docente@ejemplo.cl');
        $this->actingAs(User::firstWhere('email', 'administracion@ejemplo.cl'));

        // Editar solo el nombre no lo exige
        $this->put(route('usuarios.update', $docente), ['name' => 'Otro Nombre', 'email' => $docente->email]);
        $this->assertFalse($docente->fresh()->debe_cambiar_clave);

        $this->put(route('usuarios.update', $docente), [
            'name' => 'Otro Nombre', 'email' => $docente->email,
            'password' => self::CLAVE_NUEVA, 'password_confirmation' => self::CLAVE_NUEVA,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($docente->fresh()->debe_cambiar_clave);
    }

    public function test_la_clave_propia_no_se_cambia_desde_usuarios_sin_indicar_la_actual(): void
    {
        $this->seed();
        $administracion = User::firstWhere('email', 'administracion@ejemplo.cl');
        $this->actingAs($administracion);

        $this->get(route('usuarios.edit', $administracion))->assertOk()->assertDontSee('Repetir contraseña nueva');
        $this->put(route('usuarios.update', $administracion), [
            'name' => $administracion->name, 'email' => $administracion->email,
            'password' => self::CLAVE_NUEVA, 'password_confirmation' => self::CLAVE_NUEVA,
        ])->assertSessionHasErrors('password');

        $this->assertSame($administracion->password, $administracion->fresh()->password);
    }

    public function test_un_invitado_no_accede_al_cambio_de_clave(): void
    {
        $this->get(route('clave.edit'))->assertRedirect(route('login'));
        $this->put(route('clave.update'), $this->datos())->assertRedirect(route('login'));
    }
}
