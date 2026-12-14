<?php

namespace Database\Factories;

use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Documento>
 */
class DocumentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'rol_id' => Rol::factory(),
            'tipo' => TipoDocumento::Correspondencia,
            'titulo' => 'Documento ficticio '.fake()->numerify('####'),
            'fecha' => today(),
        ];
    }

    public function tipo(TipoDocumento $tipo): static
    {
        return $this->state(['tipo' => $tipo]);
    }
}
