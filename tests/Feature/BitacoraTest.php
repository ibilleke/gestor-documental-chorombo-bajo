<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\TipoDocumento;
use App\Models\AcuerdoApoderado;
use App\Models\Bitacora;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use App\Services\BitacoraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Consulta de la bitácora (HU-08).
 */
class BitacoraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Bitacora::query()->delete();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    private function anotar(AccionBitacora $accion, string $autor = 'secretaria', mixed ...$datos): Bitacora
    {
        return app(BitacoraService::class)->registrar($accion, $this->usuario($autor), ...$datos);
    }

    public function test_solo_direccion_y_administracion_consultan_la_bitacora(): void
    {
        foreach (['direccion', 'administracion'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo))->get(route('bitacora.index'))->assertOk();
        }

        foreach (['secretaria', 'utp', 'convivencia', 'docente', 'apoderado'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo))->get(route('bitacora.index'))->assertForbidden();
            $this->get(route('panel'))->assertDontSee(route('bitacora.index'));
        }
    }

    public function test_muestra_usuario_accion_documento_y_fecha(): void
    {
        $this->travelTo('2026-12-10 09:30');
        $documento = Documento::factory()->create(['titulo' => 'Oficio ficticio visible']);
        $this->anotar(AccionBitacora::DocumentoDescargado, documento: $documento);

        $this->actingAs($this->usuario('direccion'))->get(route('bitacora.index'))
            ->assertSee(['10-12-2026 09:30', 'Usuario Secretaría', 'Documento descargado', 'Oficio ficticio visible']);
    }

    public function test_los_registros_reservados_solo_los_ve_direccion(): void
    {
        $this->anotar(AccionBitacora::RolAsignado, 'direccion', afectado: $this->usuario('docente'), rol: Rol::firstWhere('nombre', 'Docente'));

        $this->actingAs($this->usuario('direccion'))->get(route('bitacora.index'))
            ->assertSee(['Rol asignado', 'Cuenta: Usuario Docente', 'Rol: Docente']);

        // Tampoco aparecen al pedir la acción en la URL
        $this->actingAs($this->usuario('administracion'));
        foreach ([[], ['accion' => AccionBitacora::RolAsignado->value]] as $filtros) {
            $this->get(route('bitacora.index', $filtros))->assertOk()->assertDontSee('Rol asignado')
                ->assertViewHas('registros', fn ($registros) => $registros->total() === 0);
        }
    }

    public function test_administracion_no_ve_titulos_ni_detalles_confidenciales(): void
    {
        $acuerdo = AcuerdoApoderado::factory()->create()->documento;
        $acuerdo->update(['titulo' => 'Entrevista · Nombre Reservado']);
        $oficio = Documento::factory()->create(['titulo' => 'Título reservado', 'confidencial' => true]);
        $this->anotar(AccionBitacora::DocumentoEditado, 'convivencia', documento: $acuerdo, detalle: 'Antes: ámbito reservado');
        $this->anotar(AccionBitacora::DocumentoEditado, 'direccion', documento: $oficio, detalle: 'Antes: materia reservada');

        $this->actingAs($this->usuario('administracion'))->get(route('bitacora.index'))
            ->assertSee(["Documento confidencial #{$acuerdo->id}", "Documento confidencial #{$oficio->id}"])
            ->assertDontSee(['Nombre Reservado', 'Título reservado', 'ámbito reservado', 'materia reservada', $acuerdo->acuerdoApoderado->estudiante->nombre]);

        $this->actingAs($this->usuario('direccion'))->get(route('bitacora.index'))
            ->assertSee(['Nombre Reservado', 'Título reservado', 'ámbito reservado', 'materia reservada']);
    }

    public function test_conserva_los_registros_de_documentos_eliminados(): void
    {
        $documento = Documento::factory()->tipo(TipoDocumento::ReunionComunal)->create(['titulo' => 'Minuta eliminada']);
        $this->anotar(AccionBitacora::DocumentoEliminado, documento: $documento);
        $documento->delete();

        $this->actingAs($this->usuario('administracion'))->get(route('bitacora.index'))
            ->assertSee(['Minuta eliminada', 'En la papelera'])->assertDontSee(route('documentos.show', $documento));
    }

    public function test_filtra_por_usuario_accion_y_fechas(): void
    {
        $this->travelTo('2026-12-01 23:59:30');
        $this->anotar(AccionBitacora::DocumentoRegistrado, 'secretaria');
        $this->travelTo('2026-12-05 10:00');
        $this->anotar(AccionBitacora::DocumentoDescargado, 'utp');

        $this->actingAs($this->usuario('direccion'));
        foreach ([
            ['user_id' => $this->usuario('secretaria')->id],
            ['accion' => 'documento_registrado'],
            ['desde' => '2026-12-01', 'hasta' => '2026-12-01'],
            ['hasta' => '2026-12-04'],
        ] as $filtros) {
            $registros = $this->get(route('bitacora.index', $filtros))->assertOk()->viewData('registros');
            $this->assertSame([AccionBitacora::DocumentoRegistrado], $registros->getCollection()->pluck('accion')->all());
        }

        foreach ([['accion' => 'otra'], ['desde' => 'ayer'], ['user_id' => 'x']] as $filtros) {
            $this->get(route('bitacora.index', $filtros))->assertRedirect(route('bitacora.index'))->assertSessionHasErrors();
        }
    }

    public function test_muestra_accesos_denegados_y_escapa_el_detalle(): void
    {
        $this->actingAs($this->usuario('docente'))->get('/usuarios')->assertForbidden();
        $this->anotar(AccionBitacora::DocumentoEditado, detalle: '<script>alerta</script>');

        $this->actingAs($this->usuario('administracion'))->get(route('bitacora.index'))
            ->assertSee(['Acceso denegado', 'GET /usuarios', 'Usuario Docente', '<script>alerta</script>'])
            ->assertDontSee('<script>alerta</script>', false);
    }

    public function test_la_bitacora_solo_tiene_una_ruta_de_lectura(): void
    {
        $rutas = collect(Route::getRoutes()->getRoutes())->filter(fn ($ruta) => str_starts_with($ruta->uri(), 'bitacora'));

        $this->assertSame([['GET', 'HEAD']], $rutas->map->methods()->values()->all());
    }
}
