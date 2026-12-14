<?php

namespace Database\Factories;

use App\Enums\TipoAcuerdo;
use App\Enums\TipoDocumento;
use App\Models\AcuerdoApoderado;
use App\Models\Documento;
use App\Models\Estudiante;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcuerdoApoderado>
 */
class AcuerdoApoderadoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'documento_id' => Documento::factory()->tipo(TipoDocumento::Convivencia),
            'estudiante_id' => Estudiante::factory(),
            'tipo' => TipoAcuerdo::Acuerdo,
            'ambito' => 'Ámbito ficticio',
            'fecha_firma' => today(),
        ];
    }
}
