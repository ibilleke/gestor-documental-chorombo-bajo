<?php

namespace Database\Factories;

use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Support\Run;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Estudiante>
 */
class EstudianteFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Rango alto, para no coincidir con el RUN de una persona real
            'run' => Run::desdeNumero(fake()->unique()->numberBetween(45_000_000, 49_999_999)),
            'nombre' => fake()->name(),
            'curso' => fake()->numberBetween(1, 8).'° básico',
            'apoderado_id' => Apoderado::factory(),
        ];
    }
}
