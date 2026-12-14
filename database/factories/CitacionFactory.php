<?php

namespace Database\Factories;

use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use App\Enums\TipoDocumento;
use App\Models\Citacion;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Citacion>
 */
class CitacionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'documento_id' => Documento::factory()->tipo(TipoDocumento::Citacion),
            'estudiante_id' => Estudiante::factory(),
            'apoderado_id' => fn (array $datos) => Estudiante::find($datos['estudiante_id'])->apoderado_id,
            'funcionario_id' => Funcionario::factory(),
            'fecha_hora' => now()->addWeek()->startOfHour(),
            'motivo' => MotivoCitacion::Pedagogico,
            'estado' => EstadoCitacion::Programada,
        ];
    }
}
