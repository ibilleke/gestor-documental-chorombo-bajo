<?php

namespace Tests\Unit\Policies;

use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Models\User;
use App\Policies\DocumentoPolicy;
use Database\Seeders\RolSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreaUsuariosEnMemoria;
use Tests\TestCase;

class DocumentoPolicyTest extends TestCase
{
    use CreaUsuariosEnMemoria;

    private function documento(TipoDocumento $tipo, bool $confidencial = false, ?User $autor = null): Documento
    {
        return (new Documento)->forceFill(['tipo' => $tipo, 'confidencial' => $confidencial, 'user_id' => $autor?->id])
            ->setRelation('permisoAdministrativo', null);
    }

    private function permisoDe(User $titular, EstadoPermisoAdministrativo $estado = EstadoPermisoAdministrativo::Pendiente): Documento
    {
        return $this->documento(TipoDocumento::PermisoAdministrativo, autor: $titular)->setRelation('permisoAdministrativo',
            (new PermisoAdministrativo(['estado' => $estado]))->setRelation('funcionario', new Funcionario(['user_id' => $titular->id])));
    }

    /**
     * Acceso esperado según MATRIZ_PERMISOS.md: quién ve, edita y elimina. Está escrito a mano
     * para no repetir la lógica que se prueba.
     *
     * @return array<string, array{0: TipoDocumento, 1: list<string>, 2: list<string>, 3: list<string>}>
     */
    public static function matriz(): array
    {
        return [
            'correspondencia' => [TipoDocumento::Correspondencia, ['Dirección', 'Secretaría', 'Jefatura de UTP'], ['Dirección', 'Secretaría'], ['Dirección']],
            'permisos' => [TipoDocumento::PermisoAdministrativo, ['Dirección', 'Administración'], ['Dirección', 'Administración'], ['Dirección', 'Administración']],
            'citaciones' => [TipoDocumento::Citacion, ['Dirección', 'Secretaría', 'Convivencia Escolar'], ['Dirección', 'Secretaría', 'Convivencia Escolar'], ['Dirección']],
            'convivencia' => [TipoDocumento::Convivencia, ['Dirección', 'Convivencia Escolar'], ['Dirección', 'Convivencia Escolar'], ['Dirección']],
            'reuniones' => [TipoDocumento::ReunionComunal, ['Dirección', 'Administración', 'Secretaría', 'Jefatura de UTP', 'Convivencia Escolar'], ['Dirección', 'Jefatura de UTP'], ['Dirección', 'Administración']],
        ];
    }

    /**
     * @param  list<string>  $ven
     * @param  list<string>  $editan
     * @param  list<string>  $eliminan
     */
    #[DataProvider('matriz')]
    public function test_cada_rol_accede_segun_la_matriz(TipoDocumento $tipo, array $ven, array $editan, array $eliminan): void
    {
        $politica = new DocumentoPolicy;
        $documento = $this->documento($tipo, $tipo === TipoDocumento::Convivencia);

        foreach (array_keys(RolSeeder::ROLES_BASE) as $rol) {
            $usuario = $this->usuarioBase($rol);

            $this->assertSame(in_array($rol, $ven, true), $politica->view($usuario, $documento), "{$rol} ve");
            $this->assertSame(in_array($rol, $editan, true), $politica->update($usuario, $documento), "{$rol} edita");
            $this->assertSame(in_array($rol, $editan, true), $politica->adjuntar($usuario, $documento), "{$rol} adjunta");
            $this->assertSame(in_array($rol, $eliminan, true), $politica->delete($usuario, $documento), "{$rol} elimina");
        }
    }

    public function test_un_documento_confidencial_lo_ve_solo_direccion_salvo_los_de_convivencia(): void
    {
        $politica = new DocumentoPolicy;

        foreach (TipoDocumento::cases() as $tipo) {
            $documento = $this->documento($tipo, true);

            foreach (array_keys(RolSeeder::ROLES_BASE) as $rol) {
                $puede = $rol === 'Dirección' || ($rol === 'Convivencia Escolar' && $tipo === TipoDocumento::Convivencia);

                $this->assertSame($puede, $politica->verTitulo($this->usuarioBase($rol), $documento), "{$rol}, título, {$tipo->value}");
                $this->assertSame($puede, $politica->view($this->usuarioBase($rol), $documento), "{$rol}, {$tipo->value}");
            }
        }
    }

