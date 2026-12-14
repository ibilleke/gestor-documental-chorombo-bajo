<?php

namespace App\Models\Concerns;

use App\Support\Run;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Guarda el RUN siempre en el mismo formato, para que la restricción única detecte duplicados.
 */
trait TieneRun
{
    /**
     * @return Attribute<string, string>
     */
    protected function run(): Attribute
    {
        return Attribute::make(set: fn (string $valor) => Run::normalizar($valor));
    }

    /**
     * RUN con puntos y guion, como se muestra en la interfaz: 12.345.678-5.
     */
    public function runFormateado(): string
    {
        return Run::formatear($this->run);
    }
}
