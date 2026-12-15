<?php

namespace App\Models\Concerns;

use App\Support\Run;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Guarda el RUN siempre en el mismo formato, para que la restricción única detecte duplicados.
 */
trait TieneRun
{
    /**
     * Por nombre o por RUN, con o sin puntos y guion.
     *
     * @param  Builder<static>  $consulta
     */
    #[Scope]
    protected function buscar(Builder $consulta, string $texto): void
    {
        $run = preg_replace('/[\s.\-]/', '', $texto);

        $consulta->where(function (Builder $q) use ($texto, $run) {
            $q->where('nombre', 'like', '%'.addcslashes($texto, '%_\\').'%');

            // Coincide aunque se escriba sin guion: 470000013 o 47000001-3
            if (preg_match('/^\d{4,9}[\dkK]?$/', $run)) {
                $q->orWhereRaw("REPLACE(run, '-', '') like ?", [strtoupper($run).'%']);
            }
        });
    }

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
