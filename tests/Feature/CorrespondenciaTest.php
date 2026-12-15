<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use App\Models\Bitacora;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use App\Services\CorrespondenciaService;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CorrespondenciaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 10:00');
        Storage::fake(DocumentoService::DISCO);
        // El seeder registra el Oficio N° 1/2026
        $this->seed();
        $this->actingAs($this->usuario('secretaria'));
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
            'clase' => 'Oficio', 'folio' => 2, 'fecha' => '2026-12-10', 'materia' => 'Asunto ficticio',
            'emisor' => 'Dirección', 'destinatario' => 'Institución ficticia',
            'archivo' => UploadedFile::fake()->createWithContent('oficio.pdf', '%PDF-1.7 ficticio'),
            ...$cambios,
        ];
    }

    private function registrar(array $cambios = []): Documento
    {
        $this->post(route('correspondencia.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Documento::latest('id')->first();
    }

    public function test_registra_un_oficio_con_su_archivo_y_queda_en_la_bitacora(): void
    {
        $this->post(route('correspondencia.store'), $this->datos())
            ->assertSessionHas('exito', 'El Oficio N° 2/2026 fue registrado correctamente en Correspondencia.');

        $documento = Documento::latest('id')->first();
        $this->assertSame('Oficio N° 2/2026', $documento->titulo);
        $this->assertSame('Secretaría', $documento->rol->nombre);
        $this->assertFalse($documento->confidencial);
        $this->assertSame(2026, $documento->correspondencia->anio_escolar);
        Storage::disk(DocumentoService::DISCO)->assertExists($documento->archivo_ruta);
        $this->assertSame(AccionBitacora::DocumentoRegistrado, Bitacora::firstWhere('documento_id', $documento->id)->accion);

        $this->get(route('documentos.show', $documento))->assertOk()
            ->assertSee(['Asunto ficticio', 'Institución ficticia', route('correspondencia.edit', $documento)]);
    }

    public function test_sugiere_el_siguiente_folio_por_clase_y_anio(): void
    {
        $servicio = app(CorrespondenciaService::class);
        $this->registrar(['folio' => 7]);

        $this->assertSame(8, $servicio->siguienteFolio(ClaseCorrespondencia::Oficio, 2026));
        $this->assertSame(1, $servicio->siguienteFolio(ClaseCorrespondencia::Memo, 2026));
        $this->assertSame(1, $servicio->siguienteFolio(ClaseCorrespondencia::Oficio, 2027));

        $this->get(route('correspondencia.create'))->assertOk()->assertViewHas('folios', fn ($f) => $f[2026]['Oficio'] === 8 && $f[2025]['Oficio'] === 1);
        $this->get(route('panel'))->assertSee(['Próximo folio disponible en 2026', 'N° 8']);
    }

    public function test_alerta_si_el_folio_se_repite_en_el_mismo_anio(): void
    {
        $this->post(route('correspondencia.store'), $this->datos(['folio' => 1]))
            ->assertSessionHasErrors(['folio' => 'El folio N° 1 ya existe para oficios de 2026. El siguiente disponible es el N° 2.']);
        $this->assertSame([], Storage::disk(DocumentoService::DISCO)->allFiles());

        // Otra clase u otro año sí pueden usar el mismo número
        $this->registrar(['folio' => 1, 'clase' => 'Memo']);
        $this->registrar(['folio' => 1, 'fecha' => '2025-12-10']);
    }

    /**
     * Comparar el rango de un valor como "1e999999999" agotaría la memoria.
     */
    public function test_un_folio_no_entero_se_rechaza_sin_comparar_su_rango(): void
    {
        $this->actingAs($this->usuario('secretaria'))
            ->post(route('correspondencia.store'), $this->datos(['folio' => '1e9']))->assertSessionHasErrors('folio');

        $this->assertCount(1, session('errors')->get('folio'));
    }

    public function test_el_folio_de_un_documento_eliminado_no_se_reutiliza(): void
    {
        $this->registrar(['folio' => 2])->delete();

        $this->post(route('correspondencia.store'), $this->datos(['folio' => 2]))->assertSessionHasErrors('folio');
        $this->assertSame(3, app(CorrespondenciaService::class)->siguienteFolio(ClaseCorrespondencia::Oficio, 2026));
    }

    public function test_si_dos_personas_usan_el_mismo_folio_a_la_vez_la_segunda_recibe_el_aviso(): void
    {
        $secretaria = $this->usuario('secretaria');
        $datos = ['sentido' => SentidoCorrespondencia::Emitida, 'clase' => ClaseCorrespondencia::Oficio, 'folio' => 1, 'numero_origen' => null, 'confidencial' => false] + $this->datos();
        $cantidad = Documento::count();

        // Se llama al servicio sin la validación previa, como ocurre cuando ambas la pasan al mismo tiempo
        try {
            app(CorrespondenciaService::class)->registrar($secretaria, $secretaria->roles->first(), $datos, $datos['archivo']);
            $this->fail('Debió rechazar el folio.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('El folio N° 1 ya existe', $e->errors()['folio'][0]);
        }

        $this->assertSame($cantidad, Documento::count());
        $this->assertSame([], Storage::disk(DocumentoService::DISCO)->allFiles());
    }

    public function test_valida_los_datos_obligatorios_y_la_fecha(): void
    {
        $this->post(route('correspondencia.store'), [])
            ->assertSessionHasErrors(['clase', 'folio', 'fecha', 'materia', 'emisor', 'destinatario', 'archivo']);
        $this->post(route('correspondencia.store'), $this->datos(['fecha' => '2026-12-15']))
            ->assertSessionHasErrors(['fecha' => 'La fecha del documento no puede ser posterior a hoy.']);
        $this->post(route('correspondencia.store'), $this->datos(['clase' => 'Circular', 'folio' => 0]))
            ->assertSessionHasErrors(['clase', 'folio']);
    }

    public function test_reserva_el_siguiente_numero_y_luego_lo_usa(): void
    {
        $this->post(route('correspondencia.reservas.store'), ['clase' => 'Oficio', 'motivo' => 'Motivo ficticio'])
            ->assertRedirect(route('correspondencia.reservas'))->assertSessionHas('exito', 'Número reservado: Oficio N° 2/2026.');
        $reserva = Correspondencia::whereNull('documento_id')->sole();
        $this->assertSame('Oficio N° 2/2026', Bitacora::firstWhere('accion', AccionBitacora::FolioReservado)->detalle);

        // El número queda ocupado y no se puede tomar por fuera de la reserva
        $this->post(route('correspondencia.store'), $this->datos(['folio' => 2]))
            ->assertSessionHasErrors(['folio' => 'El folio N° 2 está reservado. Para usarlo, regístrelo desde "Números reservados".']);
        $this->registrar(['folio' => 3]);

        $this->get(route('correspondencia.create', ['reserva' => $reserva->id]))->assertOk()->assertSee('Oficio N° 2/2026');

        // Se ignoran la clase y el folio enviados: valen los de la reserva
        $documento = $this->registrar(['reserva' => $reserva->id, 'clase' => 'Memo', 'folio' => 99]);
        $this->assertSame('Oficio N° 2/2026', $documento->titulo);
        $this->assertSame($reserva->id, $documento->correspondencia->id);

        $this->get(route('correspondencia.reservas'))->assertSee('No hay números reservados.');
        $this->post(route('correspondencia.store'), $this->datos(['reserva' => $reserva->id]))->assertNotFound();
    }

    public function test_la_fecha_debe_ser_del_anio_del_numero_reservado(): void
    {
        $reserva = Correspondencia::factory()->reservada()->create(['folio' => 2, 'anio_escolar' => 2026]);

        $this->post(route('correspondencia.store'), $this->datos(['reserva' => $reserva->id, 'fecha' => '2025-12-10']))
            ->assertSessionHasErrors('fecha');
        $this->assertTrue($reserva->fresh()->estaReservada());
    }

    public function test_la_reserva_exige_un_motivo_y_el_permiso(): void
    {
        $this->post(route('correspondencia.reservas.store'), ['clase' => 'Oficio'])->assertSessionHasErrors('motivo');

        $this->actingAs($this->usuario('utp'));
        $this->get(route('correspondencia.reservas'))->assertForbidden();
        $this->post(route('correspondencia.reservas.store'), ['clase' => 'Oficio', 'motivo' => 'x'])->assertForbidden();
        $this->assertSame(0, Correspondencia::whereNull('documento_id')->count());
    }

    public function test_edita_los_datos_y_registra_el_cambio_de_folio(): void
    {
        $documento = $this->registrar();
        $this->get(route('correspondencia.edit', $documento))->assertOk()->assertSee('Asunto ficticio');

        $this->put(route('correspondencia.update', $documento), $this->datos(['folio' => 5, 'materia' => 'Asunto corregido']))
            ->assertSessionHasNoErrors()->assertRedirect(route('documentos.show', $documento));

        $documento->refresh();
        $this->assertSame('Oficio N° 5/2026', $documento->titulo);
        $this->assertSame('Asunto corregido', $documento->correspondencia->materia);
        $this->assertSame('Campos: folio, materia. Antes: Oficio N° 2/2026', Bitacora::firstWhere('accion', AccionBitacora::DocumentoEditado)->detalle);

        $this->put(route('correspondencia.update', $documento), $this->datos(['folio' => 1]))->assertSessionHasErrors('folio');

        // Guardar sin cambios no agrega registros
        $this->put(route('correspondencia.update', $documento), $this->datos(['folio' => 5, 'materia' => 'Asunto corregido']))->assertSessionHasNoErrors();
        $this->assertSame(1, Bitacora::where('accion', AccionBitacora::DocumentoEditado)->count());
    }

    public function test_solo_direccion_marca_un_documento_como_confidencial(): void
    {
        $this->get(route('correspondencia.create'))->assertDontSee('Documento confidencial');
        $this->post(route('correspondencia.store'), $this->datos(['confidencial' => 1]))->assertSessionHasErrors('confidencial');

        $this->actingAs($this->usuario('direccion'))->get(route('correspondencia.create'))->assertSee('Documento confidencial');
        $documento = $this->registrar(['confidencial' => 1, 'materia' => 'Asunto reservado']);
        $this->assertTrue($documento->confidencial);
        $this->get(route('correspondencia.index'))->assertSee('Asunto reservado');

        $this->actingAs($this->usuario('utp'))->get(route('correspondencia.index'))->assertOk()->assertDontSee('Asunto reservado');
        $this->actingAs($this->usuario('secretaria'))->get(route('correspondencia.edit', $documento))->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosRecibida(array $cambios = []): array
    {
        $datos = $this->datos(['sentido' => 'Recibida', 'numero_origen' => '345-B', 'emisor' => 'Institución ficticia', 'destinatario' => 'Dirección']);
        unset($datos['folio']);

        return [...$datos, ...$cambios];
    }

    public function test_un_documento_recibido_guarda_su_numero_de_origen_y_no_usa_folio(): void
    {
        $this->get(route('correspondencia.create', ['recibida' => 1]))->assertOk()
            ->assertSee('Registrar documento recibido')->assertSee('Número del documento')->assertDontSee('Número de folio');

        $this->post(route('correspondencia.store'), $this->datosRecibida())->assertSessionHasNoErrors();

        $documento = Documento::latest('id')->first();
        $this->assertSame('Oficio recibido N° 345-B', $documento->titulo);
        $this->assertNull($documento->correspondencia->folio);
        $this->assertSame(2, app(CorrespondenciaService::class)->siguienteFolio(ClaseCorrespondencia::Oficio, 2026));

        $this->get(route('correspondencia.index'))->assertSee('De: Institución ficticia')->assertSee('Para: Destinatario ficticio');
    }

    public function test_un_numero_recibido_puede_coincidir_con_un_folio_propio_o_con_el_de_otra_institucion(): void
    {
        foreach ([[], ['emisor' => 'Otra institución'], ['clase' => 'Memo'], ['fecha' => '2025-12-10']] as $cambios) {
            $this->post(route('correspondencia.store'), $this->datosRecibida(['numero_origen' => '1', ...$cambios]))->assertSessionHasNoErrors();
        }
        // Sin número, se aceptan varios del mismo emisor
        $this->post(route('correspondencia.store'), $this->datosRecibida(['numero_origen' => '']))->assertSessionHasNoErrors();
        $this->post(route('correspondencia.store'), $this->datosRecibida(['numero_origen' => '']))->assertSessionHasNoErrors();

        $this->assertSame(6, Correspondencia::where('sentido', 'Recibida')->count());
        $this->assertSame(2, Documento::where('titulo', 'Oficio recibido sin número')->count());
    }

    public function test_avisa_si_el_mismo_documento_recibido_se_registra_dos_veces(): void
    {
        $this->post(route('correspondencia.store'), $this->datosRecibida())->assertSessionHasNoErrors();

        $this->post(route('correspondencia.store'), $this->datosRecibida())
            ->assertSessionHasErrors(['numero_origen' => 'Ya se registró el Oficio N° 345-B de Institución ficticia de 2026.']);

        // Si el primero se eliminó por error, se puede registrar de nuevo
        Documento::latest('id')->first()->delete();
        $this->post(route('correspondencia.store'), $this->datosRecibida())->assertSessionHasNoErrors();
    }

    public function test_no_se_mezclan_los_datos_de_emitidos_y_recibidos(): void
    {
        $this->post(route('correspondencia.store'), $this->datosRecibida(['folio' => 9]))->assertSessionHasErrors('folio');
        $this->post(route('correspondencia.store'), $this->datos(['numero_origen' => '9']))->assertSessionHasErrors('numero_origen');
        $this->post(route('correspondencia.store'), $this->datos(['sentido' => 'Otro']))->assertSessionHasErrors('sentido');

        // El sentido no cambia al editar, aunque se envíe otro
        $documento = Correspondencia::factory()->recibida()->create()->documento;
        $this->get(route('correspondencia.edit', $documento))->assertOk()->assertDontSee('Número de folio');
        $this->put(route('correspondencia.update', $documento), $this->datosRecibida(['sentido' => 'Emitida', 'numero_origen' => '77']))->assertSessionHasNoErrors();
        $this->assertTrue($documento->fresh()->correspondencia->esRecibida());
        $this->assertSame('Oficio recibido N° 77', $documento->fresh()->titulo);

        // Una reserva es siempre de un documento emitido
        $reserva = Correspondencia::factory()->reservada()->create(['folio' => 2]);
        $this->assertSame('Oficio N° 2/2026', $this->registrar(['sentido' => 'Recibida', 'reserva' => $reserva->id])->titulo);
    }

    public function test_filtra_emitidos_y_recibidos(): void
    {
        $this->post(route('correspondencia.store'), $this->datosRecibida());

        foreach ([['sentido' => 'Recibida'], ['texto' => '345-B']] as $filtro) {
            $this->assertSame(['Oficio recibido N° 345-B'], $this->get(route('correspondencia.index', $filtro))->viewData('documentos')->pluck('titulo')->all());
        }
        $this->assertSame(['Oficio ficticio de prueba'], $this->get(route('correspondencia.index', ['sentido' => 'Emitida']))->viewData('documentos')->pluck('titulo')->all());
    }

    public function test_los_permisos_de_cada_rol(): void
    {
        $documento = $this->registrar();

        // UTP solo consulta
        $this->actingAs($this->usuario('utp'))->get(route('correspondencia.index'))->assertOk()
            ->assertSee('Asunto ficticio')->assertDontSee('Registrar memo u oficio')->assertDontSee('Números reservados');
        $this->get(route('correspondencia.create'))->assertForbidden();
        $this->post(route('correspondencia.store'), $this->datos(['folio' => 9]))->assertForbidden();
        $this->put(route('correspondencia.update', $documento), $this->datos())->assertForbidden();

        foreach (['administracion', 'convivencia', 'docente', 'apoderado'] as $ajeno) {
            $this->actingAs($this->usuario($ajeno))->get(route('correspondencia.index'))->assertForbidden();
            $this->get(route('panel'))->assertOk()->assertDontSee('Correspondencia');
        }
    }

    public function test_filtra_el_listado(): void
    {
        $this->registrar(['clase' => 'Memo', 'folio' => 1, 'materia' => 'Uso del 100% de horas', 'fecha' => '2026-03-05']);
        $this->registrar(['folio' => 2, 'materia' => 'Mantención', 'destinatario' => 'Proveedor ficticio', 'fecha' => '2026-08-01']);

        $ver = fn (array $filtros) => $this->get(route('correspondencia.index', $filtros))->assertOk()
            ->viewData('documentos')->pluck('titulo')->all();

        $this->assertSame(['Memo N° 1/2026'], $ver(['clase' => 'Memo']));
        $this->assertSame(['Oficio N° 2/2026'], $ver(['texto' => 'proveedor']));
        $this->assertSame(['Oficio N° 2/2026'], $ver(['texto' => '2']));
        $this->assertSame(['Memo N° 1/2026'], $ver(['texto' => '100%']));
        $this->assertSame([], $ver(['texto' => '100_']));
        $this->assertSame(['Oficio N° 2/2026'], $ver(['desde' => '2026-07-01', 'hasta' => '2026-09-01']));
        $this->get(route('correspondencia.index', ['texto' => 'inexistente']))->assertSee('No hay documentos que coincidan con los filtros.');
        $this->get(route('correspondencia.index', ['desde' => '2026-09-01', 'hasta' => '2026-07-01']))
            ->assertRedirect(route('correspondencia.index'))->assertSessionHasErrors('hasta');
    }

    public function test_el_listado_muestra_20_por_pagina(): void
    {
        Correspondencia::factory()->count(21)->create();

        $this->get(route('correspondencia.index'))->assertOk()->assertViewHas('documentos', fn ($d) => $d->count() === 20 && $d->total() === 22);
    }

    public function test_con_mas_de_un_rol_habilitado_se_elige_el_rol_emisor(): void
    {
        $usuario = $this->usuario('secretaria');
        $direccion = Rol::firstWhere('nombre', 'Dirección');
        $usuario->roles()->attach($direccion);
        $this->actingAs($usuario->fresh());

        $this->get(route('correspondencia.create'))->assertSee('Emitido como');
        $this->post(route('correspondencia.store'), $this->datos())->assertSessionHasErrors('rol_id');
        $this->post(route('correspondencia.store'), $this->datos(['rol_id' => Rol::firstWhere('nombre', 'Docente')->id]))->assertSessionHasErrors('rol_id');

        $this->assertSame('Dirección', $this->registrar(['rol_id' => $direccion->id])->rol->nombre);
    }

    public function test_la_edicion_de_correspondencia_no_abre_otros_tipos_de_documento(): void
    {
        $acuerdo = Documento::firstWhere('titulo', 'Acuerdo ficticio de prueba');

        $this->actingAs($this->usuario('direccion'))->get(route('correspondencia.edit', $acuerdo))->assertNotFound();
        $this->put(route('correspondencia.update', $acuerdo), $this->datos())->assertNotFound();
        $this->assertSame('Acuerdo ficticio de prueba', $acuerdo->fresh()->titulo);
    }
}
