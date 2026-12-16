<?php

namespace Tests\Unit\Models;

use App\Enums\MotivoCitacion;
use App\Enums\TipoDocumento;
use App\Enums\TipoRed;
use App\Models\AcuerdoApoderado;
use App\Models\Citacion;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\PermisoAdministrativo;
use App\Models\ReunionComunal;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DocumentoTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function tamanos(): array
    {
        return [
            'un KB' => [1, '1 KB'],
            'justo antes de un MB' => [1023, '1023 KB'],
            'un MB' => [1024, '1,0 MB'],
            'con decimal' => [1536, '1,5 MB'],
            'máximo permitido' => [15360, '15,0 MB'],
        ];
    }

    #[DataProvider('tamanos')]
    public function test_muestra_el_tamano_legible(int $kb, string $texto): void
    {
        $this->assertSame($texto, (new Documento(['tamano_kb' => $kb]))->tamanoLegible());
    }

    public function test_resume_cada_tipo_e_identifica_a_su_estudiante(): void
    {
        $casos = [
            [TipoDocumento::Correspondencia, 'correspondencia', new Correspondencia(['materia' => 'Materia ficticia']), 'Materia ficticia', null],
            [TipoDocumento::Convivencia, 'acuerdoApoderado', new AcuerdoApoderado(['ambito' => 'Ámbito ficticio', 'estudiante_id' => 7]), 'Ámbito ficticio', 7],
            [TipoDocumento::Citacion, 'citacion', new Citacion(['motivo' => MotivoCitacion::Pedagogico, 'estudiante_id' => 8]), 'Motivo: Pedagógico', 8],
            [TipoDocumento::ReunionComunal, 'reunionComunal', new ReunionComunal(['tipo_red' => TipoRed::Utp]), 'Red de UTP', null],
            [TipoDocumento::PermisoAdministrativo, 'permisoAdministrativo', new PermisoAdministrativo, null, null],
        ];

        foreach ($casos as [$tipo, $relacion, $detalle, $resumen, $estudiante]) {
            $documento = (new Documento(['tipo' => $tipo]))->setRelation($relacion, $detalle);

            $this->assertSame($resumen, $documento->resumen(), $tipo->value);
            $this->assertSame($estudiante, $documento->estudianteId(), $tipo->value);
        }
    }

    public function test_un_documento_sin_detalle_no_produce_un_error(): void
    {
        $relaciones = ['correspondencia', 'acuerdoApoderado', 'citacion', 'reunionComunal', 'permisoAdministrativo'];

        foreach (TipoDocumento::cases() as $tipo) {
            $documento = (new Documento(['tipo' => $tipo]))->setRelations(array_fill_keys($relaciones, null));

            $this->assertNull($documento->resumen());
            $this->assertNull($documento->estudianteId());
        }
    }
}
