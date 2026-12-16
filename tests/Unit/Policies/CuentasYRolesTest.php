<?php

namespace Tests\Unit\Policies;

use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Policies\PermisoAdministrativoPolicy;
use App\Policies\RolPolicy;
use App\Policies\SolicitudRolPolicy;
use App\Policies\UserPolicy;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Tests\Concerns\CreaUsuariosEnMemoria;
use Tests\TestCase;

class CuentasYRolesTest extends TestCase
{
    use CreaUsuariosEnMemoria;

    public function test_solo_direccion_administra_cuentas_roles_y_solicitudes(): void
    {
        $cuenta = $this->usuarioBase('Docente');

        foreach (array_keys(RolSeeder::ROLES_BASE) as $nombre) {
            $autor = $this->usuarioBase($nombre);

            $this->assertSame(array_fill(0, 9, $nombre === 'Dirección'), [
                (new UserPolicy)->viewAny($autor), (new UserPolicy)->create($autor), (new UserPolicy)->update($autor, $cuenta),
                (new UserPolicy)->cambiarEstado($autor, $cuenta), (new UserPolicy)->cambiarRoles($autor, $cuenta),
                (new RolPolicy)->viewAny($autor), (new RolPolicy)->create($autor), (new RolPolicy)->update($autor, new Rol),
                (new SolicitudRolPolicy)->viewAny($autor),
            ], $nombre);
        }
    }

    public function test_quien_edita_cuentas_sin_asignar_roles_no_modifica_las_delicadas(): void
    {
        $politica = new UserPolicy;
        $editor = $this->usuarioCon('usuarios.editar');

        $this->assertTrue($politica->update($editor, $this->usuarioBase('Secretaría')));
        $this->assertFalse($politica->update($editor, $this->usuarioBase('Dirección')));
        $this->assertFalse($politica->cambiarEstado($editor, $this->usuarioBase('Convivencia Escolar')));
        // La propia sí, aunque sea delicada
        $this->assertTrue($editor->tieneRolDelicado());
        $this->assertTrue($politica->update($editor, $editor));
    }

    public function test_nadie_cambia_el_estado_de_su_propia_cuenta(): void
    {
        $direccion = $this->usuarioBase('Dirección');

        $this->assertFalse((new UserPolicy)->cambiarEstado($direccion, $direccion));
    }

    public function test_cada_permiso_de_roles_habilita_el_cambio_de_roles(): void
    {
        foreach (['roles.asignar', 'roles.asignar_no_delicados', 'roles.solicitar'] as $permiso) {
            $this->assertTrue((new UserPolicy)->cambiarRoles($this->usuarioCon($permiso), $this->usuarioConRoles()), $permiso);
        }
        $this->assertFalse((new UserPolicy)->cambiarRoles($this->usuarioCon('usuarios.editar'), $this->usuarioConRoles()));
    }

    public function test_nadie_resuelve_su_propia_solicitud(): void
    {
        $direccion = $this->usuarioBase('Dirección');
        $politica = new SolicitudRolPolicy;

        $this->assertFalse($politica->resolver($direccion, new SolicitudRol(['solicitada_por' => $direccion->id])));
        $this->assertTrue($politica->resolver($direccion, new SolicitudRol(['solicitada_por' => $direccion->id + 1])));
        $this->assertFalse($politica->resolver($this->usuarioBase('Administración'), new SolicitudRol(['solicitada_por' => 0])));
    }

    public function test_permisos_administrativos_por_rol(): void
    {
        $politica = new PermisoAdministrativoPolicy;

        foreach (array_keys(RolSeeder::ROLES_BASE) as $nombre) {
            $usuario = $this->usuarioBase($nombre);
            $solicita = ! in_array($nombre, ['Docente', 'Apoderado'], true);

            $this->assertSame($solicita, $politica->viewAny($usuario), $nombre);
            $this->assertSame($solicita, $politica->create($usuario), $nombre);
            $this->assertSame(in_array($nombre, ['Dirección', 'Administración'], true), $politica->registrarDeOtros($usuario), $nombre);
        }

        $this->assertTrue($politica->viewAny($this->usuarioCon('permisos_administrativos.ver')));
        $this->assertFalse($politica->registrarDeOtros($this->usuarioCon('permisos_administrativos.editar')));
    }

    /**
     * El seeder ignora en silencio un permiso mal escrito.
     */
    public function test_los_roles_base_usan_solo_permisos_del_catalogo(): void
    {
        foreach (RolSeeder::ROLES_BASE as $nombre => [, $permisos]) {
            $desconocidos = $permisos === '*' ? [] : array_diff($permisos, array_keys(PermisoSeeder::CATALOGO));

            $this->assertSame([], array_values($desconocidos), $nombre);
        }
    }
}
