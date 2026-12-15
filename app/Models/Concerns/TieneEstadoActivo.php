<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ficha activa o inactiva. Quien deja la escuela queda inactivo: conserva su historial,
 * pero no se elige en registros nuevos.
 */
trait TieneEstadoActivo
{
    protected function initializeTieneEstadoActivo(): void
    {
        $this->mergeCasts(['activo' => 'boolean']);
    }

    /**
     * Fichas activas, más la que ya está elegida en el registro que se edita.
     *
     * @param  Builder<static>  $consulta
     */
    #[Scope]
    protected function elegibles(Builder $consulta, ?int $actual = null): void
    {
        $consulta->where(fn (Builder $q) => $q->where('activo', true)
            ->when($actual, fn (Builder $q) => $q->orWhere('id', $actual)));
    }
}