    public function test_un_documento_eliminado_no_se_abre_edita_ni_elimina_de_nuevo(): void
    {
        $politica = new DocumentoPolicy;
        $direccion = $this->usuarioBase('Dirección');
        $documento = $this->documento(TipoDocumento::Correspondencia)->forceFill(['eliminado_en' => now()]);

        foreach (['view', 'update', 'adjuntar', 'delete'] as $accion) {
            $this->assertFalse($politica->{$accion}($direccion, $documento), $accion);
        }
        // La papelera sí muestra su título
        $this->assertTrue($politica->verTitulo($direccion, $documento));
    }

    public function test_registrar_un_documento_no_permite_eliminarlo(): void
    {
        $secretaria = $this->usuarioBase('Secretaría');

        $this->assertFalse((new DocumentoPolicy)->delete($secretaria, $this->documento(TipoDocumento::Correspondencia, autor: $secretaria)));
    }

    public function test_una_cuenta_inactiva_no_accede(): void
    {
        $direccion = $this->usuarioBase('Dirección')->forceFill(['activo' => false]);

        $this->assertFalse((new DocumentoPolicy)->view($direccion, $this->documento(TipoDocumento::Correspondencia)));
        $this->assertFalse((new DocumentoPolicy)->viewAny($direccion));
    }

    public function test_el_buscador_exige_consultar_algun_modulo(): void
    {
        foreach (array_keys(RolSeeder::ROLES_BASE) as $rol) {
            $this->assertSame(! in_array($rol, ['Docente', 'Apoderado'], true), (new DocumentoPolicy)->viewAny($this->usuarioBase($rol)), $rol);
        }
    }

    public function test_cada_persona_ve_y_respalda_su_permiso_pendiente_pero_no_los_ajenos(): void
    {
        $politica = new DocumentoPolicy;
        $titular = $this->usuarioBase('Secretaría');
        $otra = $this->usuarioBase('Secretaría');
        $pendiente = $this->permisoDe($titular);

        $this->assertTrue($politica->view($titular, $pendiente));
        $this->assertTrue($politica->adjuntar($titular, $pendiente));
        $this->assertFalse($politica->update($titular, $pendiente));
        $this->assertFalse($politica->delete($titular, $pendiente));
        $this->assertFalse($politica->view($otra, $pendiente));
        $this->assertFalse($politica->adjuntar($titular, $this->permisoDe($titular, EstadoPermisoAdministrativo::Aprobado)));
    }

    public function test_un_permiso_resuelto_no_se_edita_pero_admite_el_respaldo(): void
    {
        $politica = new DocumentoPolicy;
        $titular = $this->usuarioBase('Secretaría');

        foreach ([EstadoPermisoAdministrativo::Aprobado, EstadoPermisoAdministrativo::Rechazado] as $estado) {
            foreach (['Dirección', 'Administración'] as $rol) {
                $this->assertFalse($politica->update($this->usuarioBase($rol), $this->permisoDe($titular, $estado)));
                $this->assertTrue($politica->adjuntar($this->usuarioBase($rol), $this->permisoDe($titular, $estado)));
            }
        }
    }

    public function test_solo_direccion_resuelve_permisos_pendientes_y_ajenos(): void
    {
        $politica = new DocumentoPolicy;
        $direccion = $this->usuarioBase('Dirección');
        $titular = $this->usuarioBase('Secretaría');

        $this->assertTrue($politica->resolver($direccion, $this->permisoDe($titular)));
        $this->assertFalse($politica->resolver($direccion, $this->permisoDe($direccion)));
        $this->assertFalse($politica->resolver($direccion, $this->permisoDe($titular, EstadoPermisoAdministrativo::Aprobado)));
        $this->assertFalse($politica->resolver($direccion, $this->documento(TipoDocumento::Citacion)));
        $this->assertFalse($politica->resolver($this->usuarioBase('Administración'), $this->permisoDe($titular)));
    }

    public function test_administracion_no_elimina_su_propio_permiso_resuelto(): void
    {
        $politica = new DocumentoPolicy;
        $administracion = $this->usuarioBase('Administración');
        $direccion = $this->usuarioBase('Dirección');
        $aprobado = EstadoPermisoAdministrativo::Aprobado;

        $this->assertTrue($politica->delete($administracion, $this->permisoDe($administracion)));
        $this->assertFalse($politica->delete($administracion, $this->permisoDe($administracion, $aprobado)));
        $this->assertTrue($politica->delete($administracion, $this->permisoDe($direccion, $aprobado)));
        $this->assertTrue($politica->delete($direccion, $this->permisoDe($direccion, $aprobado)));
    }
}
