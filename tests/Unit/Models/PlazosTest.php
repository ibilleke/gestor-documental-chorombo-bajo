<?php

namespace Tests\Unit\Models;

use App\Enums\EstadoCitacion;
use App\Enums\EstadoCompromiso;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\EstadoSolicitudRol;
use App\Models\Citacion;
use App\Models\Compromiso;
use App\Models\PermisoAdministrativo;
use App\Models\SolicitudRol;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Estados y fechas de compromisos, citaciones, permisos y solicitudes.
 */
class PlazosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 10:00');
    }

    /**
     * @return array<string, array{0: string, 1: EstadoCompromiso, 2: string}>
     */
    public static function compromisos(): array
    {
        return [
            'ayer' => ['2026-12-15', EstadoCompromiso::Pendiente, 'vencido'],
            'hoy' => ['2026-12-16', EstadoCompromiso::Pendiente, 'proximo'],
            'último día de aviso' => ['2026-12-23', EstadoCompromiso::Pendiente, 'proximo'],
            'después del aviso' => ['2026-12-24', EstadoCompromiso::Pendiente, 'pendiente'],
            'cumplido y con fecha pasada' => ['2026-12-01', EstadoCompromiso::Cumplido, 'cumplido'],
        ];
    }

    #[DataProvider('compromisos')]
    public function test_situacion_de_un_compromiso(string $fecha, EstadoCompromiso $estado, string $situacion): void
    {
        $this->assertSame($situacion, (new Compromiso(['fecha_limite' => $fecha, 'estado' => $estado]))->situacion());
    }

    public function test_falta_la_asistencia_solo_de_citaciones_pasadas_y_sin_resolver(): void
    {
        $falta = fn (EstadoCitacion $estado, string $fecha) => (new Citacion(['estado' => $estado, 'fecha_hora' => $fecha]))->faltaAsistencia();

        $this->assertTrue($falta(EstadoCitacion::Programada, '2026-12-16 09:59:00'));
        $this->assertTrue($falta(EstadoCitacion::Reprogramada, '2026-12-15 12:00:00'));
        $this->assertFalse($falta(EstadoCitacion::Programada, '2026-12-16 10:01:00'));
        $this->assertFalse($falta(EstadoCitacion::Asistio, '2026-12-15 12:00:00'));
        $this->assertFalse($falta(EstadoCitacion::NoAsistio, '2026-12-15 12:00:00'));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: float, 3: string}>
     */
    public static function permisos(): array
    {
        return [
            'media jornada' => ['2026-12-18', '2026-12-18', 0.5, '18-12-2026 (0,5 día)'],
            'un día' => ['2026-12-18', '2026-12-18', 1, '18-12-2026 (1 día)'],
            'varios días' => ['2026-12-17', '2026-12-18', 1.5, 'Del 17-12-2026 al 18-12-2026 (1,5 días)'],
        ];
    }

    #[DataProvider('permisos')]
    public function test_resumen_de_un_permiso(string $inicio, string $termino, float $dias, string $resumen): void
    {
        $permiso = new PermisoAdministrativo(['fecha_inicio' => $inicio, 'fecha_termino' => $termino, 'dias' => $dias]);

        $this->assertSame($resumen, $permiso->resumen());
    }

    public function test_solo_el_estado_pendiente_esta_pendiente(): void
    {
        foreach (EstadoPermisoAdministrativo::cases() as $estado) {
            $this->assertSame($estado === EstadoPermisoAdministrativo::Pendiente, (new PermisoAdministrativo(['estado' => $estado]))->estaPendiente());
        }
        foreach (EstadoSolicitudRol::cases() as $estado) {
            $this->assertSame($estado === EstadoSolicitudRol::Pendiente, (new SolicitudRol(['estado' => $estado]))->estaPendiente());
        }
    }
}
