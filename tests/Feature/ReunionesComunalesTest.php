<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\EstadoCompromiso;
use App\Enums\TipoRed;
use App\Models\Bitacora;
use App\Models\Compromiso;
use App\Models\Documento;
use App\Models\ReunionComunal;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReunionesComunalesTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'titulo' => 'Minuta ficticia de la red de UTP', 'tipo_red' => 'Red de UTP', 'fecha' => '2026-12-10',
            'archivo' => UploadedFile::fake()->createWithContent('minuta.pdf', '%PDF-1.7 ficticio'),
            ...$cambios,
        ];
    }

    private function registrar(array $cambios = [], string $usuario = 'utp'): Documento
    {
        $this->actingAs($this->usuario($usuario))->post(route('reuniones.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Documento::latest('id')->first();
    }

    private function compromiso(Documento $documento, string $descripcion, string $fecha)
    {
        return $this->post(route('reuniones.compromisos.store', $documento), ['descripcion' => $descripcion, 'fecha_limite' => $fecha]);
    }

    public function test_utp_registra_una_reunion_con_su_material(): void
    {
        $documento = $this->registrar();

        $this->assertSame('Minuta ficticia de la red de UTP', $documento->titulo);
        $this->assertSame(TipoRed::Utp, $documento->reunionComunal->tipo_red);
        $this->assertSame('2026-12-10', $documento->reunionComunal->fecha->toDateString());
        $this->assertSame('Jefatura de UTP', $documento->rol->nombre);
        $this->assertNotNull($documento->archivo_ruta);
        $this->get(route('documentos.show', $documento))->assertOk()->assertSee('Agregar compromiso')->assertSee('no tiene compromisos');
    }

    public function test_todos_los_roles_directivos_consultan_y_descargan(): void
    {
        $documento = $this->registrar();

        foreach (['direccion', 'administracion', 'secretaria', 'utp', 'convivencia'] as $directivo) {
            $this->actingAs($this->usuario($directivo))->get(route('reuniones.index'))->assertOk()->assertSee('Minuta ficticia de la red de UTP');
            $this->get(route('documentos.archivo', $documento))->assertOk();
        }
        foreach (['administracion', 'secretaria', 'convivencia'] as $consulta) {
            $this->actingAs($this->usuario($consulta));
            $this->get(route('reuniones.create'))->assertForbidden();
            $this->get(route('documentos.show', $documento))->assertOk()->assertDontSee('Agregar compromiso');
            $this->compromiso($documento, 'Compromiso ficticio', '2026-12-20')->assertForbidden();
        }
        foreach (['docente', 'apoderado'] as $otro) {
            $this->actingAs($this->usuario($otro))->get(route('reuniones.index'))->assertForbidden();
            $this->get(route('documentos.show', $documento))->assertForbidden();
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function datosInvalidos(): array
    {
        return [
            'sin título' => [['titulo' => ''], 'titulo'],
            'red desconocida' => [['tipo_red' => 'Red de párvulos'], 'tipo_red'],
            'fecha futura' => [['fecha' => '2026-12-15'], 'fecha'],
            'sin archivo' => [['archivo' => null], 'archivo'],
            'presentación sin convertir' => [['archivo' => UploadedFile::fake()->createWithContent('presentacion.pptx', 'ficticio')], 'archivo'],
            'confidencial sin permiso' => [['confidencial' => 1], 'confidencial'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->usuario('utp'))->post(route('reuniones.store'), $this->datos($cambios))->assertSessionHasErrors($campo);
        $this->assertSame(0, ReunionComunal::count());
    }

    public function test_los_compromisos_se_agregan_cumplen_y_eliminan_con_bitacora(): void
    {
        $documento = $this->registrar();

        $this->compromiso($documento, '', '2026-12-20')->assertSessionHasErrors('descripcion');
        $this->compromiso($documento, 'Anterior a la reunión', '2026-12-09')->assertSessionHasErrors('fecha_limite');

        $this->compromiso($documento, 'Enviar planificación ficticia', '2026-12-18')->assertSessionHasNoErrors();
        $compromiso = Compromiso::first();
        $this->assertSame(EstadoCompromiso::Pendiente, $compromiso->estado);

        $this->put(route('reuniones.compromisos.estado', $compromiso), ['estado' => 'Cumplido'])->assertSessionHasNoErrors();
        $this->assertSame(EstadoCompromiso::Cumplido, $compromiso->fresh()->estado);
        $this->put(route('reuniones.compromisos.estado', $compromiso), ['estado' => 'Otro'])->assertSessionHasErrors('estado');

        $this->delete(route('reuniones.compromisos.destroy', $compromiso))->assertRedirect(route('documentos.show', $documento));
        $this->assertSame(0, Compromiso::count());

        $this->assertSame([
            'Compromiso agregado: Enviar planificación ficticia',
            'Compromiso Cumplido: Enviar planificación ficticia',
            'Compromiso eliminado: Enviar planificación ficticia',
        ], Bitacora::where('accion', AccionBitacora::DocumentoEditado)->orderBy('id')->pluck('detalle')->all());

        // Quien solo consulta no cambia compromisos
        $otro = Compromiso::factory()->create(['reunion_comunal_id' => $documento->reunionComunal->id]);
        $this->actingAs($this->usuario('secretaria'))->put(route('reuniones.compromisos.estado', $otro), ['estado' => 'Cumplido'])->assertForbidden();
        $this->delete(route('reuniones.compromisos.destroy', $otro))->assertForbidden();
    }

    public function test_marca_los_compromisos_vencidos_y_por_vencer(): void
    {
        $documento = $this->registrar(['fecha' => '2026-11-20']);
        foreach (['Vencido ficticio' => '2026-12-01', 'Próximo ficticio' => '2026-12-18', 'Lejano ficticio' => '2027-03-01'] as $descripcion => $fecha) {
            $this->compromiso($documento, $descripcion, $fecha);
        }

        $this->get(route('documentos.show', $documento))->assertSeeInOrder(['Vencido ficticio', 'Vencido', 'Próximo ficticio', 'Vence pronto', 'Lejano ficticio', 'Pendiente']);
        $this->get(route('reuniones.index'))->assertSee('1 vencido');
        $this->get(route('reuniones.compromisos'))->assertOk()->assertSeeInOrder(['Vencido ficticio', 'Próximo ficticio', 'Lejano ficticio']);

        // El inicio muestra solo los vencidos y los que vencen en 7 días
        $this->actingAs($this->usuario('secretaria'))->get(route('panel'))
            ->assertSee('Compromisos de reuniones comunales')->assertSee('Próximo ficticio')->assertDontSee('Lejano ficticio');
        $this->actingAs($this->usuario('docente'))->get(route('panel'))->assertDontSee('Compromisos de reuniones');
    }

    public function test_el_inicio_ofrece_registrar_una_reunion_a_quien_puede_hacerlo(): void
    {
        foreach (['utp', 'direccion'] as $usuario) {
            $this->actingAs($this->usuario($usuario))->get(route('panel'))->assertSee(route('reuniones.create'));
        }
        foreach (['secretaria', 'convivencia', 'administracion', 'docente'] as $usuario) {
            $this->actingAs($this->usuario($usuario))->get(route('panel'))->assertDontSee(route('reuniones.create'));
        }
    }

    public function test_los_compromisos_de_una_reunion_confidencial_o_eliminada_no_se_muestran(): void
    {
        $confidencial = $this->registrar(['confidencial' => 1, 'titulo' => 'Reunión confidencial ficticia'], 'direccion');
        $this->compromiso($confidencial, 'Compromiso reservado ficticio', '2026-12-15');
        $eliminada = $this->registrar(['titulo' => 'Reunión eliminada ficticia']);
        $this->compromiso($eliminada, 'Compromiso eliminado ficticio', '2026-12-15');
        $this->actingAs($this->usuario('direccion'));
        $this->delete(route('documentos.destroy', $eliminada), ['motivo' => 'Registro duplicado'])->assertRedirect(route('reuniones.index'));

        $this->actingAs($this->usuario('utp'));
        $this->get(route('reuniones.index'))->assertDontSee('Reunión confidencial ficticia')->assertDontSee('Reunión eliminada ficticia');
        $this->get(route('reuniones.compromisos'))->assertDontSee('Compromiso reservado ficticio')->assertDontSee('Compromiso eliminado ficticio');
        $this->get(route('panel'))->assertDontSee('Compromiso reservado ficticio')->assertDontSee('Compromiso eliminado ficticio');
        $compromiso = Compromiso::firstWhere('descripcion', 'Compromiso eliminado ficticio');
        $this->put(route('reuniones.compromisos.estado', $compromiso), ['estado' => 'Cumplido'])->assertNotFound();

        $this->actingAs($this->usuario('direccion'))->get(route('reuniones.compromisos'))->assertSee('Compromiso reservado ficticio');
    }

    public function test_utp_edita_la_reunion(): void
    {
        $documento = $this->registrar();

        $this->get(route('reuniones.edit', $documento))->assertOk();
        $this->put(route('reuniones.update', $documento), $this->datos(['titulo' => 'Minuta ficticia corregida', 'tipo_red' => 'Reunión de Directores']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Minuta ficticia corregida', $documento->fresh()->titulo);
        $this->assertSame(TipoRed::Directores, $documento->reunionComunal->fresh()->tipo_red);
        $this->assertStringStartsWith('Antes: Minuta ficticia de la red de UTP', Bitacora::firstWhere('accion', AccionBitacora::DocumentoEditado)->detalle);
        $this->actingAs($this->usuario('secretaria'))->get(route('reuniones.edit', $documento))->assertForbidden();
        $this->actingAs($this->usuario('direccion'))->get(route('reuniones.edit', Documento::firstWhere('titulo', 'Oficio ficticio de prueba')))->assertNotFound();
    }

    public function test_filtra_por_red_titulo_y_fechas(): void
    {
        $this->registrar();
        $this->registrar(['titulo' => 'Orientaciones ficticias de convivencia', 'tipo_red' => 'Mesa Comunal de Convivencia', 'fecha' => '2026-11-05']);
        $total = fn (array $filtros) => $this->get(route('reuniones.index', $filtros))->assertOk()->viewData('documentos')->total();

        $this->assertSame(1, $total(['tipo_red' => 'Mesa Comunal de Convivencia']));
        $this->assertSame(1, $total(['texto' => 'orientaciones']));
        $this->assertSame(1, $total(['desde' => '2026-12-01']));
        $this->assertSame(1, $total(['hasta' => '2026-11-30']));
        $this->get(route('reuniones.index', ['tipo_red' => 'Otra']))->assertRedirect(route('reuniones.index'));
    }

    public function test_administracion_elimina_una_reunion_y_quien_la_registro_no(): void
    {
        $reunion = $this->registrar();

        $this->actingAs($this->usuario('utp'))->delete(route('documentos.destroy', $reunion), ['motivo' => 'x'])->assertForbidden();
        $this->actingAs($this->usuario('administracion'))->delete(route('documentos.destroy', $reunion), ['motivo' => 'Registro duplicado'])
            ->assertRedirect(route('reuniones.index'));
        $this->assertSoftDeleted($reunion, deletedAtColumn: 'eliminado_en');
    }
}
