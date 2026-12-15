<?php

namespace App\Http\Requests;

use App\Enums\AccionBitacora;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarBitacoraRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve a la bitácora sin filtros.
     */
    protected $redirectRoute = 'bitacora.index';

    public function authorize(): bool
    {
        return $this->user()->can('bitacora.ver');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer'],
            'accion' => ['nullable', Rule::enum(AccionBitacora::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }
}
