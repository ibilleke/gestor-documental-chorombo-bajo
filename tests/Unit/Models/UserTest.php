<?php

namespace Tests\Unit\Models;

use App\Models\Permiso;
use App\Models\User;
use Tests\Concerns\CreaUsuariosEnMemoria;
use Tests\TestCase;

class UserTest extends TestCase
{
    use CreaUsuariosEnMemoria;

    public function test_suma_los_permisos_de_todos_sus_roles(): void
    {
        $usuario = $this->usuarioBase('Jefatura de UTP', 'Convivencia Escolar');

        $this->assertTrue($usuario->tienePermiso('reuniones.crear'));
        $this->assertTrue($usuario->tienePermiso('acuerdos.ver'));
        $this->assertFalse($usuario->tienePermiso('usuarios.ver'));
    }

    public function test_una_cuenta_inactiva_o_sin_roles_no_tiene_permisos(): void
    {
        $inactiva = $this->usuarioBase('Dirección');
        $inactiva->activo = false;

        $this->assertFalse($inactiva->tienePermiso('correspondencia.ver'));
        $this->assertFalse($this->usuarioConRoles()->tienePermiso('correspondencia.ver'));
    }

    public function test_indica_con_que_roles_puede_emitir(): void
    {
        $usuario = $this->usuarioBase('Secretaría', 'Jefatura de UTP', 'Convivencia Escolar');

        $this->assertSame(['Secretaría', 'Convivencia Escolar'], $usuario->rolesCon('citaciones.crear')->pluck('nombre')->all());
        $this->assertCount(0, $usuario->rolesCon('roles.asignar'));
    }

    public function test_reconoce_un_rol_delicado_entre_varios(): void
    {
        $this->assertTrue($this->usuarioBase('Docente', 'Convivencia Escolar')->tieneRolDelicado());
        $this->assertFalse($this->usuarioBase('Docente', 'Secretaría')->tieneRolDelicado());
    }

    public function test_los_datos_de_acceso_no_se_incluyen_al_serializar(): void
    {
        $usuario = (new User)->setRawAttributes(['name' => 'Persona ficticia', 'password' => 'ficticia', 'remember_token' => 'ficticio']);

        $this->assertSame(['name' => 'Persona ficticia'], $usuario->toArray());
    }

    public function test_un_permiso_indica_su_modulo(): void
    {
        $this->assertSame('Bitácora', (new Permiso(['nombre' => 'bitacora.ver_reservada']))->modulo());
        $this->assertSame('Modulo Nuevo', (new Permiso(['nombre' => 'modulo_nuevo.ver']))->modulo());
    }
}
