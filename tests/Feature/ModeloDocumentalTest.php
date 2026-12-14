<?php

namespace Tests\Feature;

use App\Enums\ClaseCorrespondencia;
use App\Enums\EstadoCitacion;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\AcuerdoApoderado;
use App\Models\Apoderado;
use App\Models\Citacion;
use App\Models\Compromiso;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Models\ReunionComunal;
use App\Models\User;
use App\Rules\RunValido;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ModeloDocumentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_detalle_se_relaciona_con_su_documento(): void
    {
        $this->assertSame(TipoDocumento::Correspondencia, Correspondencia::factory()->create()->documento->tipo);
        $this->assertSame(TipoDocumento::PermisoAdministrativo, PermisoAdministrativo::factory()->create()->documento->tipo);
        $this->assertSame(TipoDocumento::Citacion, Citacion::factory()->create()->documento->tipo);
        $this->assertSame(TipoDocumento::Convivencia, AcuerdoApoderado::factory()->create()->documento->tipo);

        $compromiso = Compromiso::factory()->create();
        $this->assertSame(TipoDocumento::ReunionComunal, $compromiso->reunionComunal->documento->tipo);

        foreach (['correspondencia', 'permisoAdministrativo', 'citacion', 'acuerdoApoderado', 'reunionComunal'] as $relacion) {
            $this->assertSame(1, Documento::has($relacion)->count());
        }
    }

    public function test_un_folio_no_se_repite_para_la_misma_clase_y_anio(): void
    {
        $datos = ['folio' => 10, 'anio_escolar' => 2026];
        Correspondencia::factory()->create([...$datos, 'clase' => ClaseCorrespondencia::Oficio]);

        // Un memo, u otro año, sí pueden usar el mismo número
        Correspondencia::factory()->create([...$datos, 'clase' => ClaseCorrespondencia::Memo]);
        Correspondencia::factory()->create([...$datos, 'clase' => ClaseCorrespondencia::Oficio, 'anio_escolar' => 2027]);

        $this->expectException(UniqueConstraintViolationException::class);
        Correspondencia::factory()->create([...$datos, 'clase' => ClaseCorrespondencia::Oficio]);
    }

    public function test_un_folio_reservado_ocupa_el_numero_sin_documento(): void
    {
        $reserva = Correspondencia::factory()->reservada()->create(['folio' => 5]);
        Correspondencia::factory()->reservada()->create(['folio' => 6]);
        $this->assertTrue($reserva->estaReservada());

        $reserva->update(['documento_id' => Documento::factory()->create()->id]);
        $this->assertFalse($reserva->estaReservada());

        $this->expectException(UniqueConstraintViolationException::class);
        Correspondencia::factory()->create(['folio' => 6]);
    }

    public function test_un_documento_de_convivencia_es_siempre_confidencial(): void
    {
        $documento = Documento::factory()->tipo(TipoDocumento::Convivencia)->create(['confidencial' => false]);
        $this->assertTrue($documento->fresh()->confidencial);

        $documento->update(['confidencial' => false]);
        $this->assertTrue($documento->fresh()->confidencial);

        $this->assertFalse(Documento::factory()->create()->fresh()->confidencial);
    }

    public function test_la_eliminacion_de_un_documento_es_logica_y_reversible(): void
    {
        $documento = Documento::factory()->create();

        $documento->delete();
        $this->assertSoftDeleted($documento, deletedAtColumn: 'eliminado_en');
        $this->assertNull(Documento::find($documento->id));

        $documento->restore();
        $this->assertNotNull(Documento::find($documento->id));
    }

    public function test_no_se_puede_borrar_definitivamente_un_documento_con_detalle(): void
    {
        $documento = Correspondencia::factory()->create()->documento;

        $this->expectException(QueryException::class);
        $documento->forceDelete();
    }

    public function test_los_estados_iniciales_son_pendiente_y_programada(): void
    {
        $permiso = PermisoAdministrativo::factory()->make()->getAttributes();
        $citacion = Citacion::factory()->make()->getAttributes();
        unset($permiso['estado'], $citacion['estado']);

        $this->assertSame(EstadoPermisoAdministrativo::Pendiente, PermisoAdministrativo::create($permiso)->fresh()->estado);
        $this->assertSame(EstadoCitacion::Programada, Citacion::create($citacion)->fresh()->estado);
    }

    public function test_un_funcionario_tiene_seis_dias_por_defecto_y_admite_medios_dias(): void
    {
        $datos = Funcionario::factory()->make()->getAttributes();
        $this->assertSame(6.0, Funcionario::create($datos)->fresh()->dias_permiso_anuales);

        $this->assertSame(0.5, PermisoAdministrativo::factory()->create(['dias' => 0.5])->fresh()->dias);
    }

    public function test_el_run_es_unico_aunque_se_escriba_con_otro_formato(): void
    {
        $funcionario = Funcionario::factory()->create(['run' => '12.345.678-5']);
        $this->assertSame('12345678-5', $funcionario->fresh()->run);
        $this->assertSame('12.345.678-5', $funcionario->runFormateado());

        $this->expectException(UniqueConstraintViolationException::class);
        Funcionario::factory()->create(['run' => '123456785']);
    }

    public function test_la_regla_de_validacion_del_run_informa_el_error(): void
    {
        $validar = fn (mixed $run) => Validator::make(['run' => $run], ['run' => [new RunValido]]);

        $this->assertTrue($validar('12.345.678-5')->passes());
        $this->assertStringContainsString('El RUN ingresado no es válido', $validar('12.345.678-9')->errors()->first('run'));
        $this->assertTrue($validar(['12.345.678-5'])->fails());
    }

    public function test_la_citacion_conserva_al_apoderado_citado(): void
    {
        $citacion = Citacion::factory()->create();
        $apoderadoOriginal = $citacion->apoderado_id;

        $citacion->estudiante->update(['apoderado_id' => Apoderado::factory()->create()->id]);

        $this->assertSame($apoderadoOriginal, $citacion->fresh()->apoderado_id);
    }

    public function test_los_datos_ficticios_incluyen_un_apoderado_con_dos_pupilos_y_no_se_duplican(): void
    {
        $this->seed();
        $this->seed();

        $apoderado = Apoderado::firstWhere('user_id', User::firstWhere('email', 'apoderado@ejemplo.cl')->id);
        $this->assertCount(2, $apoderado->estudiantes);
        $this->assertSame(5, Estudiante::count());
        $this->assertSame(8, Funcionario::count());
        $this->assertSame(2, Funcionario::whereNull('user_id')->count());
        $this->assertNotNull(User::firstWhere('email', 'docente@ejemplo.cl')->funcionario);
    }

    public function test_una_reunion_agrupa_sus_compromisos(): void
    {
        $reunion = ReunionComunal::factory()->create();
        Compromiso::factory()->count(2)->for($reunion)->create();

        $this->assertCount(2, $reunion->compromisos);
    }
}
