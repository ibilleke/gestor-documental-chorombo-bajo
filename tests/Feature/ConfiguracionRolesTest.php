<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\AccionSolicitudRol;
use App\Enums\EstadoSolicitudRol;
use App\Models\Bitacora;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfiguracionRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    private function rol(string $nombre): Rol
    {
        return Rol::firstWhere('nombre', $nombre);
    }

    private function idPermiso(string $nombre): int
    {
        return Permiso::firstWhere('nombre', $nombre)->id;
    }

    private function solicitud(User $usuario, string $rol, AccionSolicitudRol $accion, ?User $solicitante = null): SolicitudRol
    {
        return SolicitudRol::create([
            'user_id' => $usuario->id,
            'rol_id' => $this->rol($rol)->id,
            'accion' => $accion,
            'estado' => EstadoSolicitudRol::Pendiente,
            'solicitada_por' => ($solicitante ?? $this->usuario('administracion'))->id,
        ]);
    }

    public function test_solo_direccion_configura_roles_y_resuelve_solicitudes(): void
    {
        $solicitud = $this->solicitud($this->usuario('docente'), 'Convivencia Escolar', AccionSolicitudRol::Asignar);

        foreach (['administracion', 'secretaria', 'utp', 'convivencia', 'docente', 'apoderado'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo));

            $this->get(route('roles.index'))->assertForbidden();
            $this->post(route('roles.store'), ['nombre' => 'Rol indebido'])->assertForbidden();
            $this->put(route('roles.update', $this->rol('Docente')), ['nombre' => 'Docente'])->assertForbidden();
            $this->get(route('solicitudes-rol.index'))->assertForbidden();
            $this->put(route('solicitudes-rol.aprobar', $solicitud))->assertForbidden();
        }

        $this->assertTrue($solicitud->fresh()->estaPendiente());
        $this->assertNull(Rol::firstWhere('nombre', 'Rol indebido'));
    }

    public function test_direccion_crea_un_rol_con_permisos(): void
    {
        $this->actingAs($this->usuario('direccion'))->post(route('roles.store'), [
            'nombre' => 'Inspectoría General',
            'descripcion' => 'Rol ficticio de prueba',
            'permisos' => [$this->idPermiso('citaciones.ver')],
        ])->assertRedirect(route('roles.index'));

        $rol = $this->rol('Inspectoría General');
        $this->assertFalse($rol->delicado);
        $this->assertSame(['citaciones.ver'], $rol->permisos->pluck('nombre')->all());

        $registro = Bitacora::firstWhere('accion', AccionBitacora::RolCreado);
        $this->assertTrue($registro->reservado);
        $this->assertStringContainsString('citaciones.ver', $registro->detalle);
    }

    public function test_un_rol_con_un_permiso_sensible_no_se_puede_desmarcar_como_delicado(): void
    {
        $this->actingAs($this->usuario('direccion'))->post(route('roles.store'), [
            'nombre' => 'Rol sensible',
            'delicado' => 0,
            'permisos' => [$this->idPermiso('acuerdos.ver')],
        ]);

        $this->assertTrue($this->rol('Rol sensible')->delicado);
    }

    public function test_direccion_marca_y_desmarca_como_delicado_un_rol_sin_permisos_sensibles(): void
    {
        $docente = $this->rol('Docente');
        $datos = ['nombre' => 'Docente', 'permisos' => $docente->permisos->modelKeys()];
        $this->actingAs($this->usuario('direccion'));

        $this->put(route('roles.update', $docente), [...$datos, 'delicado' => 1]);
        $this->assertTrue($docente->fresh()->delicado);

        $this->put(route('roles.update', $docente), $datos);
        $this->assertFalse($docente->fresh()->delicado);
    }

    public function test_el_nombre_del_rol_es_obligatorio_y_unico(): void
    {
        $this->actingAs($this->usuario('direccion'));

        $this->post(route('roles.store'), ['nombre' => ''])->assertSessionHasErrors('nombre');
        $this->post(route('roles.store'), ['nombre' => 'Docente'])->assertSessionHasErrors('nombre');
    }

    public function test_no_se_pueden_quitar_a_direccion_los_permisos_que_permiten_aprobar(): void
    {
        $direccion = $this->rol('Dirección');

        $this->actingAs($this->usuario('direccion'))->put(route('roles.update', $direccion), [
            'nombre' => 'Dirección', 'permisos' => [$this->idPermiso('usuarios.ver')],
        ])->assertSessionHasErrors('roles');

        $this->assertSame(Permiso::count(), $direccion->permisos()->count());
    }

    public function test_renombrar_un_rol_no_cambia_el_acceso(): void
    {
        $administracion = $this->rol('Administración');
        $this->actingAs($this->usuario('direccion'))->put(route('roles.update', $administracion), [
            'nombre' => 'Inspectoría', 'permisos' => $administracion->permisos->modelKeys(),
        ]);

        $this->actingAs($this->usuario('administracion'))->get(route('papelera.index'))->assertOk();
    }

    public function test_direccion_aprueba_una_asignacion(): void
    {
        $docente = $this->usuario('docente');
        $direccion = $this->usuario('direccion');
        $solicitud = $this->solicitud($docente, 'Convivencia Escolar', AccionSolicitudRol::Asignar);

        $this->actingAs($direccion)->get(route('solicitudes-rol.index'))->assertOk()->assertSee($docente->email);
        $this->put(route('solicitudes-rol.aprobar', $solicitud))->assertRedirect(route('solicitudes-rol.index'));

        $solicitud->refresh();
        $this->assertSame(EstadoSolicitudRol::Aprobada, $solicitud->estado);
        $this->assertSame($direccion->id, $solicitud->resuelta_por);
        $this->assertNotNull($solicitud->resuelta_en);
        $this->assertTrue($docente->fresh()->tienePermiso('acuerdos.ver'));
    }

    public function test_direccion_rechaza_y_los_roles_no_cambian(): void
    {
        $docente = $this->usuario('docente');
        $solicitud = $this->solicitud($docente, 'Convivencia Escolar', AccionSolicitudRol::Asignar);

        $this->actingAs($this->usuario('direccion'))->put(route('solicitudes-rol.rechazar', $solicitud));

        $this->assertSame(EstadoSolicitudRol::Rechazada, $solicitud->fresh()->estado);
        $this->assertSame(['Docente'], $docente->fresh()->roles->pluck('nombre')->all());
    }

    public function test_una_solicitud_resuelta_no_se_resuelve_otra_vez(): void
    {
        $docente = $this->usuario('docente');
        $solicitud = $this->solicitud($docente, 'Convivencia Escolar', AccionSolicitudRol::Asignar);
        $this->actingAs($this->usuario('direccion'))->put(route('solicitudes-rol.rechazar', $solicitud));

        $this->put(route('solicitudes-rol.aprobar', $solicitud))->assertSessionHasErrors('roles');

        $this->assertSame(EstadoSolicitudRol::Rechazada, $solicitud->fresh()->estado);
        $this->assertCount(1, $docente->fresh()->roles);
    }

    public function test_nadie_resuelve_su_propia_solicitud(): void
    {
        $direccion = $this->usuario('direccion');
        $solicitud = $this->solicitud($this->usuario('docente'), 'Administración', AccionSolicitudRol::Asignar, $direccion);

        $this->actingAs($direccion)->put(route('solicitudes-rol.aprobar', $solicitud))->assertForbidden();

        $this->assertTrue($solicitud->fresh()->estaPendiente());
    }

    public function test_aprobar_un_retiro_no_deja_al_usuario_sin_roles(): void
    {
        $convivencia = $this->usuario('convivencia');
        $solicitud = $this->solicitud($convivencia, 'Convivencia Escolar', AccionSolicitudRol::Retirar);

        $this->actingAs($this->usuario('direccion'))->put(route('solicitudes-rol.aprobar', $solicitud))->assertSessionHasErrors('roles');

        $this->assertCount(1, $convivencia->fresh()->roles);
        $this->assertTrue($solicitud->fresh()->estaPendiente());
    }

    public function test_aprobar_un_rol_no_reactiva_una_cuenta_desactivada(): void
    {
        $docente = $this->usuario('docente');
        $docente->update(['activo' => false]);
        $solicitud = $this->solicitud($docente, 'Convivencia Escolar', AccionSolicitudRol::Asignar);

        $this->actingAs($this->usuario('direccion'))->put(route('solicitudes-rol.aprobar', $solicitud));

        $this->assertFalse($docente->fresh()->activo);
    }

    public function test_direccion_resuelve_las_pendientes_antes_de_cambiar_los_roles(): void
    {
        $docente = $this->usuario('docente');
        $this->solicitud($docente, 'Convivencia Escolar', AccionSolicitudRol::Asignar);

        $this->actingAs($this->usuario('direccion'))->put(route('usuarios.roles.update', $docente), [
            'roles' => [$this->rol('Secretaría')->id],
        ])->assertSessionHasErrors('roles');
    }

    public function test_los_registros_de_gestion_de_roles_son_reservados(): void
    {
        $this->actingAs($this->usuario('direccion'))->put(route('usuarios.roles.update', $this->usuario('docente')), [
            'roles' => [$this->rol('Secretaría')->id],
        ]);

        $this->assertEqualsCanonicalizing(
            [AccionBitacora::RolAsignado, AccionBitacora::RolRetirado],
            Bitacora::where('reservado', true)->get()->pluck('accion')->all()
        );
    }

    public function test_direccion_ve_el_aviso_de_pendientes_y_los_formularios_de_rol(): void
    {
        $this->solicitud($this->usuario('docente'), 'Convivencia Escolar', AccionSolicitudRol::Asignar);
        $this->actingAs($this->usuario('direccion'));

        $this->get(route('panel'))->assertSee('Solicitudes de rol pendientes: 1');
        $this->get(route('roles.index'))->assertOk()->assertSee('Delicado');
        $this->get(route('roles.create'))->assertOk()->assertSee('Permisos por módulo');
        $this->get(route('roles.edit', $this->rol('Secretaría')))->assertOk()->assertSee('Configurar rol: Secretaría');
    }

    public function test_los_permisos_son_la_suma_de_los_roles_y_lo_no_autorizado_se_niega(): void
    {
        $usuario = $this->usuario('utp.convivencia');

        $this->assertTrue($usuario->can('reuniones.crear'));
        $this->assertTrue($usuario->can('acuerdos.ver'));
        $this->assertFalse($usuario->can('usuarios.ver'));
        $this->assertFalse($usuario->can('permiso.inexistente'));

        $usuario->update(['activo' => false]);
        $this->assertFalse($usuario->fresh()->can('acuerdos.ver'));
    }

    public function test_un_usuario_sin_roles_no_accede_a_ningun_modulo(): void
    {
        $usuario = User::factory()->create();

        $this->assertSame(0, Permiso::pluck('nombre')->filter(fn (string $permiso) => $usuario->can($permiso))->count());
        $this->actingAs($usuario)->get(route('usuarios.index'))->assertForbidden();
    }
}
