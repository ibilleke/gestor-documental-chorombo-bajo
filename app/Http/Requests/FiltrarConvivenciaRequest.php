<?php

namespace App\Http\Requests;

use App\Enums\TipoAcuerdo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarConvivenciaRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve al listado sin filtros.
     */
    protected $redirectRoute = 'convivencia.index';

    public function authorize(): bool
    {
        return $this->user()->can('acuerdos.ver');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['nullable', Rule::enum(TipoAcuerdo::class)],
            'estudiante' => ['nullable', 'string', 'max:100'],
            'estudiante_id' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }
}
