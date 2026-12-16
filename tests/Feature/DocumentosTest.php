<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\TipoDocumento;
use App\Models\Bitacora;
use App\Models\Documento;
use App\Models\PermisoAdministrativo;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DocumentosTest extends TestCase
{
    use RefreshDatabase;

    private const OLE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    private const JPG = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9";

    private const PNG = "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00\x90\x77\x53\xDE";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DocumentoService::DISCO);
        $this->seed();
    }

    private function usuario(string $nombre): User
    {
        return User::firstWhere('email', "{$nombre}@ejemplo.cl");
    }

    private static function pdf(string $nombre = 'oficio firmado.pdf'): File
    {
        return UploadedFile::fake()->createWithContent($nombre, "%PDF-1.7\ncontenido ficticio");
    }

    private function registrar(string $autor = 'secretaria', TipoDocumento $tipo = TipoDocumento::Correspondencia, ?UploadedFile $archivo = null, bool $confidencial = false): Documento
    {
        $usuario = $this->usuario($autor);

        return app(DocumentoService::class)->registrar($usuario, $usuario->roles->first(), [
            'tipo' => $tipo, 'titulo' => 'Documento ficticio', 'fecha' => today(), 'confidencial' => $confidencial,
        ], $archivo);
    }

    private function acciones(Documento $documento): array
    {
        return Bitacora::where('documento_id', $documento->id)->orderBy('id')->get()->pluck('accion')->all();
    }

    public function test_se_registra_descarga_y_elimina_un_documento_y_todo_queda_en_la_bitacora(): void
    {
        $documento = $this->registrar(archivo: self::pdf());
        $this->actingAs($this->usuario('secretaria'));

        $respuesta = $this->get(route('documentos.archivo', $documento))
            ->assertOk()
            ->assertDownload('oficio firmado.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('%PDF-', $respuesta->streamedContent());
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));

        $this->actingAs($this->usuario('direccion'));
        $this->delete(route('documentos.destroy', $documento), ['motivo' => 'Duplicado'])->assertRedirect(route('correspondencia.index'));

        $this->assertSoftDeleted($documento, deletedAtColumn: 'eliminado_en');
        $eliminado = Documento::withTrashed()->find($documento->id);
        $this->assertSame('Duplicado', $eliminado->motivo_eliminacion);
        $this->assertSame($this->usuario('direccion')->id, $eliminado->eliminado_por);
        Storage::disk(DocumentoService::DISCO)->assertExists($documento->archivo_ruta);

        $this->assertSame([
            AccionBitacora::DocumentoRegistrado, AccionBitacora::DocumentoDescargado, AccionBitacora::DocumentoEliminado,
        ], $this->acciones($documento));
        $this->assertSame(0, Bitacora::where('documento_id', $documento->id)->where('reservado', true)->count());
    }

    public function test_el_archivo_se_guarda_con_un_nombre_generado_y_sin_url(): void
    {
        $documento = $this->registrar(archivo: self::pdf('nombre original.PDF'));

        $this->assertMatchesRegularExpression('#^\d{4}/\d{2}/[0-9a-f-]{36}\.pdf$#', $documento->archivo_ruta);
        $this->assertSame('nombre original.pdf', $documento->archivo_nombre);
        $this->assertSame(1, $documento->tamano_kb);
        $this->assertFalse(config('filesystems.disks.documentos.serve', false));
        $this->assertStringStartsWith(storage_path('app/private'), config('filesystems.disks.documentos.root'));
    }

    public function test_si_falla_el_detalle_no_queda_documento_ni_archivo(): void
    {
        $secretaria = $this->usuario('secretaria');
        $cantidad = Documento::count();

        try {
            app(DocumentoService::class)->registrar($secretaria, $secretaria->roles->first(), [
                'tipo' => TipoDocumento::Correspondencia, 'titulo' => 'Incompleto', 'fecha' => today(),
            ], self::pdf(), fn () => throw new RuntimeException('falla simulada'));
            $this->fail('Debió propagar el error.');
        } catch (RuntimeException $e) {
            $this->assertSame('falla simulada', $e->getMessage());
        }

        $this->assertSame($cantidad, Documento::count());
        $this->assertSame([], Storage::disk(DocumentoService::DISCO)->allFiles());
    }

    public function test_reemplazar_el_archivo_conserva_el_anterior(): void
    {
        $documento = $this->registrar(archivo: self::pdf());
        $anterior = $documento->archivo_ruta;

        $this->actingAs($this->usuario('secretaria'))
            ->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf('corregido.pdf')])
            ->assertRedirect(route('documentos.show', $documento))->assertSessionHasNoErrors();

        $documento->refresh();
        $this->assertSame('corregido.pdf', $documento->archivo_nombre);
        $this->assertNotSame($anterior, $documento->archivo_ruta);
        Storage::disk(DocumentoService::DISCO)->assertExists([$anterior, $documento->archivo_ruta]);
        $this->assertSame("Reemplaza a {$anterior}", Bitacora::firstWhere('accion', AccionBitacora::DocumentoArchivoAdjuntado)->detalle);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function archivosValidos(): array
    {
        return [
            'PDF' => ['a.pdf', '%PDF-1.4 texto'],
            'extensión en mayúsculas' => ['a.PDF', '%PDF-1.4 texto'],
            'Word 97-2003' => ['a.doc', self::OLE.mb_convert_encoding('WordDocument', 'UTF-16LE')],
            'Word actual' => ['a.docx', "PK\x03\x04 word/document.xml"],
            'foto JPG' => ['a.jpg', self::JPG],
            'foto JPEG en mayúsculas' => ['a.JPEG', self::JPG],
            'foto PNG' => ['a.png', self::PNG],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function archivosInvalidos(): array
    {
        return [
            'tipo no permitido' => ['a.gif', 'GIF89a'],
            'programa renombrado como foto' => ['a.jpg', 'MZ ejecutable'],
            'PHP renombrado como foto' => ['a.png', '<?php echo 1;'],
            'PDF con extensión de foto' => ['a.jpg', '%PDF-1.4 texto'],
            'foto PNG con extensión JPG' => ['a.jpg', self::PNG],
            'programa' => ['a.exe', 'MZ ejecutable'],
            'programa renombrado como PDF' => ['a.pdf', 'MZ ejecutable'],
            'PHP renombrado como PDF' => ['a.pdf', '<?php echo 1;'],
            'PDF con extensión PHP' => ['a.php', '%PDF-1.4 texto'],
            'doble extensión' => ['a.pdf.php', '%PDF-1.4 texto'],
            'planilla renombrada como Word' => ['a.docx', "PK\x03\x04 xl/workbook.xml"],
            'Word con macros' => ['a.docx', "PK\x03\x04 word/document.xml word/vbaProject.bin"],
            'PDF con extensión de Word' => ['a.docx', '%PDF-1.4 texto'],
            'otro archivo de Office antiguo' => ['a.doc', self::OLE.mb_convert_encoding('Workbook', 'UTF-16LE')],
            'vacío' => ['a.pdf', ''],
        ];
    }

    #[DataProvider('archivosValidos')]
    public function test_acepta_pdf_word_y_fotos(string $nombre, string $contenido): void
    {
        $documento = $this->registrar();

        $this->actingAs($this->usuario('secretaria'))
            ->put(route('documentos.archivo.update', $documento), ['archivo' => UploadedFile::fake()->createWithContent($nombre, $contenido)])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($documento->fresh()->archivo_ruta);
    }

    #[DataProvider('archivosInvalidos')]
    public function test_rechaza_otros_archivos_aunque_cambien_de_extension(string $nombre, string $contenido): void
    {
        $documento = $this->registrar();

        $this->actingAs($this->usuario('secretaria'))
            ->put(route('documentos.archivo.update', $documento), ['archivo' => UploadedFile::fake()->createWithContent($nombre, $contenido)])
            ->assertSessionHasErrors('archivo');

        $this->assertNull($documento->fresh()->archivo_ruta);
        $this->assertSame([], Storage::disk(DocumentoService::DISCO)->allFiles());
    }

    public function test_el_archivo_pesa_como_maximo_15_mb(): void
    {
        $documento = $this->registrar();
        $this->actingAs($this->usuario('secretaria'));

        $this->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf()->size(18 * 1024)])
            ->assertSessionHasErrors(['archivo' => 'El archivo pesa 18,0 MB. El máximo es 15 MB. Intente escanearlo o fotografiarlo en menor calidad.']);
        $this->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf()->size(15 * 1024)])
            ->assertSessionHasNoErrors();
        $this->put(route('documentos.archivo.update', $documento))->assertSessionHasErrors('archivo');
    }

    public function test_un_documento_confidencial_solo_lo_ven_direccion_y_convivencia(): void
    {
        $acuerdo = $this->registrar('convivencia', TipoDocumento::Convivencia, self::pdf());

        foreach (['direccion', 'convivencia'] as $autorizado) {
            $this->actingAs($this->usuario($autorizado))->get(route('documentos.show', $acuerdo))->assertOk()->assertSee('Confidencial');
        }

        foreach (['administracion', 'secretaria', 'utp', 'docente', 'apoderado'] as $ajeno) {
            $this->actingAs($this->usuario($ajeno));
            $this->get(route('documentos.show', $acuerdo))->assertForbidden()->assertDontSee($acuerdo->titulo);
            $this->get(route('documentos.archivo', $acuerdo))->assertForbidden();
            $this->put(route('documentos.archivo.update', $acuerdo), ['archivo' => self::pdf()])->assertForbidden();
            $this->delete(route('documentos.destroy', $acuerdo), ['motivo' => 'x'])->assertForbidden();
        }

        $this->assertSame(20, Bitacora::where('documento_id', $acuerdo->id)->where('accion', AccionBitacora::AccesoDenegado)->count());
        $this->assertNotSoftDeleted($acuerdo, deletedAtColumn: 'eliminado_en');
    }

    public function test_un_oficio_confidencial_no_lo_ve_quien_solo_consulta_correspondencia(): void
    {
        $oficio = $this->registrar('direccion', confidencial: true);

        $this->actingAs($this->usuario('utp'))->get(route('documentos.show', $oficio))->assertForbidden();

        // Convivencia ve sus acuerdos, pero no los confidenciales de otros módulos que consulta
        $reunion = $this->registrar('direccion', TipoDocumento::ReunionComunal, confidencial: true);
        $this->actingAs($this->usuario('convivencia'))->get(route('documentos.show', $reunion))->assertForbidden();

        $this->actingAs($this->usuario('direccion'))->get(route('documentos.show', $oficio))->assertOk();
    }

    public function test_el_listado_visible_coincide_con_la_policy_para_cada_usuario(): void
    {
        foreach (TipoDocumento::cases() as $tipo) {
            $this->registrar('direccion', $tipo);
            $this->registrar('direccion', $tipo, confidencial: true);
        }
        // Permiso propio de Secretaría, registrado por otra persona en su nombre
        $antes = Documento::visiblesPara($this->usuario('secretaria'))->count();
        PermisoAdministrativo::factory()->create(['funcionario_id' => $this->usuario('secretaria')->funcionario->id]);
        $this->registrar()->delete();

        foreach (User::all() as $usuario) {
            $segunPolicy = Documento::withTrashed()->get()->filter(fn (Documento $d) => $usuario->can('view', $d))->pluck('id')->sort()->values();
            $segunListado = Documento::visiblesPara($usuario)->orderBy('id')->pluck('id');

            $this->assertEquals($segunPolicy, $segunListado, $usuario->email);
        }

        $this->assertSame($antes + 1, Documento::visiblesPara($this->usuario('secretaria'))->count());
        $this->assertSame(0, Documento::visiblesPara($this->usuario('docente'))->count());
        $this->assertSame(0, Documento::visiblesPara($this->usuario('apoderado'))->count());
    }

    public function test_elimina_direccion_con_un_motivo_y_no_el_autor(): void
    {
        $documento = $this->registrar();

        // Secretaría lo registró y UTP lo consulta, pero ninguna lo elimina
        foreach (['secretaria', 'utp'] as $otro) {
            $this->actingAs($this->usuario($otro))->get(route('documentos.show', $documento))->assertOk()->assertDontSee('¿Eliminar este documento?');
            $this->delete(route('documentos.destroy', $documento), ['motivo' => 'x'])->assertForbidden();
        }

        $this->actingAs($this->usuario('direccion'))->from(route('documentos.show', $documento))
            ->delete(route('documentos.destroy', $documento))
            ->assertSessionHasErrors(['motivo' => 'Indique el motivo de la eliminación.']);
        $this->assertNotSoftDeleted($documento, deletedAtColumn: 'eliminado_en');

        $this->delete(route('documentos.destroy', $documento), ['motivo' => 'Registro errado'])->assertSessionHasNoErrors();
        $this->assertSoftDeleted($documento, deletedAtColumn: 'eliminado_en');
    }

    public function test_un_documento_eliminado_no_se_abre_ni_se_descarga(): void
    {
        $documento = $this->registrar(archivo: self::pdf());
        $documento->delete();

        $this->actingAs($this->usuario('direccion'));
        $this->get(route('documentos.show', $documento))->assertNotFound();
        $this->get(route('documentos.archivo', $documento))->assertNotFound();
    }

    public function test_un_documento_sin_archivo_no_se_descarga_ni_registra_la_descarga(): void
    {
        $documento = $this->registrar();

        $this->actingAs($this->usuario('secretaria'))->get(route('documentos.archivo', $documento))->assertNotFound();
        $this->assertNotContains(AccionBitacora::DocumentoDescargado, $this->acciones($documento));
        $this->get(route('documentos.show', $documento))->assertOk()->assertSee('todavía no tiene un archivo adjunto');
    }

    public function test_solo_quien_edita_el_modulo_adjunta_archivos(): void
    {
        $documento = $this->registrar();

        $this->actingAs($this->usuario('utp'))->get(route('documentos.show', $documento))->assertDontSee('Adjuntar archivo');
        $this->put(route('documentos.archivo.update', $documento), ['archivo' => self::pdf()])->assertForbidden();
    }

    public function test_el_historial_solo_se_muestra_a_quien_ve_la_bitacora(): void
    {
        $documento = $this->registrar();

        $this->actingAs($this->usuario('direccion'))->get(route('documentos.show', $documento))->assertSee('Historial')->assertSee('Documento registrado');
        $this->actingAs($this->usuario('secretaria'))->get(route('documentos.show', $documento))->assertDontSee('Historial');
    }

    public function test_un_invitado_no_accede_a_los_documentos(): void
    {
        $documento = $this->registrar(archivo: self::pdf());

        $this->get(route('documentos.show', $documento))->assertRedirect(route('login'));
        $this->get(route('documentos.archivo', $documento))->assertRedirect(route('login'));
    }

    public function test_los_formularios_indican_que_se_aceptan_fotos(): void
    {
        $this->actingAs($this->usuario('direccion'));

        foreach (['correspondencia.create', 'convivencia.create'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('tómele una foto nítida')->assertSee('PDF, Word o foto (JPG o PNG)');
        }
    }
}
