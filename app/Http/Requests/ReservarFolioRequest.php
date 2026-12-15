<?php

namespace App\Http\Requests;

use App\Enums\ClaseCorrespondencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservarFolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('correspondencia.reservar_folio');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'clase' => ['required', Rule::enum(ClaseCorrespondencia::class)],
            'motivo' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['motivo.required' => 'Indique el motivo de la reserva.'];
    }
}
