<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\User;
use App\Services\DocumentoService;
use Database\Seeders\PruebaUsabilidadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Comprueba que las tareas de PRUEBA_USABILIDAD.md se puedan hacer con los datos cargados.
 */
class PruebaUsabilidadSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DocumentoService::DISCO);
        Storage::fake('local');
    }

    private function cargar(): void
    {
        $this->seed();
        $this->seed(PruebaUsabilidadSeeder::class);
    }

    /**
     * @return list<string>
     */
    private function buscar(string $usuario, string $texto): array
    {
        return $this->actingAs(User::firstWhere('email', "{$usuario}@ejemplo.cl"))->get(route('buscador.index', ['texto' => $texto]))
            ->assertOk()->viewData('documentos')->getCollection()->all();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function fechas(): array
    {
        // A comienzos de año, los documentos quedan repartidos en dos años de folios
        return ['fin de año' => ['2026-12-14 10:00'], 'comienzo de año' => ['2027-01-08 10:00'], 'fin de semana' => ['2026-10-10 10:00']];
    }

    #[DataProvider('fechas')]
    public function test_las_tareas_se_pueden_hacer_con_los_datos_cargados(string $fecha): void
    {
        $this->travelTo($fecha);
        $this->cargar();

        foreach (['direccion', 'secretaria', 'convivencia'] as $usuario) {
            $this->assertCount(2, $this->buscar($usuario, 'Estudiante Ficticia D'), $usuario);
            $this->assertCount(1, $this->buscar($usuario, 'Estudiante Ficticia D pedagógico'), $usuario);
        }

        foreach (['direccion', 'secretaria', 'utp'] as $usuario) {
            $this->assertCount(2, $oficios = $this->buscar($usuario, 'techumbre'), $usuario);
            $this->get(route('documentos.archivo', $oficios[0]))->assertOk();
        }
        $this->get(route('documentos.archivo', $this->buscar('convivencia', 'minuta mesa comunal')[0]))->assertOk();

        $this->actingAs(User::firstWhere('email', 'direccion@ejemplo.cl'))->get(route('panel'))->assertSee('Permisos pendientes de V°B°: 1');
        Storage::disk('local')->assertExists(array_map(
            fn (string $archivo) => PruebaUsabilidadSeeder::CARPETA."/{$archivo}", ['oficio-escaneado.pdf', 'minuta-escaneada.pdf', 'entrevista-escaneada.pdf'],
        ));
    }

    public function test_no_se_carga_dos_veces_ni_en_produccion(): void
    {
        $this->cargar();
        $total = Documento::count();

        foreach (['testing', 'production'] as $entorno) {
            $this->app['env'] = $entorno;
            try {
                // Directo, porque en producción el comando pide una confirmación
                $this->app->make(PruebaUsabilidadSeeder::class)->setContainer($this->app)->__invoke();
                $this->fail("Debió rechazar la carga en {$entorno}.");
            } catch (RuntimeException) {
                $this->assertSame($total, Documento::count());
            }
        }
    }
}
