<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Models\AcuerdoApoderado;
use App\Models\Apoderado;
use App\Models\Bitacora;
use App\Models\Citacion;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fichas activas e inactivas: quien deja la escuela no se elige en registros nuevos y conserva su historial.
 */
class FichasInactivasTest extends TestCase
{
    use RefreshDatabase;

    private const MODELOS = [
        'funcionarios' => Funcionario::class,
        'estudiantes' => Estudiante::class,
        'apoderados' => Apoderado::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 10:00:00');
        Storage::fake('local');
        $this->seed();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    private function estudiante(string $nombre = 'Estudiante Ficticio C'): Estudiante
    {
        return Estudiante::firstWhere('nombre', $nombre);
    }

    /**
     * Ficha que puede quedar inactiva: el apoderado no tiene estudiantes a su cargo.
     */
    private function ficha(string $tipo): Funcionario|Estudiante|Apoderado
    {
        return self::MODELOS[$tipo]::factory()->create(['nombre' => 'Persona Ficticia Retirada'])->refresh();
    }

    private function guardar(Funcionario|Estudiante|Apoderado $persona, array $cambios)
    {
        return $this->actingAs($this->usuario('administracion'))
            ->put(route("personas.{$persona->getTable()}.update", $persona), [...$persona->only($persona->getFillable()), ...$cambios]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function tipos(): array
    {
        return ['funcionarios' => ['funcionarios'], 'estudiantes' => ['estudiantes'], 'apoderados' => ['apoderados']];
    }

    #[DataProvider('tipos')]
    public function test_una_ficha_se_desactiva_y_se_reactiva_con_registro_en_la_bitacora(string $tipo): void
    {
        $ficha = $this->ficha($tipo);
        $this->assertTrue($ficha->activo);

        $this->guardar($ficha, ['activo' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($ficha->refresh()->activo);
        $registro = Bitacora::latest('id')->first();
        $this->assertSame(AccionBitacora::PersonaEditada, $registro->accion);
        $this->assertStringEndsWith('Estado: activo → inactivo', $registro->detalle);

        $this->guardar($ficha, ['activo' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($ficha->refresh()->activo);
        $this->assertStringEndsWith('Estado: inactivo → activo', Bitacora::latest('id')->first()->detalle);
    }

    #[DataProvider('tipos')]
    public function test_el_listado_muestra_las_activas_y_permite_ver_las_inactivas(string $tipo): void
    {
        $this->ficha($tipo)->update(['activo' => false]);
        $this->actingAs($this->usuario('secretaria'));
        $listado = fn (array $filtros = []) => $this->get(route("personas.{$tipo}.index", $filtros))->assertOk();

        $listado()->assertDontSee('Persona Ficticia Retirada');
        $listado(['estado' => 'inactivas'])->assertSee('Persona Ficticia Retirada')->assertSee('Inactivo')
            ->assertViewHas($tipo, fn ($personas) => $personas->total() === 1);
        $listado(['estado' => 'todas'])->assertSee('Persona Ficticia Retirada');

        // La búsqueda sin resultados ofrece revisar también las inactivas
        $listado(['buscar' => 'Retirada'])->assertDontSee('Persona Ficticia Retirada')->assertSee('Buscar en todas las fichas');
        $listado(['buscar' => 'Retirada', 'estado' => 'todas'])->assertSee('Persona Ficticia Retirada');

        $this->get(route("personas.{$tipo}.index", ['estado' => 'otras']))->assertRedirect(route("personas.{$tipo}.index"));
    }

    public function test_secretaria_no_cambia_el_estado(): void
    {
        $ficha = $this->ficha('estudiantes');

        $this->actingAs($this->usuario('secretaria'))
            ->put(route('personas.estudiantes.update', $ficha), [...$ficha->only($ficha->getFillable()), 'activo' => '0'])
            ->assertForbidden();
        $this->assertTrue($ficha->refresh()->activo);
    }

    public function test_el_estado_debe_ser_valido_y_si_no_se_envia_se_conserva(): void
    {
        $ficha = $this->ficha('funcionarios');
        foreach (['', 'quizás', ['1']] as $estado) {
            $this->guardar($ficha, ['activo' => $estado])->assertSessionHasErrors('activo');
        }

        $ficha->update(['activo' => false]);
        $this->actingAs($this->usuario('administracion'))
            ->put(route('personas.funcionarios.update', $ficha), $ficha->only(['run', 'nombre', 'cargo', 'dias_permiso_anuales', 'user_id']))
            ->assertSessionHasNoErrors();
        $this->assertFalse($ficha->refresh()->activo);
    }

    public function test_un_apoderado_con_estudiantes_activos_no_queda_inactivo(): void
    {
        $estudiante = $this->estudiante();
        $apoderado = $estudiante->apoderado;

        $this->guardar($apoderado, ['activo' => '0'])->assertSessionHasErrors('activo');
        $this->assertTrue($apoderado->refresh()->activo);

        $this->guardar($estudiante, ['activo' => '0'])->assertSessionHasNoErrors();
        $this->guardar($apoderado, ['activo' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($apoderado->refresh()->activo);
    }

    public function test_un_estudiante_activo_requiere_un_apoderado_activo(): void
    {
        $estudiante = $this->estudiante();
        $estudiante->update(['activo' => false]);
        $estudiante->apoderado->update(['activo' => false]);

        // Inactivo, conserva a su apoderado y sus datos se corrigen
        $this->guardar($estudiante, ['curso' => '1° básico'])->assertSessionHasNoErrors();
        $this->get(route('personas.estudiantes.edit', $estudiante))->assertSee('Apoderado Ficticio Dos');

        // Para reactivarlo se elige un apoderado activo
        $this->guardar($estudiante->refresh(), ['activo' => '1'])->assertSessionHasErrors('apoderado_id');
        $activo = Apoderado::firstWhere('nombre', 'Apoderada Ficticia Tres');
        $this->guardar($estudiante, ['activo' => '1', 'apoderado_id' => $activo->id])->assertSessionHasNoErrors();

        // Tampoco se elige uno inactivo al registrar
        $this->get(route('personas.estudiantes.create'))->assertDontSee('Apoderado Ficticio Dos');
    }

    public function test_las_citaciones_nuevas_no_admiten_fichas_inactivas(): void
    {
        $estudiante = $this->estudiante();
        $funcionario = Funcionario::firstWhere('nombre', 'Funcionario Ficticio Ocho');
        $datos = ['estudiante_id' => $estudiante->id, 'funcionario_id' => $funcionario->id, 'motivo' => 'Pedagógico', 'fecha_hora' => '2026-12-16T15:30'];
        $this->actingAs($this->usuario('secretaria'))->post(route('citaciones.store'), $datos)->assertSessionHasNoErrors();
        $documento = Documento::latest('id')->first();

        $estudiante->update(['activo' => false]);
        $funcionario->update(['activo' => false]);

        $this->get(route('citaciones.create'))->assertOk()->assertDontSee($estudiante->nombre)->assertDontSee($funcionario->nombre);
        $this->post(route('citaciones.store'), $datos)->assertSessionHasErrors(['estudiante_id', 'funcionario_id']);
        $this->assertSame(1, Citacion::count());

        // La citación existente se consulta y se edita con el mismo funcionario, pero no con otro inactivo
        $this->get(route('documentos.show', $documento))->assertOk()->assertSee($estudiante->nombre);
        $this->get(route('citaciones.edit', $documento))->assertOk()->assertSee($funcionario->nombre);
        $edicion = [...$datos, 'motivo' => 'Conductual'];
        unset($edicion['estudiante_id']);
        $this->put(route('citaciones.update', $documento), $edicion)->assertSessionDoesntHaveErrors('funcionario_id');
        $otro = Funcionario::factory()->create(['activo' => false]);
        $this->put(route('citaciones.update', $documento), [...$edicion, 'funcionario_id' => $otro->id])->assertSessionHasErrors('funcionario_id');
    }

    public function test_convivencia_no_admite_estudiantes_inactivos_en_registros_nuevos(): void
    {
        $acuerdo = AcuerdoApoderado::with('estudiante', 'documento')->first();
        $estudiante = $acuerdo->estudiante;
        $estudiante->update(['activo' => false]);
        $datos = [
            'tipo' => 'Entrevista', 'estudiante_id' => $estudiante->id, 'fecha' => '2026-12-10', 'ambito' => 'Ámbito ficticio',
            'archivo' => UploadedFile::fake()->createWithContent('entrevista.pdf', '%PDF-1.7 ficticio'),
        ];

        $this->actingAs($this->usuario('convivencia'));
        $this->get(route('convivencia.create'))->assertOk()->assertDontSee($estudiante->nombre);
        $this->post(route('convivencia.store'), $datos)->assertSessionHasErrors('estudiante_id');

        // El historial se conserva y se puede corregir
        $this->get(route('convivencia.index', ['estudiante_id' => $estudiante->id]))->assertOk()->assertSee($estudiante->nombre);
        $this->get(route('convivencia.edit', $acuerdo->documento))->assertOk()->assertSee($estudiante->nombre);
        unset($datos['archivo']);
        $this->put(route('convivencia.update', $acuerdo->documento), $datos)->assertSessionHasNoErrors();
    }

    public function test_un_funcionario_inactivo_no_tiene_permisos_nuevos(): void
    {
        $ficha = $this->usuario('secretaria')->funcionario;
        $ficha->update(['activo' => false]);
        $datos = ['fecha_inicio' => '2026-12-16', 'fecha_termino' => '2026-12-16', 'dias' => 1];
        $registrados = Documento::count();

        // Ni solicitados por la propia persona
        $this->actingAs($this->usuario('secretaria'));
        $this->get(route('permisos-administrativos.create'))->assertOk()->assertSee('Su ficha de funcionario está inactiva');
        $this->post(route('permisos-administrativos.store'), $datos)->assertSessionHasErrors('funcionario_id');

        // Ni registrados por Administración
        $this->actingAs($this->usuario('administracion'));
        $this->get(route('permisos-administrativos.create'))->assertOk()->assertDontSee($ficha->nombre);
        $this->post(route('permisos-administrativos.store'), [...$datos, 'funcionario_id' => $ficha->id])->assertSessionHasErrors('funcionario_id');
        $this->assertSame($registrados, Documento::count());

        // El resumen anual lo conserva, marcado como inactivo
        $this->get(route('permisos-administrativos.resumen'))->assertSee($ficha->nombre)->assertSee('Inactivo');
    }
}
