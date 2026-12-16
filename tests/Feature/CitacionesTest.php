<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use App\Models\Bitacora;
use App\Models\Citacion;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CitacionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 10:00');
        Storage::fake(DocumentoService::DISCO);
        $this->seed();
    }

    private function usuario(string $nombre): User
    {
        return User::firstWhere('email', "{$nombre}@ejemplo.cl");
    }

    private function estudiante(string $nombre = 'Estudiante Ficticio C'): Estudiante
    {
        return Estudiante::firstWhere('nombre', $nombre);
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'estudiante_id' => $this->estudiante()->id,
            'funcionario_id' => $this->usuario('secretaria')->funcionario->id,
            'motivo' => 'Pedagógico', 'fecha_hora' => '2026-12-16T15:30',
            ...$cambios,
        ];
    }

    private function registrar(array $cambios = [], string $usuario = 'secretaria'): Documento
    {
        $this->actingAs($this->usuario($usuario))->post(route('citaciones.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Documento::latest('id')->first();
    }

    private function estado(Documento $documento, string $estado, ?string $nuevaFecha = null)
    {
        return $this->put(route('citaciones.estado', $documento), array_filter(['estado' => $estado, 'nueva_fecha_hora' => $nuevaFecha]));
    }

    public function test_secretaria_registra_una_citacion_programada(): void
    {
        $this->actingAs($this->usuario('secretaria'))->get(route('citaciones.create'))->assertOk()
            ->assertSee('Apoderado: Apoderado Ficticio Dos');

        $documento = $this->registrar(['archivo' => UploadedFile::fake()->createWithContent('citacion.pdf', '%PDF-1.7 ficticio')]);
        $citacion = $documento->citacion;

        $this->assertSame('Citación · Estudiante Ficticio C (16-12-2026 15:30)', $documento->titulo);
        $this->assertSame(EstadoCitacion::Programada, $citacion->estado);
        $this->assertSame(MotivoCitacion::Pedagogico, $citacion->motivo);
        $this->assertSame($this->estudiante()->apoderado_id, $citacion->apoderado_id);
        $this->assertFalse($documento->confidencial);
        $this->assertNotNull($documento->archivo_ruta);
        $this->assertSame($this->estudiante()->id, Bitacora::firstWhere('accion', AccionBitacora::DocumentoRegistrado)->estudiante_id);

        $this->get(route('documentos.show', $documento))->assertOk()->assertSee('Apoderado Ficticio Dos')->assertSee('Registrar resultado');
        $this->get(route('panel'))->assertSee('Citaciones de los próximos 7 días')->assertSee('16-12-2026 15:30');
    }

    public function test_el_apoderado_citado_se_conserva_si_el_estudiante_cambia_de_apoderado(): void
    {
        $documento = $this->registrar();
        $original = $this->estudiante()->apoderado_id;
        $this->estudiante()->update(['apoderado_id' => $this->estudiante('Estudiante Ficticia D')->apoderado_id]);

        $this->assertSame($original, $documento->citacion->fresh()->apoderado_id);
    }

    public function test_la_colilla_se_adjunta_despues(): void
    {
        $documento = $this->registrar();
        $this->assertNull($documento->archivo_ruta);

        $this->actingAs($this->usuario('convivencia'))
            ->put(route('documentos.archivo.update', $documento), ['archivo' => UploadedFile::fake()->createWithContent('colilla.pdf', '%PDF-1.7 ficticio')])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($documento->fresh()->archivo_ruta);
    }

    public function test_los_permisos_de_cada_rol(): void
    {
        $documento = $this->registrar();

        foreach (['direccion', 'convivencia'] as $autorizado) {
            $this->actingAs($this->usuario($autorizado))->get(route('citaciones.index'))->assertOk()->assertSee('Estudiante Ficticio C');
            $this->get(route('documentos.show', $documento))->assertOk();
        }
        foreach (['administracion', 'utp', 'docente', 'apoderado'] as $otro) {
            $this->actingAs($this->usuario($otro));
            $this->get(route('citaciones.index'))->assertForbidden();
            $this->post(route('citaciones.store'), $this->datos())->assertForbidden();
            $this->get(route('documentos.show', $documento))->assertForbidden();
            $this->estado($documento, 'Reprogramada', '2026-12-20T10:00')->assertForbidden();
            $this->get(route('panel'))->assertDontSee('Citaciones de los próximos');
        }
        $this->assertSame(1, Citacion::count());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function datosInvalidos(): array
    {
        return [
            'sin estudiante' => [['estudiante_id' => ''], 'estudiante_id'],
            'sin funcionario' => [['funcionario_id' => 999999], 'funcionario_id'],
            'motivo desconocido' => [['motivo' => 'Disciplinario'], 'motivo'],
            'sin hora' => [['fecha_hora' => '2026-12-16'], 'fecha_hora'],
            'demasiado lejana' => [['fecha_hora' => '2028-01-10T10:00'], 'fecha_hora'],
            'archivo no permitido' => [['archivo' => UploadedFile::fake()->createWithContent('foto.png', 'ficticio')], 'archivo'],
            'confidencial sin permiso' => [['confidencial' => 1], 'confidencial'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->usuario('secretaria'))->post(route('citaciones.store'), $this->datos($cambios))->assertSessionHasErrors($campo);
        $this->assertSame(0, Citacion::count());
    }

    public function test_la_asistencia_se_registra_desde_el_dia_de_la_citacion(): void
    {
        $documento = $this->registrar();

        $this->estado($documento, 'Asistió')->assertSessionHasErrors('estado');
        $this->estado($documento, 'Programada')->assertSessionHasErrors('estado');

        $this->travelTo('2026-12-16 16:30');
        $this->get(route('panel'))->assertSee('Falta registrar la asistencia de 1 citación.');
        $this->get(route('citaciones.index', ['estado' => 'sin_asistencia']))->assertSee('Falta registrar asistencia');

        $this->estado($documento, 'Asistió')->assertSessionHasNoErrors();
        $this->assertSame(EstadoCitacion::Asistio, $documento->citacion->fresh()->estado);
        $this->assertSame('Programada → Asistió', Bitacora::firstWhere('accion', AccionBitacora::CitacionEstadoCambiado)->detalle);
        $this->get(route('panel'))->assertDontSee('Falta registrar la asistencia');
    }

    public function test_reprogramar_cambia_la_fecha_y_queda_en_la_bitacora(): void
    {
        $documento = $this->registrar();

        $this->estado($documento, 'Reprogramada')->assertSessionHasErrors('nueva_fecha_hora');
        $this->estado($documento, 'Reprogramada', '2026-12-13T10:00')->assertSessionHasErrors('nueva_fecha_hora');
        $this->estado($documento, 'Reprogramada', '2026-12-21T09:00')->assertSessionHasNoErrors();

        $citacion = $documento->citacion->fresh();
        $this->assertSame(EstadoCitacion::Reprogramada, $citacion->estado);
        $this->assertSame('2026-12-21 09:00', $citacion->fecha_hora->format('Y-m-d H:i'));
        $this->assertSame('Citación · Estudiante Ficticio C (21-12-2026 09:00)', $documento->fresh()->titulo);
        $this->assertSame('Programada → Reprogramada: del 16-12-2026 15:30 al 21-12-2026 09:00',
            Bitacora::firstWhere('accion', AccionBitacora::CitacionEstadoCambiado)->detalle);

        // La fecha de una citación reprogramada no se cambia desde la edición
        $this->put(route('citaciones.update', $documento), $this->datos(['fecha_hora' => '2026-12-22T09:00']))->assertSessionHasNoErrors();
        $this->assertSame('2026-12-21 09:00', $citacion->fresh()->fecha_hora->format('Y-m-d H:i'));

        $this->travelTo('2026-12-21 11:00');
        $this->estado($documento, 'No asistió / Justificada')->assertSessionHasNoErrors();
        $this->assertSame(EstadoCitacion::NoAsistio, $citacion->fresh()->estado);
    }

    public function test_la_edicion_corrige_los_datos_y_queda_en_la_bitacora(): void
    {
        $documento = $this->registrar();

        $this->get(route('citaciones.edit', $documento))->assertOk();
        $this->put(route('citaciones.update', $documento), $this->datos(['motivo' => 'Conductual', 'fecha_hora' => '2026-12-17T08:00']))->assertSessionHasNoErrors();

        $this->assertSame(MotivoCitacion::Conductual, $documento->citacion->fresh()->motivo);
        $this->assertStringContainsString('17-12-2026 08:00', $documento->fresh()->titulo);
        $this->assertStringStartsWith('Antes: Pedagógico', Bitacora::firstWhere('accion', AccionBitacora::DocumentoEditado)->detalle);

        // No se cambia el estudiante desde la edición
        $this->put(route('citaciones.update', $documento), $this->datos(['estudiante_id' => $this->estudiante('Estudiante Ficticia D')->id]));
        $this->assertSame($this->estudiante()->id, $documento->citacion->fresh()->estudiante_id);
    }

    public function test_direccion_marca_una_citacion_como_confidencial(): void
    {
        $documento = $this->registrar(['confidencial' => 1], 'direccion');

        $this->assertTrue($documento->confidencial);
        foreach (['secretaria', 'convivencia'] as $otro) {
            $this->actingAs($this->usuario($otro))->get(route('citaciones.index'))->assertDontSee('Estudiante Ficticio C');
            $this->get(route('documentos.show', $documento))->assertForbidden();
            $this->get(route('panel'))->assertDontSee('Estudiante Ficticio C');
        }

        // La edición de quien no ve confidenciales no cambia la marca
        $publica = $this->registrar(['motivo' => 'Administrativo']);
        $this->put(route('citaciones.update', $publica), $this->datos(['motivo' => 'Conductual']))->assertSessionHasNoErrors();
        $this->assertFalse($publica->fresh()->confidencial);
    }

    public function test_filtra_por_estudiante_motivo_estado_y_fechas(): void
    {
        $this->registrar();
        $this->registrar(['estudiante_id' => $this->estudiante('Estudiante Ficticia D')->id, 'motivo' => 'Conductual', 'fecha_hora' => '2026-12-18T09:00']);
        $total = fn (array $filtros) => $this->get(route('citaciones.index', $filtros))->assertOk()->viewData('citaciones')->total();

        $this->assertSame(1, $total(['estudiante' => 'ficticia d']));
        $this->assertSame(1, $total(['estudiante' => $this->estudiante()->runFormateado()]));
        $this->assertSame(1, $total(['motivo' => 'Conductual']));
        $this->assertSame(2, $total(['estado' => 'Programada']));
        $this->assertSame(0, $total(['estado' => 'sin_asistencia']));
        $this->assertSame(1, $total(['desde' => '2026-12-17']));
        $this->assertSame(1, $total(['hasta' => '2026-12-16']));
        $this->get(route('citaciones.index', ['estado' => 'Otro']))->assertRedirect(route('citaciones.index'));
    }

    public function test_solo_direccion_elimina(): void
    {
        $documento = $this->registrar();

        foreach (['convivencia', 'secretaria'] as $otro) {
            $this->actingAs($this->usuario($otro))->delete(route('documentos.destroy', $documento), ['motivo' => 'x'])->assertForbidden();
        }
        $this->actingAs($this->usuario('direccion'))->delete(route('documentos.destroy', $documento), ['motivo' => 'Registro duplicado'])
            ->assertRedirect(route('citaciones.index'));
        $this->assertSame(0, $this->get(route('citaciones.index'))->viewData('citaciones')->total());
    }
}
