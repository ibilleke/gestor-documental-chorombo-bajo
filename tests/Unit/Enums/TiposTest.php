<?php

namespace Tests\Unit\Enums;

use App\Enums\ClaseCorrespondencia;
use App\Enums\TipoAcuerdo;
use App\Enums\TipoDocumento;
use Database\Seeders\PermisoSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TiposTest extends TestCase
{
    /**
     * @return array<string, array{0: TipoDocumento, 1: string, 2: string, 3: string}>
     */
    public static function tiposDeDocumento(): array
    {
        return [
            'correspondencia' => [TipoDocumento::Correspondencia, 'correspondencia', 'Correspondencia', 'correspondencia.index'],
            'permiso' => [TipoDocumento::PermisoAdministrativo, 'permisos_administrativos', 'Permisos administrativos', 'permisos-administrativos.index'],
            'citación' => [TipoDocumento::Citacion, 'citaciones', 'Citaciones', 'citaciones.index'],
            'convivencia' => [TipoDocumento::Convivencia, 'acuerdos', 'Convivencia', 'convivencia.index'],
            'reunión' => [TipoDocumento::ReunionComunal, 'reuniones', 'Reuniones comunales', 'reuniones.index'],
        ];
    }

    #[DataProvider('tiposDeDocumento')]
    public function test_cada_tipo_tiene_su_modulo_ruta_y_permisos(TipoDocumento $tipo, string $prefijo, string $modulo, string $ruta): void
    {
        $this->assertSame($modulo, $tipo->modulo());
        $this->assertSame($ruta, $tipo->rutaListado());

        foreach (['ver', 'crear', 'editar', 'eliminar'] as $accion) {
            $this->assertSame("{$prefijo}.{$accion}", $tipo->permiso($accion));
            $this->assertArrayHasKey($tipo->permiso($accion), PermisoSeeder::CATALOGO);
        }
    }

    public function test_las_pruebas_cubren_todos_los_tipos(): void
    {
        $this->assertSame(TipoDocumento::cases(), array_values(array_column(self::tiposDeDocumento(), 0)));
    }

    public function test_solo_se_firman_los_acuerdos_y_las_entrevistas(): void
    {
        $firmados = array_filter(TipoAcuerdo::cases(), fn (TipoAcuerdo $tipo) => $tipo->seFirma());

        $this->assertSame([TipoAcuerdo::Acuerdo, TipoAcuerdo::Entrevista], array_values($firmados));
    }

    public function test_los_tipos_de_convivencia_caben_en_su_columna(): void
    {
        foreach (TipoAcuerdo::cases() as $tipo) {
            $this->assertLessThanOrEqual(30, mb_strlen($tipo->value), $tipo->value);
        }
    }

    public function test_plural_de_las_clases_de_correspondencia(): void
    {
        $this->assertSame('memos', ClaseCorrespondencia::Memo->plural());
        $this->assertSame('oficios', ClaseCorrespondencia::Oficio->plural());
    }
}
