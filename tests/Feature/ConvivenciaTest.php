<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\TipoAcuerdo;
use App\Models\AcuerdoApoderado;
use App\Models\Bitacora;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConvivenciaTest extends TestCase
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

    private function estudiante(string $nombre = 'Estudiante Ficticia B'): Estudiante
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
            'tipo' => 'Entrevista', 'estudiante_id' => $this->estudiante()->id, 'fecha' => '2026-12-10',
            'ambito' => 'Ámbito ficticio de prueba', 'fecha_firma' => '2026-12-11',
            'archivo' => UploadedFile::fake()->createWithContent('entrevista.pdf', '%PDF-1.7 ficticio'),
            ...$cambios,
        ];
    }

    private function registrar(array $cambios = [], string $usuario = 'convivencia'): Documento
    {
        $this->actingAs($this->usuario($usuario))->post(route('convivencia.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Documento::latest('id')->first();
    }

    public function test_convivencia_registra_una_entrevista_confidencial(): void
    {
        $this->actingAs($this->usuario('convivencia'))->get(route('convivencia.create'))->assertOk()
            ->assertSee('CONFIDENCIAL')->assertSee('Estudiante Ficticia B')->assertSee('No adjunte certificados médicos');

        $documento = $this->registrar();
        $detalle = $documento->acuerdoApoderado;

        $this->assertTrue($documento->confidencial);
        $this->assertSame('Entrevista · Estudiante Ficticia B (10-12-2026)', $documento->titulo);
        $this->assertSame(TipoAcuerdo::Entrevista, $detalle->tipo);
        $this->assertSame('2026-12-11', $detalle->fecha_firma->toDateString());
        $this->assertNotNull($documento->archivo_ruta);

        // La bitácora guarda a qué estudiante se refiere, para saber quién accedió a sus datos
        $this->assertSame($this->estudiante()->id, Bitacora::firstWhere('accion', AccionBitacora::DocumentoRegistrado)->estudiante_id);
        $this->get(route('documentos.archivo', $documento))->assertOk();
        $this->assertSame($this->estudiante()->id, Bitacora::firstWhere('accion', AccionBitacora::DocumentoDescargado)->estudiante_id);

        $this->get(route('documentos.show', $documento))->assertOk()
            ->assertSee('CONFIDENCIAL')->assertSee('Apoderada Ficticia Uno')->assertSee('11-12-2026');
    }

    public function test_solo_convivencia_y_direccion_acceden(): void
    {
        $documento = $this->registrar();

        $this->actingAs($this->usuario('direccion'))->get(route('convivencia.index'))->assertOk()->assertSee('Estudiante Ficticia B');
        $this->get(route('documentos.show', $documento))->assertOk();

        foreach (['administracion', 'secretaria', 'utp', 'docente', 'apoderado'] as $otro) {
            $this->actingAs($this->usuario($otro));
            $this->get(route('convivencia.index'))->assertForbidden();
            $this->get(route('convivencia.create'))->assertForbidden();
            $this->post(route('convivencia.store'), $this->datos())->assertForbidden();
            $this->get(route('documentos.show', $documento))->assertForbidden()->assertDontSee('Estudiante Ficticia B');
            $this->get(route('documentos.archivo', $documento))->assertForbidden();
            $this->get(route('convivencia.edit', $documento))->assertForbidden();
            $this->get(route('panel'))->assertDontSee('Registrar en Convivencia');
        }
        $this->assertSame(1, AcuerdoApoderado::whereHas('documento')->where('estudiante_id', $this->estudiante()->id)->count());
    }

    public function test_un_usuario_de_utp_y_convivencia_lo_registra_con_el_rol_de_convivencia(): void
    {
        $documento = $this->registrar(usuario: 'utp.convivencia');

        $this->assertSame('Convivencia Escolar', $documento->rol->nombre);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function datosInvalidos(): array
    {
        return [
            'sin tipo' => [['tipo' => ''], 'tipo'],
            'tipo desconocido' => [['tipo' => 'Sanción'], 'tipo'],
            'estudiante inexistente' => [['estudiante_id' => 999999], 'estudiante_id'],
            'fecha futura' => [['fecha' => '2026-12-15', 'fecha_firma' => ''], 'fecha'],
            'sin ámbito' => [['ambito' => ''], 'ambito'],
            'firma anterior a la fecha' => [['fecha_firma' => '2026-12-09'], 'fecha_firma'],
            'firma en un expediente' => [['tipo' => 'Expediente'], 'fecha_firma'],
            'sin archivo' => [['archivo' => null], 'archivo'],
            'archivo no permitido' => [['archivo' => UploadedFile::fake()->createWithContent('foto.jpg', 'ficticio')], 'archivo'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->usuario('convivencia'))
            ->post(route('convivencia.store'), $this->datos($cambios))->assertSessionHasErrors($campo);
        $this->assertSame(1, AcuerdoApoderado::count());
    }

    public function test_un_acuerdo_puede_quedar_pendiente_de_firma(): void
    {
        $documento = $this->registrar(['tipo' => 'Acuerdo', 'fecha_firma' => '']);

        $this->assertNull($documento->acuerdoApoderado->fecha_firma);
        $this->get(route('documentos.show', $documento))->assertSee('Pendiente');

        $expediente = $this->registrar(['tipo' => 'Activación de protocolo', 'fecha_firma' => null]);
        $this->get(route('documentos.show', $expediente))->assertDontSee('Firma');
    }

    public function test_busca_por_nombre_o_run_del_estudiante(): void
    {
        $this->registrar();
        $this->registrar(['estudiante_id' => $this->estudiante('Estudiante Ficticio C')->id, 'tipo' => 'Expediente', 'fecha_firma' => null]);
        $run = $this->estudiante()->run;
        $buscar = fn (array $filtros) => $this->get(route('convivencia.index', $filtros))->assertOk()
            ->viewData('registros')->map(fn ($r) => $r->estudiante->nombre)->unique()->sort()->values()->all();

        $this->assertSame(['Estudiante Ficticia B'], $buscar(['estudiante' => 'ficticia b']));
        $this->assertSame(['Estudiante Ficticia B'], $buscar(['estudiante' => $this->estudiante()->runFormateado()]));
        $this->assertSame(['Estudiante Ficticia B'], $buscar(['estudiante' => str_replace('-', '', $run)]));
        $this->assertSame(['Estudiante Ficticio C'], $buscar(['tipo' => 'Expediente']));
        $this->assertSame(['Estudiante Ficticia B'], $buscar(['estudiante_id' => $this->estudiante()->id]));
        $this->assertSame([], $buscar(['estudiante' => '%']));
        // El acuerdo del seeder tiene la fecha de hoy
        $this->assertSame(['Estudiante Ficticio A'], $buscar(['desde' => '2026-12-11']));
        $this->get(route('convivencia.index', ['tipo' => 'Otro']))->assertRedirect(route('convivencia.index'));
    }

    public function test_convivencia_edita_y_el_cambio_queda_en_la_bitacora(): void
    {
        $documento = $this->registrar();

        $this->get(route('convivencia.edit', $documento))->assertOk()->assertSee('Ámbito ficticio de prueba');
        $this->put(route('convivencia.update', $documento), $this->datos(['tipo' => 'Expediente', 'fecha_firma' => null, 'archivo' => null]))
            ->assertSessionHasNoErrors();

        $documento->refresh();
        $this->assertSame('Expediente · Estudiante Ficticia B (10-12-2026)', $documento->titulo);
        $this->assertNull($documento->acuerdoApoderado->fecha_firma);
        $this->assertTrue($documento->confidencial);
        $this->assertStringStartsWith('Antes: Entrevista, estudiante', Bitacora::firstWhere('accion', AccionBitacora::DocumentoEditado)->detalle);

        // Sin cambios, no se registra otra edición
        $this->put(route('convivencia.update', $documento), $this->datos(['tipo' => 'Expediente', 'fecha_firma' => null]));
        $this->assertSame(1, Bitacora::where('accion', AccionBitacora::DocumentoEditado)->count());
    }

    public function test_la_edicion_no_abre_otros_tipos_de_documento(): void
    {
        $oficio = Documento::firstWhere('titulo', 'Oficio ficticio de prueba');

        $this->actingAs($this->usuario('direccion'))->get(route('convivencia.edit', $oficio))->assertNotFound();
        $this->put(route('convivencia.update', $oficio), $this->datos())->assertNotFound();
    }

    public function test_registra_una_derivacion_a_un_organismo_externo_como_confidencial(): void
    {
        $derivacion = $this->registrar(['tipo' => 'Derivación a organismo externo', 'fecha_firma' => null]);

        $this->assertSame(TipoAcuerdo::Derivacion, $derivacion->acuerdoApoderado->tipo);
        $this->assertTrue($derivacion->confidencial);
        $this->actingAs($this->usuario('utp'))->get(route('documentos.show', $derivacion))->assertForbidden();
    }

    public function test_eliminar_lo_hace_direccion_y_no_el_autor(): void
    {
        $documento = $this->registrar();
        $otro = $this->registrar(usuario: 'utp.convivencia');

        $this->actingAs($this->usuario('convivencia'))->delete(route('documentos.destroy', $otro), ['motivo' => 'x'])->assertForbidden();
        $this->delete(route('documentos.destroy', $documento), ['motivo' => 'x'])->assertForbidden();
        $this->actingAs($this->usuario('direccion'));
        $this->delete(route('documentos.destroy', $documento), ['motivo' => 'Registro duplicado'])->assertRedirect(route('convivencia.index'));
        $this->get(route('convivencia.index'))->assertDontSee('Ámbito ficticio de prueba (10');
        $this->assertSame(1, $this->get(route('convivencia.index', ['estudiante' => 'Ficticia B']))->viewData('registros')->total());

        $this->actingAs($this->usuario('direccion'))->delete(route('documentos.destroy', $otro), ['motivo' => 'Registro duplicado'])->assertSessionHasNoErrors();
    }

    public function test_cada_consulta_de_un_registro_confidencial_queda_en_la_bitacora(): void
    {
        $documento = $this->registrar();
        $consultas = fn () => Bitacora::where('accion', AccionBitacora::DocumentoConsultado)->get();

        $this->actingAs($this->usuario('direccion'))->get(route('documentos.show', $documento))->assertOk();
        $this->get(route('convivencia.edit', $documento))->assertOk();

        $this->assertSame([$documento->id, $documento->id], $consultas()->pluck('documento_id')->all());
        $this->assertSame([$this->usuario('direccion')->id], $consultas()->pluck('user_id')->unique()->all());
        $this->assertSame([$this->estudiante()->id], $consultas()->pluck('estudiante_id')->unique()->all());

        // La descarga ya tiene su propio registro, y un acceso denegado no es una consulta
        $this->get(route('documentos.archivo', $documento))->assertOk();
        $this->actingAs($this->usuario('secretaria'))->get(route('documentos.show', $documento))->assertForbidden();
        $this->assertCount(2, $consultas());

        // Los documentos no confidenciales no registran consultas
        $this->get(route('documentos.show', Documento::firstWhere('titulo', 'Oficio ficticio de prueba')))->assertOk();
        $this->assertCount(2, $consultas());

        // La bitácora las muestra; el historial del documento no, para no ocultar los cambios
        $this->actingAs($this->usuario('direccion'))->get(route('bitacora.index', ['accion' => 'documento_consultado']))
            ->assertOk()->assertSee('Documento consultado')->assertSee('Usuario Dirección');
        $historial = $this->get(route('documentos.show', $documento))->viewData('historial')->pluck('accion');
        $this->assertContains(AccionBitacora::DocumentoRegistrado, $historial);
        $this->assertNotContains(AccionBitacora::DocumentoConsultado, $historial);
    }
}
