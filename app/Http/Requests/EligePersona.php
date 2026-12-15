<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Formularios en que se elige una ficha de funcionario, estudiante o apoderado.
 */
trait EligePersona
{
    /**
     * Solo fichas activas, salvo la que ya tenía el registro que se edita.
     */
    protected function fichaElegible(string $tabla, ?int $actual = null): Exists
    {
        return Rule::exists($tabla, 'id')->where(fn (Builder $consulta) => $consulta->where('activo', true)
            ->when($actual, fn (Builder $q) => $q->orWhere('id', $actual)));
    }
}
