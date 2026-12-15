<?php

namespace Database\Factories;

use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use App\Enums\TipoDocumento;
use App\Models\Correspondencia;
use App\Models\Documento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Correspondencia>
 */
class CorrespondenciaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'documento_id' => Documento::factory()->tipo(TipoDocumento::Correspondencia),
            'clase' => ClaseCorrespondencia::Oficio,
            'folio' => fake()->unique()->numberBetween(1, 99_999),
            'anio_escolar' => today()->year,
            'emisor' => 'Dirección',
            'destinatario' => 'Destinatario ficticio',
            'materia' => fake()->sentence(),
        ];
    }

    public function recibida(): static
    {
        return $this->state(['sentido' => SentidoCorrespondencia::Recibida, 'folio' => null, 'numero_origen' => fake()->numerify('###')]);
    }

    /**
     * Número reservado, sin documento asociado.
     */
    public function reservada(): static
    {
        return $this->state([
            'documento_id' => null, 'emisor' => null, 'destinatario' => null, 'materia' => null,
            'motivo_reserva' => 'Motivo ficticio',
        ]);
    }
}
