<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\AccionSolicitudRol;
use App\Enums\TipoDocumento;
use App\Models\Apoderado;
use App\Models\Bitacora;
use App\Models\Compromiso;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pruebas transversales de seguridad (PLAN, Fase 6). Las de cada módulo están en su propio archivo.
 */
class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    private const XSS = '<script>alert("xss")</script>';

    /** Rutas sin permiso propio: solo exigen una sesión iniciada. */
    private const SOLO_SESION = ['panel', 'clave.edit', 'clave.update', 'logout'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 10:00');
        Storage::fake(DocumentoService::DISCO);
        $this->seed();
    }

    private function usuario(string $prefijo): User
    {
        return User::firstWhere('email', "{$prefijo}@ejemplo.cl");
    }

    /**
     * Rutas de la aplicación que exigen sesión. Las nuevas se incluyen solas.
     *
     * @return list<Ruta>
     */
    private function rutasProtegidas(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (Ruta $ruta) => str_starts_with($ruta->getActionName(), 'App\\')
                && ! in_array($ruta->getName(), ['login', 'login.store', 'proteccion-datos'], true))
            ->values()->all();
    }

    /**
     * Registros que las rutas necesitan y los seeders no crean.
     */
    private function crearRegistrosDeRutas(): void
    {
        Compromiso::factory()->create();
        SolicitudRol::create([
            'user_id' => $this->usuario('docente')->id, 'rol_id' => Rol::firstWhere('nombre', 'Dirección')->id,
            'accion' => AccionSolicitudRol::Asignar, 'solicitada_por' => $this->usuario('administracion')->id,
        ]);
    }

    private function pedir(Ruta $ruta)
    {
        $parametros = collect($ruta->parameterNames())->mapWithKeys(fn (string $nombre) => [$nombre => match ($nombre) {
            'documento', 'id' => Documento::firstOrFail()->id,
            'compromiso' => Compromiso::firstOrFail()->id,
            'solicitud' => SolicitudRol::firstOrFail()->id,
            'usuario' => User::firstOrFail()->id,
            'rol' => Rol::firstOrFail()->id,
            'funcionario' => Funcionario::firstOrFail()->id,
            'estudiante' => Estudiante::firstOrFail()->id,
            'apoderado' => Apoderado::firstOrFail()->id,
        }])->all();

        return $this->call($ruta->methods()[0], route($ruta->getName(), $parametros));
    }

    /**
     * Laravel omite la verificación CSRF en las pruebas; aquí se vuelve a activar.
     */
    private function activarCsrf(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    public function test_ninguna_ruta_se_abre_sin_iniciar_sesion(): void
    {
        $this->crearRegistrosDeRutas();
        $rutas = $this->rutasProtegidas();
        $this->assertGreaterThan(70, count($rutas));

        foreach ($rutas as $ruta) {
            $this->assertSame(route('login'), $this->pedir($ruta)->headers->get('Location'), $ruta->getName());
        }
    }

    public function test_un_usuario_sin_permisos_no_abre_ninguna_ruta_por_url(): void
    {
        $this->crearRegistrosDeRutas();
        $sinRoles = User::factory()->create(['debe_cambiar_clave' => false]);

        // El rol Apoderado no tiene permisos en la primera versión (D14)
        foreach ([$sinRoles, $this->usuario('apoderado')] as $usuario) {
            $this->actingAs($usuario);
            $denegados = 0;

            foreach ($this->rutasProtegidas() as $ruta) {
                if (in_array($ruta->getName(), self::SOLO_SESION, true)) {
                    continue;
                }

                $this->assertSame(403, $this->pedir($ruta)->getStatusCode(), "{$usuario->name}: {$ruta->getName()}");
                $denegados++;
            }

            $this->assertSame($denegados, Bitacora::where('user_id', $usuario->id)
                ->where('accion', AccionBitacora::AccesoDenegado)->count());
        }
    }

    public function test_un_formulario_sin_token_csrf_se_rechaza(): void
    {
        $this->activarCsrf();
        $secretaria = $this->usuario('secretaria');
        $documento = Documento::firstWhere('tipo', TipoDocumento::Correspondencia);
        $this->actingAs($secretaria)->withSession(['_token' => 'token-ficticio']);

        $this->delete(route('documentos.destroy', $documento), ['motivo' => 'Falsificado'])->assertStatus(419);
        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->delete(route('documentos.destroy', $documento), ['motivo' => 'Falsificado', '_token' => 'otro'])->assertStatus(419);
        $this->assertNotSoftDeleted($documento, deletedAtColumn: 'eliminado_en');

        // Con el token de la sesión, la solicitud sí llega al controlador
        $this->post(route('logout'), ['_token' => 'token-ficticio'])->assertRedirect();
        $this->assertGuest();
    }

    public function test_el_inicio_de_sesion_tambien_exige_el_token_csrf(): void
    {
        $this->activarCsrf();

        $this->post(route('login.store'), ['email' => 'secretaria@ejemplo.cl', 'password' => 'cualquiera'])->assertStatus(419);
        $this->assertGuest();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function inyecciones(): array
    {
        return [
            'condición siempre verdadera' => ["' OR '1'='1"],
            'comentario' => ["') OR 1=1 -- "],
            'unión con otra tabla' => ["' UNION SELECT password FROM users -- "],
            'segunda sentencia' => ["'; DROP TABLE documentos; -- "],
            'barra invertida' => ["\\' OR 1=1 #"],
        ];
    }

    #[DataProvider('inyecciones')]
    public function test_los_filtros_tratan_la_inyeccion_sql_como_texto(string $ataque): void
    {
        $this->actingAs($this->usuario('direccion'));
        $total = Documento::count();

        foreach (['texto', 'remitente', 'estudiante'] as $filtro) {
            $documentos = $this->get(route('buscador.index', [$filtro => $ataque]))->assertOk()->viewData('documentos');
            $this->assertCount(0, $documentos, $filtro);
        }

        // Los demás listados usan filtros distintos: ninguno puede fallar en la base de datos
        foreach (['correspondencia.index', 'permisos-administrativos.index', 'citaciones.index', 'convivencia.index', 'reuniones.index',
            'personas.funcionarios.index', 'personas.estudiantes.index', 'personas.apoderados.index', 'bitacora.index'] as $listado) {
            $estado = $this->get(route($listado, array_fill_keys(
                ['texto', 'buscar', 'funcionario', 'estudiante', 'usuario', 'anio', 'estado', 'accion', 'desde', 'hasta'], $ataque,
            )))->getStatusCode();
            $this->assertContains($estado, [200, 302], $listado);
        }

        $this->assertSame($total, Documento::count());
    }

    #[DataProvider('inyecciones')]
    public function test_no_se_inicia_sesion_con_inyeccion_sql(string $ataque): void
    {
        $this->post(route('login.store'), ['email' => 'direccion@ejemplo.cl', 'password' => $ataque])->assertSessionHasErrors();
        $this->post(route('login.store'), ['email' => "direccion@ejemplo.cl{$ataque}", 'password' => $ataque])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_el_texto_con_codigo_html_se_muestra_escapado_en_todas_las_pantallas(): void
    {
        $this->actingAs($this->usuario('direccion'));
        Estudiante::query()->update(['nombre' => self::XSS]);
        $pdf = fn () => UploadedFile::fake()->createWithContent(self::XSS.'.pdf', '%PDF-1.7 ficticio');

        $this->post(route('correspondencia.store'), [
            'clase' => 'Oficio', 'folio' => 90, 'fecha' => '2026-12-10', 'materia' => self::XSS,
            'emisor' => self::XSS, 'destinatario' => self::XSS, 'archivo' => $pdf(),
        ])->assertSessionHasNoErrors();
        $oficio = Documento::latest('id')->first();

        $this->post(route('reuniones.store'), [
            'titulo' => self::XSS, 'tipo_red' => 'Red de UTP', 'fecha' => '2026-12-10', 'archivo' => $pdf(),
        ])->assertSessionHasNoErrors();
        $reunion = Documento::latest('id')->first();
        $this->post(route('reuniones.compromisos.store', $reunion), ['descripcion' => self::XSS, 'fecha_limite' => '2026-12-18'])
            ->assertSessionHasNoErrors();

        $pantallas = [
            route('panel'), route('correspondencia.index'), route('documentos.show', $oficio), route('correspondencia.edit', $oficio),
            route('reuniones.index'), route('documentos.show', $reunion), route('reuniones.edit', $reunion), route('reuniones.compromisos'),
            route('buscador.index', ['texto' => self::XSS]), route('personas.estudiantes.index'),
            route('citaciones.create'), route('convivencia.create'), route('bitacora.index'),
        ];
        foreach ($pantallas as $url) {
            $this->get($url)->assertOk()->assertDontSee(self::XSS, false);
        }
        // Confirma que el texto llegó a las pantallas y no se perdió antes
        $this->get(route('documentos.show', $oficio))->assertSee(self::XSS);
        $this->get(route('reuniones.compromisos'))->assertSee(self::XSS);

        $this->delete(route('documentos.destroy', $oficio), ['motivo' => self::XSS])->assertSessionHasNoErrors();
        $this->get(route('papelera.index'))->assertOk()->assertSee(self::XSS)->assertDontSee(self::XSS, false);
    }

    public function test_ninguna_respuesta_se_puede_insertar_en_otra_pagina(): void
    {
        $oficio = Documento::firstWhere('tipo', TipoDocumento::Correspondencia);
        $respuestas = [
            $this->get(route('login'))->assertOk(),
            $this->actingAs($this->usuario('secretaria'))->get(route('documentos.show', $oficio))->assertOk(),
            $this->get(route('usuarios.index'))->assertForbidden(),
            $this->get('/pagina-inexistente')->assertNotFound(),
        ];

        foreach ($respuestas as $respuesta) {
            $respuesta->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'");
        }
    }
}
