<?php

namespace Database\Factories;

use App\Enums\TipoDocumento;
use App\Enums\TipoRed;
use App\Models\Documento;
use App\Models\ReunionComunal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReunionComunal>
 */
class ReunionComunalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'documento_id' => Documento::factory()->tipo(TipoDocumento::ReunionComunal),
            'tipo_red' => TipoRed::Directores,
            'fecha' => today(),
        ];
    }
}
