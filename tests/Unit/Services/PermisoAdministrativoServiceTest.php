<?php

namespace Tests\Unit\Services;

use App\Services\PermisoAdministrativoService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PermisoAdministrativoServiceTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: int}>
     */
    public static function periodos(): array
    {
        return [
            'un día hábil' => ['2026-12-16', '2026-12-16', 1],
            'semana de lunes a viernes' => ['2026-12-14', '2026-12-18', 5],
            'viernes a lunes' => ['2026-12-18', '2026-12-21', 2],
            'solo fin de semana' => ['2026-12-19', '2026-12-20', 0],
            'dos semanas completas' => ['2026-12-14', '2026-12-27', 10],
            'cambio a horario de verano' => ['2026-09-04', '2026-09-07', 2],
            'cambio a horario de invierno' => ['2026-04-03', '2026-04-06', 2],
            'con horas distintas' => ['2026-12-16 18:00', '2026-12-17 08:00', 2],
        ];
    }

    #[DataProvider('periodos')]
    public function test_cuenta_los_dias_de_lunes_a_viernes(string $inicio, string $termino, int $dias): void
    {
        $zona = 'America/Santiago';

        $this->assertSame($dias, PermisoAdministrativoService::diasHabiles(Carbon::parse($inicio, $zona), Carbon::parse($termino, $zona)));
    }

    public function test_no_modifica_las_fechas_recibidas(): void
    {
        $fecha = Carbon::parse('2026-12-16 10:00');
        PermisoAdministrativoService::diasHabiles($fecha, $fecha);

        $this->assertSame('2026-12-16 10:00', $fecha->format('Y-m-d H:i'));
    }

    public function test_muestra_los_dias_con_coma_y_sin_ceros_sobrantes(): void
    {
        $this->assertSame(['0', '0,5', '1', '6,5', '-1'], array_map(PermisoAdministrativoService::formatear(...), [0.0, 0.5, 1.0, 6.5, -1.0]));
    }
}
