<?php

namespace App\Http\Requests;

use App\Enums\TipoRed;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarReunionesRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve al listado sin filtros.
     */
    protected $redirectRoute = 'reuniones.index';

    public function authorize(): bool
    {
        return $this->user()->can('reuniones.ver');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo_red' => ['nullable', Rule::enum(TipoRed::class)],
            'texto' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }
}
