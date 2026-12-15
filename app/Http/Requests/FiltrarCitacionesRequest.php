<?php

namespace App\Http\Requests;

use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarCitacionesRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve al listado sin filtros.
     */
    protected $redirectRoute = 'citaciones.index';

    public function authorize(): bool
    {
        return $this->user()->can('citaciones.ver');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::in([...array_column(EstadoCitacion::cases(), 'value'), 'sin_asistencia'])],
            'motivo' => ['nullable', Rule::enum(MotivoCitacion::class)],
            'estudiante' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }
}
