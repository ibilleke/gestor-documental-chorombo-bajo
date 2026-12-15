<?php

namespace Tests\Feature;

use App\Enums\EstadoCitacion;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\MotivoCitacion;
use App\Enums\TipoDocumento;
use App\Enums\TipoRed;
use App\Models\AcuerdoApoderado;
use App\Models\Citacion;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Models\ReunionComunal;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Buscador general (HU-07).
 */
class BuscadorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        // Cada prueba crea sus propios documentos
        Documento::query()->delete();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function documento(TipoDocumento $tipo, string $titulo, array $datos = []): Documento
    {
        return Documento::factory()->tipo($tipo)->create(['titulo' => $titulo, ...$datos]);
    }

    /**
     * Un documento de cada tipo, más uno confidencial y uno eliminado.
     */
    private function documentosDeTodosLosTipos(): void
    {
        $estudiante = Estudiante::firstWhere('nombre', 'Estudiante Ficticio A');

        Correspondencia::factory()->create([
            'documento_id' => $this->documento(TipoDocumento::Correspondencia, 'Oficio N° 15/2026', ['rol_id' => Rol::firstWhere('nombre', 'Secretaría')->id, 'fecha' => '2026-03-10']),
            'folio' => 15, 'materia' => 'Solicitud de mobiliario escolar', 'emisor' => 'Dirección', 'destinatario' => 'Corporación ficticia',
        ]);
        Correspondencia::factory()->recibida()->create([
            'documento_id' => $this->documento(TipoDocumento::Correspondencia, 'Oficio confidencial', ['confidencial' => true]),
            'emisor' => 'Institución reservada',
        ]);
        PermisoAdministrativo::factory()->create([
            'documento_id' => $this->documento(TipoDocumento::PermisoAdministrativo, 'Permiso de docente'),
            'funcionario_id' => $this->usuario('docente')->funcionario->id, 'estado' => EstadoPermisoAdministrativo::Aprobado,
        ]);
        PermisoAdministrativo::factory()->create([
            'documento_id' => $this->documento(TipoDocumento::PermisoAdministrativo, 'Permiso de secretaría'),
            'funcionario_id' => $this->usuario('secretaria')->funcionario->id,
        ]);
        Citacion::factory()->create([
            'documento_id' => $this->documento(TipoDocumento::Citacion, 'Citación ficticia'),
            'estudiante_id' => $estudiante->id,
            'estado' => EstadoCitacion::Asistio, 'motivo' => MotivoCitacion::Pedagogico,
            'funcionario_id' => Funcionario::factory()->create(['nombre' => 'Profesora Ficticia Citante'])->id,
        ]);
        AcuerdoApoderado::factory()->create([
            'documento_id' => $this->documento(TipoDocumento::Convivencia, 'Acuerdo ficticio'),
            'estudiante_id' => $estudiante->id, 'ambito' => 'Asistencia',
        ]);
        ReunionComunal::factory()->create(['documento_id' => $this->documento(TipoDocumento::ReunionComunal, 'Reunión ficticia'), 'tipo_red' => TipoRed::Convivencia]);
        $this->documento(TipoDocumento::ReunionComunal, 'Reunión eliminada')->delete();
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return list<string>
     */
    private function buscar(string $usuario, array $filtros = []): array
    {
        return $this->actingAs($this->usuario($usuario))->get(route('buscador.index', $filtros))
            ->assertOk()->viewData('documentos')->getCollection()->pluck('titulo')->sort()->values()->all();
    }

    public function test_cada_rol_encuentra_solo_lo_que_puede_abrir(): void
    {
        $this->documentosDeTodosLosTipos();

        $this->assertSame(['Acuerdo ficticio', 'Citación ficticia', 'Oficio N° 15/2026', 'Oficio confidencial', 'Permiso de docente', 'Permiso de secretaría', 'Reunión ficticia'], $this->buscar('direccion'));
        $this->assertSame(['Permiso de docente', 'Permiso de secretaría', 'Reunión ficticia'], $this->buscar('administracion'));
        $this->assertSame(['Citación ficticia', 'Oficio N° 15/2026', 'Permiso de secretaría', 'Reunión ficticia'], $this->buscar('secretaria'));
        $this->assertSame(['Oficio N° 15/2026', 'Reunión ficticia'], $this->buscar('utp'));
        $this->assertSame(['Acuerdo ficticio', 'Citación ficticia', 'Reunión ficticia'], $this->buscar('convivencia'));

        // Todo resultado se puede abrir
        foreach (['direccion', 'administracion', 'secretaria', 'utp', 'convivencia'] as $prefijo) {
            $usuario = $this->usuario($prefijo);
            Documento::visiblesPara($usuario)->get()
                ->each(fn (Documento $documento) => $this->assertTrue($usuario->can('view', $documento), "{$prefijo}: {$documento->titulo}"));
        }
    }

    public function test_docentes_y_apoderados_no_usan_el_buscador(): void
    {
        foreach (['docente', 'apoderado'] as $prefijo) {
            $this->actingAs($this->usuario($prefijo))->get(route('buscador.index'))->assertForbidden();
            $this->get(route('panel'))->assertDontSee(route('buscador.index'));
        }
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: list<string>}>
     */
    public static function filtros(): array
    {
        return [
            'título' => [['texto' => 'reunión'], ['Reunión ficticia']],
            'asunto, sin tildes ni mayúsculas' => [['texto' => 'SOLICITUD mobiliario'], ['Oficio N° 15/2026']],
            'palabras en otro orden y de distintos campos' => [['texto' => 'corporación 15 escolar'], ['Oficio N° 15/2026']],
            'una palabra que no aparece' => [['texto' => 'mobiliario inexistente'], []],
            'ámbito' => [['texto' => 'asistencia'], ['Acuerdo ficticio']],
            'motivo de una citación' => [['texto' => 'citación pedagogico'], ['Citación ficticia']],
            'red de una reunión' => [['texto' => 'mesa comunal'], ['Reunión ficticia']],
            'los comodines son texto' => [['texto' => '%'], []],
            'tipo' => [['tipo' => 'Citación'], ['Citación ficticia']],
            'fechas' => [['desde' => '2026-03-01', 'hasta' => '2026-03-10'], ['Oficio N° 15/2026']],
            'estado de un permiso' => [['estado' => 'Aprobado'], ['Permiso de docente']],
            'estado de una citación' => [['estado' => 'Asistió'], ['Citación ficticia']],
            'remitente de un oficio' => [['remitente' => 'institución'], ['Oficio confidencial']],
            'funcionario que cita' => [['remitente' => 'citante'], ['Citación ficticia']],
            'estudiante por nombre' => [['estudiante' => 'Ficticio A'], ['Acuerdo ficticio', 'Citación ficticia']],
            'estudiante por RUN' => [['estudiante' => '47.000.001'], ['Acuerdo ficticio', 'Citación ficticia']],
            'filtros combinados' => [['estudiante' => 'Ficticio A', 'tipo' => 'Convivencia'], ['Acuerdo ficticio']],
        ];
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<string>  $esperados
     */
    #[DataProvider('filtros')]
    public function test_filtra(array $filtros, array $esperados): void
    {
        $this->documentosDeTodosLosTipos();

        $this->assertSame($esperados, $this->buscar('direccion', $filtros));
    }

    public function test_los_resultados_muestran_el_motivo_y_la_red(): void
    {
        $this->documentosDeTodosLosTipos();

        $this->actingAs($this->usuario('direccion'))->get(route('buscador.index'))
            ->assertSee('Motivo: Pedagógico')->assertSee('Mesa Comunal de Convivencia');
    }

    public function test_filtra_por_rol_emisor_y_ofrece_solo_los_roles_con_documentos_visibles(): void
    {
        $this->documentosDeTodosLosTipos();
        $secretaria = Rol::firstWhere('nombre', 'Secretaría');

        $this->assertSame(['Oficio N° 15/2026'], $this->buscar('utp', ['rol_id' => $secretaria->id]));
        $this->get(route('buscador.index'))->assertViewHas('roles', fn ($roles) => $roles->has($secretaria->id) && $roles->count() === 2);

        // Administración no ve correspondencia: tampoco ese rol
        $this->buscar('administracion');
        $this->get(route('buscador.index'))->assertViewHas('roles', fn ($roles) => ! $roles->has($secretaria->id));
    }

    public function test_un_filtro_no_revela_documentos_sin_permiso(): void
    {
        $this->documentosDeTodosLosTipos();

        $this->assertSame([], $this->buscar('utp', ['texto' => 'confidencial']));
        $this->assertSame([], $this->buscar('utp', ['texto' => 'pedagógico']));
        $this->assertSame([], $this->buscar('utp', ['estudiante' => 'Ficticio A']));
        $this->assertSame(['Citación ficticia'], $this->buscar('secretaria', ['estudiante' => 'Ficticio A']));
        $this->assertSame([], $this->buscar('administracion', ['texto' => 'mobiliario']));
        $this->assertSame([], $this->buscar('direccion', ['texto' => 'eliminada']));
    }

    public function test_un_filtro_invalido_vuelve_al_buscador(): void
    {
        $this->actingAs($this->usuario('direccion'));

        foreach ([['tipo' => 'Otro'], ['estado' => 'Otro'], ['desde' => 'ayer'], ['desde' => '2026-02-02', 'hasta' => '2026-02-01'], ['rol_id' => 'x'], ['texto' => ['a']], ['texto' => str_repeat('a', 101)]] as $filtros) {
            $this->get(route('buscador.index', $filtros))->assertRedirect(route('buscador.index'))->assertSessionHasErrors();
        }
    }

    public function test_pagina_los_resultados_y_conserva_los_filtros(): void
    {
        foreach (range(1, 25) as $numero) {
            ReunionComunal::factory()->create(['documento_id' => $this->documento(TipoDocumento::ReunionComunal, "Minuta {$numero}")]);
        }

        $this->assertCount(20, $this->buscar('utp', ['texto' => 'minuta']));
        $this->assertCount(5, $this->buscar('utp', ['texto' => 'minuta', 'page' => 2]));
        $this->get(route('buscador.index', ['texto' => 'minuta']))->assertSee('texto=minuta&amp;page=2', false)->assertSee('25 documentos');
    }

    public function test_la_cantidad_de_consultas_no_crece_con_los_resultados(): void
    {
        $this->documentosDeTodosLosTipos();
        $contar = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->buscar('direccion');

            return count(DB::getQueryLog());
        };

        $antes = $contar();
        Citacion::factory()->count(8)->create();
        $this->assertSame($antes, $contar());
    }
}
