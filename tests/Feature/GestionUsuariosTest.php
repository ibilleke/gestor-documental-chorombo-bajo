<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\AccionSolicitudRol;
use App\Models\Bitacora;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GestionUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Clave-Ficticia-2026';

    private const GESTION_CUENTAS = ['usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'roles.asignar_no_delicados', 'roles.solicitar'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    /**
     * Dirección puede configurar los roles. Estas pruebas cubren esa posibilidad, aunque el rol no traiga el permiso al instalar.
     */
    private function conceder(string $rol, string ...$permisos): void
    {
        Rol::firstWhere('nombre', $rol)->permisos()->syncWithoutDetaching(Permiso::whereIn('nombre', $permisos)->pluck('id'));
    }

    private function rol(string $nombre): Rol
    {
        return Rol::firstWhere('nombre', $nombre);
    }

    /**
     * @param  list<string>  $roles
     * @return array<string, mixed>
     */
    private function datosNuevos(array $roles): array
    {
        return [
            'name' => 'Persona Nueva',
            'email' => 'nueva@ejemplo.cl',
            'password' => self::CLAVE,
            'password_confirmation' => self::CLAVE,
            'roles' => Rol::whereIn('nombre', $roles)->pluck('id')->all(),
        ];
    }

    public function test_solo_los_roles_con_permiso_ven_usuarios(): void
    {
        $this->actingAs($this->usuario('direccion'))->get(route('usuarios.index'))->assertOk();

        foreach (['administracion', 'secretaria', 'utp', 'convivencia', 'docente', 'apoderado'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo))->get(route('usuarios.index'))->assertForbidden();
        }
    }

    public function test_un_acceso_denegado_muestra_la_pagina_403_y_queda_en_la_bitacora(): void
    {
        $secretaria = $this->usuario('secretaria');

        $this->actingAs($secretaria)->get('/usuarios')
            ->assertForbidden()
            ->assertSee('No tiene permiso para ver esta página.');

        $registro = Bitacora::sole();
        $this->assertSame(AccionBitacora::AccesoDenegado, $registro->accion);
        $this->assertSame($secretaria->id, $registro->user_id);
        $this->assertSame('GET /usuarios', $registro->detalle);
        $this->assertFalse($registro->reservado);
    }

    public function test_administracion_crea_un_usuario_activo_con_un_rol_no_delicado(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $this->actingAs($this->usuario('administracion'))
            ->post(route('usuarios.store'), $this->datosNuevos(['Docente']))
            ->assertRedirect(route('usuarios.index'));

        $nuevo = $this->usuario('nueva');
        $this->assertTrue($nuevo->activo);
        $this->assertSame(['Docente'], $nuevo->roles->pluck('nombre')->all());
        $this->assertTrue(Hash::check(self::CLAVE, $nuevo->password));
        $this->assertSame(0, SolicitudRol::count());
    }

    public function test_un_usuario_nuevo_con_rol_delicado_queda_inactivo_hasta_la_aprobacion(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $administracion = $this->usuario('administracion');
        $this->actingAs($administracion)->post(route('usuarios.store'), $this->datosNuevos(['Convivencia Escolar']));

        $nuevo = $this->usuario('nueva');
        $this->assertFalse($nuevo->activo);
        $this->assertTrue($nuevo->pendiente_aprobacion);
        $this->assertCount(0, $nuevo->roles);

        // Administración no puede activarlo antes
        $this->put(route('usuarios.estado.update', $nuevo), ['activo' => 1])->assertSessionHasErrors('roles');
        $this->assertFalse($nuevo->fresh()->activo);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $nuevo->email, 'password' => self::CLAVE])
            ->assertSessionHasErrors(['email' => 'Su cuenta está pendiente de aprobación por Dirección.']);

        $this->actingAs($this->usuario('direccion'))->put(route('solicitudes-rol.aprobar', SolicitudRol::sole()));

        $nuevo->refresh();
        $this->assertTrue($nuevo->activo);
        $this->assertFalse($nuevo->pendiente_aprobacion);
        $this->assertSame(['Convivencia Escolar'], $nuevo->roles->pluck('nombre')->all());
    }

    public function test_una_cuenta_nueva_rechazada_sigue_inactiva_y_no_se_activa_sin_roles(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $this->actingAs($this->usuario('administracion'))
            ->post(route('usuarios.store'), $this->datosNuevos(['Administración']));
        $this->actingAs($this->usuario('direccion'))->put(route('solicitudes-rol.rechazar', SolicitudRol::sole()));

        $nuevo = $this->usuario('nueva');
        $this->assertFalse($nuevo->activo);
        $this->assertCount(0, $nuevo->roles);

        $this->put(route('usuarios.estado.update', $nuevo), ['activo' => 1])->assertSessionHasErrors('roles');
        $this->assertFalse($nuevo->fresh()->activo);
    }

    public function test_direccion_crea_un_usuario_con_rol_delicado_sin_aprobacion(): void
    {
        $this->actingAs($this->usuario('direccion'))
            ->post(route('usuarios.store'), $this->datosNuevos(['Dirección']));

        $this->assertTrue($this->usuario('nueva')->activo);
        $this->assertSame(0, SolicitudRol::count());
    }

    public function test_el_usuario_debe_tener_al_menos_un_rol(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $this->actingAs($this->usuario('administracion'))
            ->post(route('usuarios.store'), $this->datosNuevos([]))
            ->assertSessionHasErrors(['roles' => 'Seleccione al menos un rol.']);

        $this->assertDatabaseMissing('users', ['email' => 'nueva@ejemplo.cl']);

        $this->put(route('usuarios.roles.update', $this->usuario('docente')), [])->assertSessionHasErrors('roles');
        $this->assertCount(1, $this->usuario('docente')->roles);
    }

    public function test_valida_correo_unico_y_contrasena_segura(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $this->actingAs($this->usuario('administracion'))
            ->post(route('usuarios.store'), [
                ...$this->datosNuevos(['Docente']),
                'email' => 'docente@ejemplo.cl',
                'password' => 'corta',
                'password_confirmation' => 'corta',
            ])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_el_formulario_no_permite_activar_la_cuenta_ni_saltar_la_aprobacion(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $this->actingAs($this->usuario('administracion'))->post(route('usuarios.store'), [
            ...$this->datosNuevos(['Convivencia Escolar']), 'activo' => 1, 'pendiente_aprobacion' => 0,
        ]);

        $this->assertFalse($this->usuario('nueva')->activo);
        $this->assertTrue($this->usuario('nueva')->pendiente_aprobacion);
    }

    public function test_administracion_edita_una_cuenta_sin_rol_delicado(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $docente = $this->usuario('docente');
        $claveAnterior = $docente->password;

        $this->actingAs($this->usuario('administracion'))
            ->put(route('usuarios.update', $docente), ['name' => 'Nombre Corregido', 'email' => $docente->email, 'password' => ''])
            ->assertSessionHasNoErrors();

        $docente->refresh();
        $this->assertSame('Nombre Corregido', $docente->name);
        $this->assertSame($claveAnterior, $docente->password);
        $this->assertSame('Campos: name', Bitacora::firstWhere('accion', AccionBitacora::UsuarioEditado)->detalle);
    }

    public function test_administracion_no_puede_tomar_el_control_de_una_cuenta_con_rol_delicado(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $this->actingAs($this->usuario('administracion'));

        foreach (['direccion', 'convivencia', 'utp.convivencia'] as $prefijo) {
            $objetivo = $this->usuario($prefijo);

            $this->put(route('usuarios.update', $objetivo), [
                'name' => $objetivo->name, 'email' => 'otro@ejemplo.cl',
                'password' => self::CLAVE, 'password_confirmation' => self::CLAVE,
            ])->assertForbidden();
            $this->put(route('usuarios.estado.update', $objetivo), ['activo' => 0])->assertForbidden();

            $this->assertSame($objetivo->password, $objetivo->fresh()->password);
            $this->assertTrue($objetivo->fresh()->activo);
        }
    }

    public function test_administracion_asigna_de_inmediato_un_rol_no_delicado(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $docente = $this->usuario('docente');

        $this->actingAs($this->usuario('administracion'))->put(route('usuarios.roles.update', $docente), [
            'roles' => [$this->rol('Docente')->id, $this->rol('Secretaría')->id],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['Docente', 'Secretaría'], $docente->fresh()->roles->pluck('nombre')->all());
        $this->assertSame(0, SolicitudRol::count());
    }

    public function test_administracion_solo_solicita_un_rol_delicado_y_no_duplica_la_solicitud(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $docente = $this->usuario('docente');
        $seleccion = ['roles' => [$this->rol('Docente')->id, $this->rol('Dirección')->id]];

        $this->actingAs($this->usuario('administracion'));
        $this->put(route('usuarios.roles.update', $docente), $seleccion);
        $this->put(route('usuarios.roles.update', $docente), $seleccion);

        $this->assertSame(['Docente'], $docente->fresh()->roles->pluck('nombre')->all());
        $this->assertSame(AccionSolicitudRol::Asignar, SolicitudRol::sole()->accion);
    }

    public function test_administracion_no_cambia_sus_propios_roles_sin_aprobacion(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $administracion = $this->usuario('administracion');

        // Docente no es delicado, pero el cambio es en la propia cuenta
        $this->actingAs($administracion)->put(route('usuarios.roles.update', $administracion), [
            'roles' => [$this->rol('Administración')->id, $this->rol('Docente')->id],
        ]);

        $this->assertSame(['Administración'], $administracion->fresh()->roles->pluck('nombre')->all());
        $this->assertSame($administracion->id, SolicitudRol::sole()->user_id);
    }

    public function test_no_se_puede_dejar_a_un_usuario_sin_rol_vigente_mientras_espera_aprobacion(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $docente = $this->usuario('docente');

        $this->actingAs($this->usuario('administracion'))
            ->put(route('usuarios.roles.update', $docente), ['roles' => [$this->rol('Convivencia Escolar')->id]])
            ->assertSessionHasErrors('roles');

        $this->assertSame(['Docente'], $docente->fresh()->roles->pluck('nombre')->all());
        $this->assertSame(0, SolicitudRol::count());
    }

    public function test_un_rol_sin_permisos_de_gestion_no_puede_cambiar_usuarios_por_url(): void
    {
        $docente = $this->usuario('docente');

        // Al instalar, solo Dirección administra las cuentas (BRIEF §15, R2)
        foreach (['administracion', 'secretaria'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo));

            $this->get(route('usuarios.create'))->assertForbidden();
            $this->post(route('usuarios.store'), $this->datosNuevos(['Docente']))->assertForbidden();
            $this->put(route('usuarios.roles.update', $docente), ['roles' => [$this->rol('Secretaría')->id]])->assertForbidden();
            $this->put(route('usuarios.update', $docente), [])->assertForbidden();
            $this->put(route('usuarios.estado.update', $docente), ['activo' => 0])->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'nueva@ejemplo.cl']);
    }

    public function test_no_se_puede_dejar_la_plataforma_sin_direccion(): void
    {
        $direccion = $this->usuario('direccion');
        $this->actingAs($direccion)->put(route('usuarios.roles.update', $direccion), [
            'roles' => [$this->rol('Docente')->id],
        ])->assertSessionHasErrors('roles');
        $this->assertSame(['Dirección'], $direccion->fresh()->roles->pluck('nombre')->all());

        // Con una segunda persona en Dirección sí se puede desactivar a la primera
        $segunda = User::factory()->create();
        $segunda->roles()->attach($this->rol('Dirección'));
        $this->actingAs($segunda)->put(route('usuarios.estado.update', $direccion), ['activo' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($direccion->fresh()->activo);
    }

    public function test_nadie_desactiva_su_propia_cuenta(): void
    {
        $direccion = $this->usuario('direccion');

        $this->actingAs($direccion)->put(route('usuarios.estado.update', $direccion), ['activo' => 0])->assertForbidden();
    }

    public function test_una_cuenta_desactivada_pierde_la_sesion_abierta(): void
    {
        $docente = $this->usuario('docente');
        $this->actingAs($docente)->get(route('panel'))->assertOk();

        $docente->update(['activo' => false]);

        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cambiar_la_contrasena_cierra_las_sesiones_abiertas_de_esa_cuenta(): void
    {
        $docente = $this->usuario('docente');
        $this->actingAs($docente)->get(route('panel'))->assertOk();

        $docente->update(['password' => self::CLAVE]);

        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_el_menu_muestra_solo_los_modulos_permitidos(): void
    {
        $this->actingAs($this->usuario('direccion'))->get(route('panel'))
            ->assertSee(route('usuarios.index'))->assertSee(route('roles.index'))->assertSee(route('solicitudes-rol.index'));
        $this->actingAs($this->usuario('administracion'))->get(route('panel'))
            ->assertDontSee(route('usuarios.index'))->assertDontSee(route('roles.index'))->assertDontSee(route('solicitudes-rol.index'));
        $this->actingAs($this->usuario('secretaria'))->get(route('panel'))
            ->assertDontSee(route('usuarios.index'))->assertDontSee(route('roles.index'));
    }

    public function test_las_pantallas_de_usuarios_se_muestran_segun_el_permiso(): void
    {
        $this->conceder('Administración', ...self::GESTION_CUENTAS);
        $convivencia = $this->usuario('convivencia');
        $this->actingAs($this->usuario('administracion'));

        $this->get(route('usuarios.create'))->assertOk()->assertSee('Crear usuario')->assertSee('requieren la aprobación de Dirección');
        $this->get(route('usuarios.edit', $convivencia))->assertOk()
            ->assertSee('Solo Dirección puede modificar sus datos')
            ->assertDontSee('Desactivar cuenta');
        $this->get(route('usuarios.edit', $this->usuario('docente')))->assertOk()
            ->assertSee('Guardar datos')->assertSee('Desactivar cuenta');
    }
}
