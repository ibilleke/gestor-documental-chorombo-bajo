<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\EstadoPermisoAdministrativo;
use App\Models\Bitacora;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\Permiso;
use App\Models\PermisoAdministrativo;
use App\Models\Rol;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermisosAdministrativosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes
        $this->travelTo('2026-10-05 10:00');
        Storage::fake(DocumentoService::DISCO);
        $this->seed();
        // El flujo de solicitud sigue disponible para los roles con este permiso
        Rol::firstWhere('nombre', 'Docente')->permisos()->attach(Permiso::firstWhere('nombre', 'permisos_administrativos.crear'));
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
        return ['fecha_inicio' => '2026-10-07', 'fecha_termino' => '2026-10-07', 'dias' => 1, ...$cambios];
    }

    private function solicitar(array $cambios = [], string $usuario = 'docente'): Documento
    {
        $this->actingAs($this->usuario($usuario))
            ->post(route('permisos-administrativos.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Documento::latest('id')->first();
    }

    private function saldo(string $usuario = 'docente', int $anio = 2026): Funcionario
    {
        return Funcionario::conDiasPermiso($anio)->find($this->usuario($usuario)->funcionario->id);
    }

    private static function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('respaldo.pdf', '%PDF-1.7 ficticio');
    }

    public function test_un_docente_solicita_y_direccion_aprueba(): void
    {
        $documento = $this->solicitar(['archivo' => self::pdf()]);
        $permiso = $documento->permisoAdministrativo;

        $this->assertSame(EstadoPermisoAdministrativo::Pendiente, $permiso->estado);
        $this->assertSame('Docente', $documento->rol->nombre);
        $this->assertSame(6.0, $this->saldo()->diasDisponibles());
        $this->assertSame(1.0, $this->saldo()->dias_pendientes);
        $this->get(route('documentos.show', $documento))->assertOk()->assertSee('Pendiente de V°B°')->assertDontSee('¿Aprobar este permiso?');

        $this->actingAs($this->usuario('direccion'));
        $this->get(route('panel'))->assertSee('Permisos pendientes de V°B°: 1');
        $this->get(route('documentos.show', $documento))->assertSee('¿Aprobar este permiso?');
        $this->put(route('permisos-administrativos.aprobar', $documento))->assertSessionHas('exito', 'El permiso fue aprobado.');

        $permiso->refresh();
        $this->assertSame(EstadoPermisoAdministrativo::Aprobado, $permiso->estado);
        $this->assertSame($this->usuario('direccion')->id, $permiso->resuelto_por);
        $this->assertNotNull($permiso->resuelto_en);
        $this->assertSame(5.0, $this->saldo()->diasDisponibles());
        $this->assertSame(0.0, $this->saldo()->dias_pendientes);
        $this->assertTrue(Bitacora::where('documento_id', $documento->id)->where('accion', AccionBitacora::PermisoAprobado)->exists());
        $this->get(route('panel'))->assertDontSee('Permisos pendientes');
    }

    public function test_un_permiso_rechazado_exige_motivo_y_no_descuenta_dias(): void
    {
        $documento = $this->solicitar();
        $this->actingAs($this->usuario('direccion'));

        $this->put(route('permisos-administrativos.rechazar', $documento))->assertSessionHasErrors(['motivo_rechazo' => 'Indique el motivo del rechazo.']);
        $this->put(route('permisos-administrativos.rechazar', $documento), ['motivo_rechazo' => 'Falta de reemplazo'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoPermisoAdministrativo::Rechazado, $documento->permisoAdministrativo->fresh()->estado);
        $this->assertSame(6.0, $this->saldo()->diasDisponibles());
        $this->actingAs($this->usuario('docente'))->get(route('documentos.show', $documento))->assertSee('Falta de reemplazo');

        // Las fechas quedan libres para una nueva solicitud
        $this->solicitar();
    }

    public function test_solo_direccion_resuelve_y_nadie_resuelve_el_propio(): void
    {
        $documento = $this->solicitar();

        foreach (['docente', 'administracion', 'secretaria'] as $otro) {
            $this->actingAs($this->usuario($otro))->put(route('permisos-administrativos.aprobar', $documento))->assertForbidden();
            $this->put(route('permisos-administrativos.rechazar', $documento), ['motivo_rechazo' => 'x'])->assertForbidden();
        }

        $propio = $this->solicitar(['funcionario_id' => $this->usuario('direccion')->funcionario->id], 'administracion');
        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $propio))->assertForbidden();
        $this->get(route('documentos.show', $propio))->assertSee('Otra persona de Dirección debe resolver su solicitud.');
        $this->assertTrue($propio->permisoAdministrativo->fresh()->estaPendiente());
    }

    public function test_un_permiso_resuelto_no_se_vuelve_a_resolver_ni_se_edita(): void
    {
        $documento = $this->solicitar();
        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $documento));

        $this->put(route('permisos-administrativos.rechazar', $documento), ['motivo_rechazo' => 'x'])->assertForbidden();
        $this->put(route('permisos-administrativos.update', $documento), $this->datos(['dias' => 0.5]))->assertForbidden();
        $this->get(route('permisos-administrativos.edit', $documento))->assertForbidden();
        $this->assertSame(1.0, $documento->permisoAdministrativo->fresh()->dias);
    }

    public function test_cada_persona_ve_solo_sus_permisos(): void
    {
        $documento = $this->solicitar();

        $this->get(route('permisos-administrativos.index'))->assertOk()->assertSee('Funcionario Ficticio Seis')->assertSee('Mis días en 2026');
        $this->get(route('permisos-administrativos.resumen'))->assertForbidden();

        foreach (['secretaria', 'utp', 'convivencia'] as $otro) {
            $this->actingAs($this->usuario($otro))->get(route('permisos-administrativos.index'))->assertOk()->assertDontSee('Funcionario Ficticio Seis');
            $this->get(route('documentos.show', $documento))->assertForbidden();
        }
        $this->actingAs($this->usuario('administracion'))->get(route('permisos-administrativos.index'))->assertSee('Funcionario Ficticio Seis');
        $this->actingAs($this->usuario('apoderado'))->get(route('permisos-administrativos.index'))->assertForbidden();
        $this->post(route('permisos-administrativos.store'), $this->datos())->assertForbidden();
    }

    public function test_un_docente_no_solicita_en_nombre_de_otra_persona(): void
    {
        $otro = $this->usuario('utp')->funcionario->id;

        $this->actingAs($this->usuario('docente'))
            ->post(route('permisos-administrativos.store'), $this->datos(['funcionario_id' => $otro]))->assertSessionHasErrors('funcionario_id');
        $this->post(route('permisos-administrativos.store'), $this->datos(['autorizado_por_sostenedor' => 1]))->assertSessionHasErrors('autorizado_por_sostenedor');
        $this->assertSame(0, PermisoAdministrativo::count());
    }

    public function test_administracion_registra_el_permiso_de_un_asistente_sin_cuenta(): void
    {
        $asistente = Funcionario::whereNull('user_id')->first();
        $this->actingAs($this->usuario('administracion'))->get(route('permisos-administrativos.create'))->assertSee($asistente->nombre);

        // También de una fecha pasada
        $documento = $this->solicitar(['funcionario_id' => $asistente->id, 'fecha_inicio' => '2026-09-30', 'fecha_termino' => '2026-09-30'], 'administracion');

        $this->assertSame($asistente->id, $documento->permisoAdministrativo->funcionario_id);
        $this->assertTrue($documento->permisoAdministrativo->estaPendiente());
    }

    public function test_una_cuenta_sin_ficha_de_funcionario_recibe_una_explicacion(): void
    {
        $this->usuario('docente')->funcionario->update(['user_id' => null]);

        $this->actingAs($this->usuario('docente'))->get(route('permisos-administrativos.create'))->assertOk()->assertSee('no está vinculada con una ficha');
        $this->post(route('permisos-administrativos.store'), $this->datos())->assertSessionHasErrors('funcionario_id');
        $this->get(route('panel'))->assertOk();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function datosInvalidos(): array
    {
        return [
            'fecha pasada' => [['fecha_inicio' => '2026-10-02'], 'fecha_inicio'],
            'término anterior al inicio' => [['fecha_termino' => '2026-10-06'], 'fecha_termino'],
            'fin de semana' => [['fecha_inicio' => '2026-10-10', 'fecha_termino' => '2026-10-11'], 'fecha_inicio'],
            'más días que los hábiles' => [['fecha_inicio' => '2026-10-09', 'fecha_termino' => '2026-10-12', 'dias' => 3], 'dias'],
            'dos años distintos' => [['fecha_inicio' => '2026-12-31', 'fecha_termino' => '2027-01-04', 'dias' => 2], 'fecha_termino'],
            'cuarto de jornada' => [['dias' => 0.25], 'dias'],
            'cero días' => [['dias' => 0], 'dias'],
            'sin días' => [['dias' => ''], 'dias'],
            // Con un exponente muy grande agotaría la memoria al compararlo
            'notación científica' => [['dias' => '1e0'], 'dias'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_fechas_y_dias_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->usuario('docente'))
            ->post(route('permisos-administrativos.store'), $this->datos($cambios))->assertSessionHasErrors($campo);
        $this->assertSame(0, PermisoAdministrativo::count());
    }

    public function test_no_se_piden_mas_dias_que_los_disponibles_contando_los_pendientes(): void
    {
        $this->solicitar(['fecha_inicio' => '2026-10-12', 'fecha_termino' => '2026-10-16', 'dias' => 5]);

        $this->post(route('permisos-administrativos.store'), $this->datos(['fecha_inicio' => '2026-10-19', 'fecha_termino' => '2026-10-20', 'dias' => 2]))
            ->assertSessionHasErrors(['dias' => 'Quedan 1 días disponibles en 2026, descontando las solicitudes pendientes.']);
        $this->assertSame(1, PermisoAdministrativo::count());
        $this->assertSame(0, Documento::where('titulo', 'like', '%19-10-2026%')->count());

        // Cada año calendario tiene su propio saldo
        $this->solicitar(['fecha_inicio' => '2027-03-01', 'fecha_termino' => '2027-03-05', 'dias' => 5]);
        $this->assertSame(5.0, $this->saldo(anio: 2027)->dias_pendientes);
    }

    public function test_no_se_aprueba_si_los_dias_anuales_se_redujeron_despues(): void
    {
        $documento = $this->solicitar(['fecha_inicio' => '2026-10-12', 'fecha_termino' => '2026-10-16', 'dias' => 5]);
        $this->usuario('docente')->funcionario->update(['dias_permiso_anuales' => 3]);

        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $documento))->assertSessionHasErrors('estado');
        $this->assertTrue($documento->permisoAdministrativo->fresh()->estaPendiente());
    }

    public function test_dos_permisos_no_coinciden_salvo_dos_medias_jornadas(): void
    {
        $this->solicitar(['dias' => 0.5]);
        $this->post(route('permisos-administrativos.store'), $this->datos())->assertSessionHasErrors('fecha_inicio');

        $this->solicitar(['dias' => 0.5]);
        $this->post(route('permisos-administrativos.store'), $this->datos(['dias' => 0.5]))->assertSessionHasErrors('fecha_inicio');
        $this->assertSame(1.0, $this->saldo()->dias_pendientes);
    }

    public function test_el_permiso_de_direccion_autorizado_por_el_sostenedor_queda_aprobado_con_respaldo(): void
    {
        $datos = $this->datos(['funcionario_id' => $this->usuario('direccion')->funcionario->id, 'autorizado_por_sostenedor' => 1]);
        $this->actingAs($this->usuario('direccion'));

        $this->post(route('permisos-administrativos.store'), $datos)
            ->assertSessionHasErrors(['archivo' => 'Adjunte el respaldo de la autorización del sostenedor.']);

        // No sirve para saltar el V°B° de otros funcionarios
        $this->post(route('permisos-administrativos.store'), [...$datos, 'funcionario_id' => $this->usuario('docente')->funcionario->id, 'archivo' => self::pdf()])
            ->assertSessionHasErrors('autorizado_por_sostenedor');

        $this->post(route('permisos-administrativos.store'), [...$datos, 'archivo' => self::pdf()])->assertSessionHasNoErrors();
        $documento = Documento::latest('id')->first();
        $this->assertSame(EstadoPermisoAdministrativo::Aprobado, $documento->permisoAdministrativo->estado);
        $this->assertSame('Autorizado por el sostenedor', Bitacora::firstWhere('accion', AccionBitacora::PermisoAprobado)->detalle);
        $this->get(route('documentos.show', $documento))->assertOk()->assertSee('Sostenedor');
    }

    public function test_eliminan_direccion_y_administracion_pero_no_el_solicitante(): void
    {
        $retirada = $this->solicitar();
        $this->delete(route('documentos.destroy', $retirada), ['motivo' => 'Ya no lo necesito'])->assertForbidden();
        $this->actingAs($this->usuario('administracion'))->delete(route('documentos.destroy', $retirada), ['motivo' => 'Ya no lo necesita'])->assertRedirect(route('permisos-administrativos.index'));
        $this->assertSame(0.0, $this->saldo()->dias_pendientes);

        $aprobada = $this->solicitar();
        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $aprobada));
        $this->actingAs($this->usuario('docente'))->delete(route('documentos.destroy', $aprobada), ['motivo' => 'x'])->assertForbidden();
        $this->assertSame(1.0, $this->saldo()->dias_aprobados);

        // Dirección sí puede anularla, y los días vuelven a estar disponibles
        $this->actingAs($this->usuario('direccion'))->delete(route('documentos.destroy', $aprobada), ['motivo' => 'No se usó'])->assertSessionHasNoErrors();
        $this->assertSame(6.0, $this->saldo()->diasDisponibles());
    }

    public function test_administracion_no_elimina_su_propio_permiso_resuelto(): void
    {
        $propio = $this->solicitar(['funcionario_id' => $this->usuario('administracion')->funcionario->id], 'administracion');
        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $propio))->assertSessionHasNoErrors();

        $this->actingAs($this->usuario('administracion'))->delete(route('documentos.destroy', $propio), ['motivo' => 'x'])->assertForbidden();
        $this->assertSame(1.0, $this->saldo('administracion')->dias_aprobados);
    }

    public function test_el_respaldo_se_adjunta_despues(): void
    {
        $documento = $this->solicitar();
        $this->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf()])->assertSessionHasNoErrors();

        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $documento));
        $this->actingAs($this->usuario('docente'))->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf()])->assertForbidden();
        $this->actingAs($this->usuario('administracion'))->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf()])->assertSessionHasNoErrors();
    }

    public function test_administracion_edita_una_solicitud_pendiente(): void
    {
        $documento = $this->solicitar(['fecha_inicio' => '2026-10-12', 'fecha_termino' => '2026-10-16', 'dias' => 5]);
        $this->put(route('permisos-administrativos.update', $documento), $this->datos())->assertForbidden();

        $this->actingAs($this->usuario('administracion'))->get(route('permisos-administrativos.edit', $documento))->assertOk();
        $this->put(route('permisos-administrativos.update', $documento), $this->datos(['fecha_inicio' => '2026-10-13', 'fecha_termino' => '2026-10-16', 'dias' => 4]))
            ->assertSessionHasNoErrors();

        $this->assertSame(4.0, $documento->permisoAdministrativo->fresh()->dias);
        $this->assertStringContainsString('13-10-2026', $documento->fresh()->titulo);
        $this->assertSame('Antes: Del 12-10-2026 al 16-10-2026 (5 días)', Bitacora::firstWhere('accion', AccionBitacora::DocumentoEditado)->detalle);
    }

    public function test_el_resumen_muestra_los_dias_de_cada_funcionario(): void
    {
        $documento = $this->solicitar(['dias' => 0.5]);
        $this->actingAs($this->usuario('direccion'))->put(route('permisos-administrativos.aprobar', $documento));

        $this->actingAs($this->usuario('administracion'))->get(route('permisos-administrativos.resumen'))->assertOk()
            ->assertSeeInOrder(['Funcionario Ficticio Seis', 'Docente', '6', '0,5', '0', '5,5']);
        $this->get(route('permisos-administrativos.resumen', ['anio' => 2025]))->assertOk()->assertSee('en 2025')->assertDontSee('5,5');
        $this->get(route('permisos-administrativos.resumen', ['anio' => 'x']))->assertOk()->assertSee('en 2026');
    }

    public function test_filtra_por_estado_anio_y_funcionario(): void
    {
        $this->solicitar();
        $this->solicitar(['fecha_inicio' => '2027-03-01', 'fecha_termino' => '2027-03-01'], 'utp');
        $this->actingAs($this->usuario('direccion'));
        $total = fn (array $filtros) => $this->get(route('permisos-administrativos.index', $filtros))->assertOk()->viewData('permisos')->total();

        $this->assertSame(2, $total(['estado' => 'Pendiente de V°B°']));
        $this->assertSame(0, $total(['estado' => 'Aprobado']));
        $this->assertSame(1, $total(['anio' => 2027]));
        $this->assertSame(1, $total(['nombre' => 'Seis']));
        $this->get(route('permisos-administrativos.index', ['estado' => 'Otro']))->assertRedirect(route('permisos-administrativos.index'));
    }
}
