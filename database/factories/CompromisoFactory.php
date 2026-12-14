<?php

namespace Database\Factories;

use App\Enums\EstadoCompromiso;
use App\Models\Compromiso;
use App\Models\ReunionComunal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Compromiso>
 */
class CompromisoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reunion_comunal_id' => ReunionComunal::factory(),
            'descripcion' => fake()->sentence(),
            'fecha_limite' => today()->addMonth(),
            'estado' => EstadoCompromiso::Pendiente,
        ];
    }
}
