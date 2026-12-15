<?php

namespace App\Http\Requests;

use App\Enums\EstadoPermisoAdministrativo;
use App\Models\PermisoAdministrativo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarPermisosRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve al listado sin filtros.
     */
    protected $redirectRoute = 'permisos-administrativos.index';

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', PermisoAdministrativo::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoPermisoAdministrativo::class)],
            'anio' => ['bail', 'nullable', 'integer', 'between:2000,2100'],
            'nombre' => ['nullable', 'string', 'max:100'],
        ];
    }
}
