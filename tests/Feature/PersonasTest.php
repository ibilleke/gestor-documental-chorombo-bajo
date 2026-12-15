<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Models\Apoderado;
use App\Models\Bitacora;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\User;
use App\Support\Run;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Mantenedores de funcionarios, estudiantes y apoderados (BRIEF §15, D11).
 */
class PersonasTest extends TestCase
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

        $this->seed();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(string $tipo, array $cambios = []): array
    {
        return [
            'run' => Run::formatear(Run::desdeNumero(48_000_001)),
            'nombre' => 'Persona Ficticia Nueva',
            ...match ($tipo) {
                'funcionarios' => ['cargo' => 'Docente', 'dias_permiso_anuales' => '6.5', 'user_id' => ''],
                'estudiantes' => ['curso' => '2° básico', 'apoderado_id' => Apoderado::first()->id],
                'apoderados' => ['telefono' => '+56 9 1111 1111'],
            },
            ...$cambios,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function datosDe(Funcionario|Estudiante|Apoderado $persona): array
    {
        return $persona->only($persona->getFillable());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function tipos(): array
    {
        return ['funcionarios' => ['funcionarios'], 'estudiantes' => ['estudiantes'], 'apoderados' => ['apoderados']];
    }

    #[DataProvider('tipos')]
    public function test_cada_rol_accede_segun_la_matriz(string $tipo): void
    {
        $id = self::MODELOS[$tipo]::first()->id;

        foreach (['direccion', 'administracion'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo));
            $this->get(route("personas.{$tipo}.index"))->assertOk()->assertSee('Editar');
            $this->get(route("personas.{$tipo}.create"))->assertOk();
            $this->get(route("personas.{$tipo}.edit", $id))->assertOk();
        }

        // Secretaría solo consulta
        $this->actingAs($this->usuario('secretaria'));
        $this->get(route("personas.{$tipo}.index"))->assertOk()->assertDontSee('Editar');
        $this->get(route("personas.{$tipo}.create"))->assertForbidden();
        $this->post(route("personas.{$tipo}.store"), $this->datos($tipo))->assertForbidden();
        $this->get(route("personas.{$tipo}.edit", $id))->assertForbidden();
        $this->put(route("personas.{$tipo}.update", $id), $this->datos($tipo))->assertForbidden();

        foreach (['utp', 'convivencia', 'docente', 'apoderado'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo))->get(route("personas.{$tipo}.index"))->assertForbidden();
        }

        $this->assertDatabaseMissing($tipo, ['nombre' => 'Persona Ficticia Nueva']);
    }

    #[DataProvider('tipos')]
    public function test_administracion_registra_una_ficha_y_queda_en_la_bitacora(string $tipo): void
    {
        $this->actingAs($this->usuario('administracion'))
            ->post(route("personas.{$tipo}.store"), $this->datos($tipo))
            ->assertRedirect(route("personas.{$tipo}.index"))->assertSessionHas('exito');

        $this->assertDatabaseHas($tipo, ['nombre' => 'Persona Ficticia Nueva', 'run' => Run::desdeNumero(48_000_001)]);

        $registro = Bitacora::firstWhere('accion', AccionBitacora::PersonaRegistrada);
        $this->assertFalse($registro->reservado);
        $this->assertStringNotContainsString('Ficticia', $registro->detalle);
        $this->assertStringNotContainsString('48000001', $registro->detalle);
    }

    #[DataProvider('tipos')]
    public function test_rechaza_un_run_invalido_o_repetido_en_otro_formato(string $tipo): void
    {
        $this->actingAs($this->usuario('administracion'));
        $this->post(route("personas.{$tipo}.store"), $this->datos($tipo));

        // El mismo RUN, sin puntos ni guion
        $repetido = str_replace('-', '', Run::desdeNumero(48_000_001));
        foreach ([$repetido, '48.000.001-X', '12.345.678-9', '', ['48000001']] as $run) {
            $this->post(route("personas.{$tipo}.store"), $this->datos($tipo, ['run' => $run]))->assertSessionHasErrors('run');
        }

        $this->assertSame(1, self::MODELOS[$tipo]::where('nombre', 'Persona Ficticia Nueva')->count());
    }

    public function test_editar_conserva_el_run_propio_y_registra_solo_los_campos_cambiados(): void
    {
        $estudiante = Estudiante::first();
        $registros = Bitacora::count();
        $this->actingAs($this->usuario('administracion'));

        $this->put(route('personas.estudiantes.update', $estudiante), [...$this->datosDe($estudiante), 'curso' => '4° básico'])
            ->assertSessionHasNoErrors();

        $this->assertSame('4° básico', $estudiante->refresh()->curso);
        $registro = Bitacora::latest('id')->first();
        $this->assertSame(AccionBitacora::PersonaEditada, $registro->accion);
        $this->assertSame($estudiante->id, $registro->estudiante_id);
        $this->assertStringEndsWith('Campos: curso', $registro->detalle);

        // Guardar sin cambios no agrega registros
        $this->put(route('personas.estudiantes.update', $estudiante), $this->datosDe($estudiante))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bitacoras', $registros + 1);
    }

    public function test_el_cambio_de_apoderado_queda_en_un_registro_reservado(): void
    {
        $estudiante = Estudiante::first();
        $nuevo = Apoderado::whereKeyNot($estudiante->apoderado_id)->first();
        $registros = Bitacora::count();

        $this->actingAs($this->usuario('administracion'))
            ->put(route('personas.estudiantes.update', $estudiante), [...$this->datosDe($estudiante), 'apoderado_id' => $nuevo->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($nuevo->id, $estudiante->refresh()->apoderado_id);
        $this->assertDatabaseCount('bitacoras', $registros + 1);
        $registro = Bitacora::latest('id')->first();
        $this->assertSame(AccionBitacora::ApoderadoCambiado, $registro->accion);
        $this->assertTrue($registro->reservado);
        $this->assertSame($estudiante->id, $registro->estudiante_id);
    }

    public function test_un_estudiante_exige_un_apoderado_existente(): void
    {
        $this->actingAs($this->usuario('administracion'));

        foreach (['', 999999] as $apoderado) {
            $this->post(route('personas.estudiantes.store'), $this->datos('estudiantes', ['apoderado_id' => $apoderado]))
                ->assertSessionHasErrors('apoderado_id');
        }
    }

    public function test_los_dias_de_permiso_admiten_solo_medios_dias(): void
    {
        $this->actingAs($this->usuario('administracion'));

        foreach (['6.3', '1e0', '-1', '31', 'seis', ''] as $dias) {
            $this->post(route('personas.funcionarios.store'), $this->datos('funcionarios', ['dias_permiso_anuales' => $dias]))
                ->assertSessionHasErrors('dias_permiso_anuales');
        }

        $funcionario = $this->usuario('docente')->funcionario;
        $this->put(route('personas.funcionarios.update', $funcionario), [...$this->datosDe($funcionario), 'dias_permiso_anuales' => '7.5'])
            ->assertSessionHasNoErrors();

        $this->assertSame(7.5, $funcionario->refresh()->dias_permiso_anuales);
        $this->assertStringContainsString('6 → 7.5', Bitacora::latest('id')->first()->detalle);
    }

    public function test_una_cuenta_se_vincula_a_un_solo_funcionario(): void
    {
        $this->actingAs($this->usuario('administracion'));
        $this->post(route('personas.funcionarios.store'), $this->datos('funcionarios', ['user_id' => $this->usuario('docente')->id]))
            ->assertSessionHasErrors('user_id');

        $cuenta = User::factory()->create();
        $this->post(route('personas.funcionarios.store'), $this->datos('funcionarios', ['user_id' => $cuenta->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame('Persona Ficticia Nueva', $cuenta->refresh()->funcionario->nombre);
    }

    public function test_nadie_cambia_el_vinculo_de_su_propia_cuenta(): void
    {
        $direccion = $this->usuario('direccion');
        $ficha = $direccion->funcionario;
        $otra = Funcionario::whereNull('user_id')->first();
        $this->actingAs($direccion);

        // Desvincularse permitiría aprobar los permisos propios
        $this->put(route('personas.funcionarios.update', $ficha), [...$this->datosDe($ficha), 'user_id' => ''])
            ->assertSessionHasErrors('user_id');
        $this->put(route('personas.funcionarios.update', $otra), [...$this->datosDe($otra), 'user_id' => $direccion->id])
            ->assertSessionHasErrors('user_id');
        $this->assertSame($direccion->id, $ficha->refresh()->user_id);

        // Los demás datos de la ficha propia sí se corrigen
        $this->put(route('personas.funcionarios.update', $ficha), [...$this->datosDe($ficha), 'cargo' => 'Directora titular'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Directora titular', $ficha->refresh()->cargo);
    }

    public function test_la_cuenta_de_un_apoderado_no_se_cambia_desde_su_ficha(): void
    {
        $apoderado = Apoderado::whereNull('user_id')->first();

        $this->actingAs($this->usuario('administracion'))
            ->put(route('personas.apoderados.update', $apoderado), [...$this->datosDe($apoderado), 'user_id' => User::factory()->create()->id]);

        $this->assertNull($apoderado->refresh()->user_id);
    }

    public function test_rechaza_un_telefono_con_texto(): void
    {
        $this->actingAs($this->usuario('administracion'))
            ->post(route('personas.apoderados.store'), $this->datos('apoderados', ['telefono' => 'sin número']))
            ->assertSessionHasErrors('telefono');
    }

    #[DataProvider('tipos')]
    public function test_busca_por_nombre_o_run(string $tipo): void
    {
        $this->actingAs($this->usuario('administracion'));
        $this->post(route("personas.{$tipo}.store"), $this->datos($tipo));

        foreach (['Ficticia Nueva', '48.000.001', '48000001'] as $texto) {
            $this->get(route("personas.{$tipo}.index", ['buscar' => $texto]))
                ->assertSee('Persona Ficticia Nueva')
                ->assertViewHas($tipo, fn ($personas) => $personas->total() === 1);
        }

        $this->get(route("personas.{$tipo}.index", ['buscar' => 'inexistente']))->assertSee('No hay registros que coincidan');
        $this->get(route("personas.{$tipo}.index", ['buscar' => str_repeat('a', 101)]))->assertRedirect(route("personas.{$tipo}.index"));
    }

    public function test_el_menu_muestra_personas_solo_a_quien_puede_consultarlas(): void
    {
        $enlace = route('personas.estudiantes.index');

        $this->actingAs($this->usuario('secretaria'))->get(route('panel'))->assertSee($enlace);
        $this->actingAs($this->usuario('docente'))->get(route('panel'))->assertDontSee($enlace);
    }
}
