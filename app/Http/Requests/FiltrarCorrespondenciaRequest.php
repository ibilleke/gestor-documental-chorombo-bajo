<?php

namespace App\Http\Requests;

use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarCorrespondenciaRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve al listado sin filtros.
     */
    protected $redirectRoute = 'correspondencia.index';

    public function authorize(): bool
    {
        return $this->user()->can('correspondencia.ver');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'clase' => ['nullable', Rule::enum(ClaseCorrespondencia::class)],
            'sentido' => ['nullable', Rule::enum(SentidoCorrespondencia::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'texto' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['hasta.after_or_equal' => 'La fecha "hasta" debe ser igual o posterior a la fecha "desde".'];
    }
}
