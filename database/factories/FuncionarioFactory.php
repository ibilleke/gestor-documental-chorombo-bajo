<?php

namespace Database\Factories;

use App\Models\Funcionario;
use App\Support\Run;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Funcionario>
 */
class FuncionarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Rango alto, para no coincidir con el RUN de una persona real
            'run' => Run::desdeNumero(fake()->unique()->numberBetween(45_000_000, 49_999_999)),
            'nombre' => fake()->name(),
            'cargo' => fake()->randomElement(['Docente', 'Asistente de la educación']),
        ];
    }
}
