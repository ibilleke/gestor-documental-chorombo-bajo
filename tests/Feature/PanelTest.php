<?php

namespace Tests\Feature;

use App\Enums\TipoDocumento;
use App\Models\AcuerdoApoderado;
use App\Models\Documento;
use App\Models\ReunionComunal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Últimos documentos en el inicio (DESIGN §5.2).
 */
class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        // Cada prueba crea sus propios documentos
        Documento::query()->delete();
    }

    private function entrarComo(string $prefijo): static
    {
        return $this->actingAs(User::firstWhere('email', "{$prefijo}@ejemplo.cl"));
    }

    private function documento(TipoDocumento $tipo, string $titulo, array $datos = []): Documento
    {
        return Documento::factory()->tipo($tipo)->create(['titulo' => $titulo, ...$datos]);
    }

    private function convivencia(string $titulo): Documento
    {
        $documento = $this->documento(TipoDocumento::Convivencia, $titulo);
        AcuerdoApoderado::factory()->create(['documento_id' => $documento->id, 'ambito' => 'Ámbito reservado ficticio']);

        return $documento;
    }

    public function test_direccion_ve_los_cinco_ultimos_registrados_aunque_tengan_fecha_antigua(): void
    {
        foreach (range(1, 5) as $n) {
            $this->documento(TipoDocumento::Correspondencia, "Oficio ficticio {$n}");
        }
        $this->documento(TipoDocumento::Correspondencia, 'Oficio antiguo recién cargado', ['fecha' => '2026-03-01']);

        $this->entrarComo('direccion')->get(route('panel'))
            ->assertSeeInOrder(['Últimos documentos registrados', 'Oficio antiguo recién cargado', 'Oficio ficticio 5', 'Oficio ficticio 2', 'Ver todos en el buscador'])
            ->assertDontSee('Oficio ficticio 1')
            ->assertDontSee('Últimos registros de Convivencia');
    }

    public function test_administracion_ve_solo_permisos_y_reuniones_no_confidenciales(): void
    {
        $this->documento(TipoDocumento::Correspondencia, 'Oficio ajeno');
        $this->convivencia('Acuerdo ajeno');
        $this->documento(TipoDocumento::ReunionComunal, 'Reunión reservada', ['confidencial' => true]);
        $this->documento(TipoDocumento::PermisoAdministrativo, 'Permiso visible');
        $reunion = $this->documento(TipoDocumento::ReunionComunal, 'Reunión visible');
        ReunionComunal::factory()->create(['documento_id' => $reunion->id]);

        $this->entrarComo('administracion')->get(route('panel'))
            ->assertSee(['Reunión visible', 'Permiso visible'])
            ->assertDontSee(['Oficio ajeno', 'Acuerdo ajeno', 'Ámbito reservado ficticio', 'Reunión reservada']);
    }

    public function test_convivencia_ve_solo_lo_de_su_modulo_y_sin_eliminados(): void
    {
        $this->convivencia('Acuerdo vigente');
        $this->convivencia('Acuerdo eliminado')->delete();
        $this->documento(TipoDocumento::ReunionComunal, 'Reunión visible');

        $this->entrarComo('convivencia')->get(route('panel'))
            ->assertSee(['Últimos registros de Convivencia', 'Acuerdo vigente', 'Ámbito reservado ficticio', 'Confidencial'])
            ->assertDontSee(['Acuerdo eliminado', 'Reunión visible', 'Últimos documentos registrados']);
    }

    public function test_los_demas_roles_no_ven_la_tarjeta(): void
    {
        $this->convivencia('Acuerdo ajeno');

        foreach (['secretaria', 'utp', 'docente', 'apoderado'] as $rol) {
            $this->entrarComo($rol)->get(route('panel'))->assertOk()
                ->assertDontSee(['Últimos documentos registrados', 'Últimos registros de Convivencia', 'Acuerdo ajeno']);
        }
    }

    public function test_sin_documentos_muestra_un_aviso(): void
    {
        $this->entrarComo('direccion')->get(route('panel'))
            ->assertSee('Todavía no hay documentos.')->assertDontSee('Ver todos en el buscador');
    }

    public function test_el_boton_buscar_aparece_solo_para_quien_usa_el_buscador(): void
    {
        $this->entrarComo('secretaria')->get(route('panel'))->assertSee('Buscar documento</a>', false);
        $this->entrarComo('docente')->get(route('panel'))->assertDontSee('Buscar documento');
    }

    public function test_la_cantidad_de_consultas_no_depende_de_los_documentos(): void
    {
        $contar = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->entrarComo('direccion')->get(route('panel'))->assertOk();

            return count(DB::getQueryLog());
        };

        $this->convivencia('Acuerdo 1');
        $contar();
        $conUno = $contar();
        foreach (range(2, 5) as $n) {
            $this->convivencia("Acuerdo {$n}");
        }

        $this->assertSame($conUno, $contar());
    }
}
