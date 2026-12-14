<?php

namespace Database\Factories;

use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PermisoAdministrativo>
 */
class PermisoAdministrativoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'documento_id' => Documento::factory()->tipo(TipoDocumento::PermisoAdministrativo),
            'funcionario_id' => Funcionario::factory(),
            'fecha_inicio' => today(),
            'fecha_termino' => today(),
            'dias' => 1,
            'estado' => EstadoPermisoAdministrativo::Pendiente,
        ];
    }
}
