<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\AcuerdoApoderado;
use App\Models\Bitacora;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Papelera y restauración (HU-08).
 */
class PapeleraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DocumentoService::DISCO);
        $this->seed();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    private function eliminar(Documento $documento, string $motivo = 'Registrado por error'): Documento
    {
        app(DocumentoService::class)->eliminar($this->usuario('direccion'), $documento, $motivo);

        return $documento;
    }

    private function restaurar(Documento $documento)
    {
        return $this->put(route('papelera.restaurar', $documento->id));
    }

    public function test_solo_administracion_y_direccion_usan_la_papelera(): void
    {
        $documento = $this->eliminar(Documento::factory()->create());

        foreach (['secretaria', 'utp', 'convivencia', 'docente', 'apoderado'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo));
            $this->get(route('papelera.index'))->assertForbidden();
            $this->restaurar($documento)->assertForbidden();
            $this->get(route('panel'))->assertDontSee(route('papelera.index'));
        }
        $this->assertSoftDeleted($documento, deletedAtColumn: 'eliminado_en');

        foreach (['direccion', 'administracion'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo))->get(route('papelera.index'))->assertOk();
        }
    }

    public function test_muestra_que_se_elimino_quien_cuando_y_por_que(): void
    {
        $this->travelTo('2026-12-10 09:30');
        Documento::factory()->create(['titulo' => 'Documento vigente']);
        $this->eliminar(Documento::factory()->create(['titulo' => 'Oficio eliminado']));

        $this->actingAs($this->usuario('administracion'))->get(route('papelera.index'))
            ->assertSee(['Oficio eliminado', '10-12-2026 09:30', 'Usuario Dirección', 'Registrado por error'])
            ->assertDontSee('Documento vigente');
    }

    public function test_restaura_el_documento_con_su_archivo_y_queda_en_la_bitacora(): void
    {
        $secretaria = $this->usuario('secretaria');
        $documento = app(DocumentoService::class)->registrar($secretaria, $secretaria->roles->first(), [
            'tipo' => TipoDocumento::Correspondencia, 'titulo' => 'Oficio recuperado', 'fecha' => today(),
        ], UploadedFile::fake()->createWithContent('oficio.pdf', "%PDF-1.7\ncontenido ficticio"));
        $this->eliminar($documento);
        $this->actingAs($secretaria)->get(route('documentos.show', $documento))->assertNotFound();

        $this->actingAs($this->usuario('administracion'));
        $this->restaurar($documento)->assertRedirect(route('papelera.index'))->assertSessionHas('exito');

        $documento->refresh();
        $this->assertNull($documento->eliminado_en);
        $this->assertNull($documento->eliminado_por);
        $this->assertNull($documento->motivo_eliminacion);

        $registro = Bitacora::firstWhere('accion', AccionBitacora::DocumentoRestaurado);
        $this->assertSame($documento->id, $registro->documento_id);
        $this->assertSame($this->usuario('administracion')->id, $registro->user_id);
        $this->assertStringContainsString('Registrado por error', $registro->detalle);
        $this->assertFalse($registro->reservado);

        $this->actingAs($secretaria)->get(route('documentos.archivo', $documento))->assertOk()->assertDownload('oficio.pdf');
    }

    public function test_administracion_restaura_un_confidencial_sin_ver_sus_datos_ni_abrirlo(): void
    {
        $documento = AcuerdoApoderado::factory()->create()->documento;
        $documento->update(['titulo' => 'Entrevista · Nombre Reservado']);
        $this->eliminar($documento, 'Motivo reservado');

        $this->actingAs($this->usuario('administracion'))->get(route('papelera.index'))
            ->assertSee("Documento confidencial #{$documento->id}")->assertDontSee(['Nombre Reservado', 'Motivo reservado', $documento->acuerdoApoderado->estudiante->nombre]);
        $this->restaurar($documento)->assertSessionHas('exito');

        $this->assertNotSoftDeleted($documento, deletedAtColumn: 'eliminado_en');
        $this->get(route('documentos.show', $documento))->assertForbidden();
        $this->get(route('bitacora.index'))->assertDontSee('Motivo reservado');
    }

    public function test_no_se_restaura_un_documento_vigente_ni_uno_inexistente(): void
    {
        $documento = $this->eliminar(Documento::factory()->create());
        $this->actingAs($this->usuario('administracion'));

        $this->restaurar($documento)->assertSessionHas('exito');
        $this->restaurar($documento)->assertNotFound();
        $this->put('/papelera/999999/restaurar')->assertNotFound();

        $this->assertSame(1, Bitacora::where('accion', AccionBitacora::DocumentoRestaurado)->count());
    }

    public function test_un_oficio_restaurado_conserva_su_folio(): void
    {
        $oficio = Correspondencia::factory()->create(['folio' => 40]);
        $this->eliminar($oficio->documento);

        $this->actingAs($this->usuario('administracion'));
        $this->restaurar($oficio->documento)->assertSessionHas('exito');

        $this->assertSame(40, $oficio->refresh()->folio);
        $this->assertNotNull($oficio->documento);
    }

    public function test_no_restaura_un_permiso_si_sus_fechas_se_ocuparon(): void
    {
        $funcionario = Funcionario::factory()->create();
        $permiso = PermisoAdministrativo::factory()->for($funcionario)->create();
        $this->eliminar($permiso->documento);
        PermisoAdministrativo::factory()->for($funcionario)->create();

        $this->actingAs($this->usuario('administracion'));
        $this->restaurar($permiso->documento)->assertSessionHasErrors(['documento' => 'No se puede restaurar el permiso. Ya existe otro permiso, aprobado o pendiente, en esas fechas.']);
        $this->assertSoftDeleted($permiso->documento, deletedAtColumn: 'eliminado_en');
    }

    public function test_no_restaura_un_permiso_si_ya_no_quedan_dias(): void
    {
        $this->travelTo('2026-10-05');
        $funcionario = Funcionario::factory()->create(['dias_permiso_anuales' => 1]);
        $permiso = PermisoAdministrativo::factory()->for($funcionario)->create(['estado' => EstadoPermisoAdministrativo::Aprobado]);
        $this->eliminar($permiso->documento);
        $otro = PermisoAdministrativo::factory()->for($funcionario)->create(['fecha_inicio' => '2026-10-07', 'fecha_termino' => '2026-10-07']);

        $this->actingAs($this->usuario('administracion'));
        $this->restaurar($permiso->documento)->assertSessionHasErrors('documento');

        // Al liberarse el día, se puede restaurar
        $otro->update(['estado' => EstadoPermisoAdministrativo::Rechazado]);
        $this->restaurar($permiso->documento)->assertSessionHas('exito');
    }

    public function test_un_permiso_rechazado_se_restaura_sin_revisar_cupo(): void
    {
        $funcionario = Funcionario::factory()->create(['dias_permiso_anuales' => 0]);
        $permiso = PermisoAdministrativo::factory()->for($funcionario)->create(['estado' => EstadoPermisoAdministrativo::Rechazado]);
        $this->eliminar($permiso->documento);

        $this->actingAs($this->usuario('administracion'));
        $this->restaurar($permiso->documento)->assertSessionHas('exito');
    }
}
