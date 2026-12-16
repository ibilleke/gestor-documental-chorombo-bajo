<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\Bitacora;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Reproduce sobre la aplicación real el escenario y los casos de simulacion.html (Avance 1).
 * Diferencias con la simulación, por decisiones posteriores: el permiso administrativo lo aprueba
 * Dirección (D4), también Dirección abre la papelera y eliminar exige un motivo (D10).
 */
class SimulacionReglasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 10:00');
        Storage::fake(DocumentoService::DISCO);
        $this->seed();
        // El escenario parte sin documentos
        Documento::query()->delete();
        Documento::onlyTrashed()->update(['titulo' => 'Anterior al escenario']);
    }

    private function como(string $prefijo): static
    {
        return $this->actingAs(User::firstWhere('email', "{$prefijo}@ejemplo.cl"));
    }

    private static function pdf(int $kb = 1): File
    {
        return UploadedFile::fake()->createWithContent('documento.pdf', '%PDF-1.7 ficticio')->size($kb);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function registrar(string $usuario, string $ruta, array $datos): Documento
    {
        $this->como($usuario)->post(route("{$ruta}.store"), $datos)->assertSessionHasNoErrors()->assertRedirect();

        return Documento::latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function correspondencia(string $clase, int $folio, array $cambios = []): array
    {
        return ['clase' => $clase, 'folio' => $folio, 'fecha' => '2026-12-10', 'materia' => 'Asunto ficticio',
            'emisor' => 'Dirección', 'destinatario' => 'Institución ficticia', 'archivo' => self::pdf(), ...$cambios];
    }

    private function permiso(Funcionario $funcionario, string $desde, string $hasta, float $dias): Documento
    {
        return $this->registrar('administracion', 'permisos-administrativos', [
            'funcionario_id' => $funcionario->id, 'fecha_inicio' => $desde, 'fecha_termino' => $hasta, 'dias' => $dias,
        ]);
    }

    private function confidencialesVisibles(string $usuario): int
    {
        return $this->como($usuario)->get(route('buscador.index'))->assertOk()
            ->viewData('documentos')->getCollection()->where('confidencial', true)->count();
    }

    private function filtrar(array $filtros): TestResponse
    {
        return $this->get(route('buscador.index', $filtros))->assertOk();
    }

    public function test_correspondencia_folio_y_archivos(): void
    {
        $this->registrar('secretaria', 'correspondencia', $this->correspondencia('Memo', 15));

        // Memo N° 15/2026 por segunda vez
        $this->post(route('correspondencia.store'), $this->correspondencia('Memo', 15))->assertSessionHasErrors('folio');
        // Adjunto de 18 MB y adjunto con extensión .exe
        $this->post(route('correspondencia.store'), $this->correspondencia('Oficio', 8, ['archivo' => self::pdf(18 * 1024)]))
            ->assertSessionHasErrors('archivo');
        $this->post(route('correspondencia.store'), $this->correspondencia('Oficio', 9, [
            'archivo' => UploadedFile::fake()->createWithContent('o9.exe', 'MZ ejecutable'),
        ]))->assertSessionHasErrors('archivo');
        $this->assertSame(1, Documento::count());

        // El mismo folio en otro año sí se registra
        $this->travelTo('2027-03-10 10:00');
        $this->registrar('secretaria', 'correspondencia', $this->correspondencia('Memo', 15, ['fecha' => '2027-03-10']));
        $this->assertSame(2, Documento::count());
    }

    public function test_acuerdos_confidenciales(): void
    {
        $acuerdo = [
            'tipo' => 'Acuerdo', 'estudiante_id' => Estudiante::firstOrFail()->id, 'fecha' => '2026-12-10',
            'ambito' => 'Ámbito ficticio', 'archivo' => self::pdf(),
        ];

        $this->como('utp')->post(route('convivencia.store'), $acuerdo)->assertForbidden();
        $this->assertSame(0, Documento::count());

        $documento = $this->registrar('convivencia', 'convivencia', $acuerdo);
        $this->assertSame(0, $this->confidencialesVisibles('secretaria'));
        $this->assertSame(1, $this->confidencialesVisibles('convivencia'));
        $this->como('secretaria')->get(route('documentos.archivo', $documento))->assertForbidden();
    }

    public function test_permisos_administrativos(): void
    {
        [$x, $y] = Funcionario::factory()->count(2)->create();
        $unDia = $this->permiso($x, '2026-12-16', '2026-12-16', 1);
        $medioDia = $this->permiso($x, '2026-12-17', '2026-12-17', 0.5);
        $dosDias = $this->permiso($y, '2026-12-16', '2026-12-17', 2);

        $this->assertSame(EstadoPermisoAdministrativo::Pendiente, $unDia->permisoAdministrativo->estado);
        $this->get(route('panel'))->assertSee('Permisos pendientes de V°B°: 3');
        $this->put(route('permisos-administrativos.aprobar', $unDia))->assertForbidden();

        $this->como('direccion');
        $this->put(route('permisos-administrativos.aprobar', $unDia))->assertSessionHasNoErrors();
        $this->put(route('permisos-administrativos.aprobar', $medioDia))->assertSessionHasNoErrors();
        $this->put(route('permisos-administrativos.rechazar', $dosDias), ['motivo_rechazo' => 'Motivo ficticio'])->assertSessionHasNoErrors();

        // El permiso rechazado no suma días
        $this->assertSame(1.5, Funcionario::conDiasPermiso(2026)->find($x->id)->dias_aprobados);
        $this->assertSame(0.0, Funcionario::conDiasPermiso(2026)->find($y->id)->dias_aprobados);
    }

    public function test_busqueda_bitacora_y_papelera(): void
    {
        $oficio = $this->registrar('secretaria', 'correspondencia', $this->correspondencia('Oficio', 7));
        $citaciones = [];
        foreach (['2026-12-14T11:00', '2026-12-14T12:00'] as $fechaHora) {
            $citaciones[] = $this->registrar('secretaria', 'citaciones', [
                'estudiante_id' => Estudiante::firstOrFail()->id, 'funcionario_id' => Funcionario::firstOrFail()->id,
                'motivo' => 'Pedagógico', 'fecha_hora' => $fechaHora,
            ]);
        }
        $this->travelTo('2026-12-14 15:00');
        $this->put(route('citaciones.estado', $citaciones[0]), ['estado' => 'No asistió / Justificada'])->assertSessionHasNoErrors();
        $this->put(route('citaciones.estado', $citaciones[1]), ['estado' => 'Asistió'])->assertSessionHasNoErrors();

        $encontrados = $this->filtrar(['tipo' => 'Citación', 'estado' => 'No asistió / Justificada'])->viewData('documentos');
        $this->assertSame([$citaciones[0]->id], $encontrados->getCollection()->pluck('id')->all());

        // UTP descarga el oficio y queda en la bitácora
        $this->como('utp')->get(route('documentos.archivo', $oficio))->assertOk();
        $this->assertTrue(Bitacora::where('documento_id', $oficio->id)->where('user_id', auth()->id())
            ->where('accion', AccionBitacora::DocumentoDescargado)->exists());

        // Dirección elimina un oficio registrado por error: primero sin motivo, luego con él
        $error = $this->registrar('secretaria', 'correspondencia', $this->correspondencia('Oficio', 10));
        $this->como('direccion');
        $this->delete(route('documentos.destroy', $error))->assertSessionHasErrors('motivo');
        $this->assertNotSoftDeleted($error, deletedAtColumn: 'eliminado_en');
        $this->delete(route('documentos.destroy', $error), ['motivo' => 'Registrado por error'])->assertSessionHasNoErrors();
        $this->assertSoftDeleted($error, deletedAtColumn: 'eliminado_en');

        $this->como('secretaria')->get(route('papelera.index'))->assertForbidden();
        foreach (['administracion', 'direccion'] as $usuario) {
            $this->como($usuario)->get(route('papelera.index'))->assertOk()->assertSee($error->titulo);
        }

        // Toda carga exitosa deja su registro
        $this->assertSame(
            Documento::withTrashed()->where('titulo', '!=', 'Anterior al escenario')->count(),
            Bitacora::where('accion', AccionBitacora::DocumentoRegistrado)->count(),
        );
        $this->assertSame(3, Documento::whereIn('tipo', [TipoDocumento::Correspondencia, TipoDocumento::Citacion])->count());
    }
}
