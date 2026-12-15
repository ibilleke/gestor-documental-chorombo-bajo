<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use App\Models\Rol;
use App\Models\User;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Primera cuenta de una instalación nueva (documentos/MANUAL_TECNICO.md).
 */
class CrearCuentaDireccionTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Provisoria-Ficticia-1';

    private function cargarRoles(): void
    {
        $this->seed([PermisoSeeder::class, RolSeeder::class]);
    }

    private function ejecutar(string $correo = 'primera@ejemplo.cl', string $clave = self::CLAVE, string $repeticion = self::CLAVE)
    {
        return $this->artisan('usuarios:crear-direccion')
            ->expectsQuestion('Nombre de la persona', 'Persona Ficticia')
            ->expectsQuestion('Correo electrónico', $correo)
            ->expectsQuestion('Contraseña provisoria (mínimo 12 caracteres, con letras y números)', $clave)
            ->expectsQuestion('Repita la contraseña provisoria', $repeticion);
    }

    public function test_crea_la_primera_cuenta_aunque_el_rol_tenga_otro_nombre(): void
    {
        $this->cargarRoles();
        Rol::firstWhere('nombre', 'Dirección')->update(['nombre' => 'Directora']);

        $this->ejecutar()->assertSuccessful();

        $usuario = User::sole();
        $this->assertSame(['Directora'], $usuario->roles->pluck('nombre')->all());
        $this->assertSame(
            [AccionBitacora::UsuarioCreado, AccionBitacora::RolAsignado],
            Bitacora::orderBy('id')->get()->pluck('accion')->all(),
        );

        // Ingresa y debe reemplazar la contraseña provisoria
        $this->post(route('login.store'), ['email' => 'primera@ejemplo.cl', 'password' => self::CLAVE]);
        $this->assertAuthenticatedAs($usuario);
        $this->assertTrue($usuario->debe_cambiar_clave);
    }

    public function test_no_crea_otra_si_ya_hay_una_activa(): void
    {
        $this->seed();
        $total = User::count();

        $this->artisan('usuarios:crear-direccion')->expectsOutputToContain('Ya hay una cuenta de Dirección activa')->assertFailed();
        $this->assertSame($total, User::count());
    }

    public function test_rechaza_datos_invalidos(): void
    {
        $this->cargarRoles();

        $this->ejecutar(correo: 'sin-arroba')->assertFailed();
        $this->ejecutar(clave: 'corta1', repeticion: 'corta1')->assertFailed();
        $this->ejecutar(repeticion: 'Otra-Ficticia-123')->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_avisa_si_faltan_los_roles(): void
    {
        $this->ejecutar()->expectsOutputToContain('Falta cargar los roles base')->assertFailed();
        $this->assertSame(0, User::count());
    }
}
