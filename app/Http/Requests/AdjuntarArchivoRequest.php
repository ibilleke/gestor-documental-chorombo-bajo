<?php

namespace App\Http\Requests;

use App\Rules\ArchivoPermitido;
use Illuminate\Foundation\Http\FormRequest;

class AdjuntarArchivoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('adjuntar', $this->route('documento'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['archivo' => ['bail', 'required', new ArchivoPermitido]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Elija el archivo que desea adjuntar.',
            'archivo.uploaded' => 'No fue posible recibir el archivo. Verifique que no pese más de '.ArchivoPermitido::MAXIMO_MB.' MB e intente nuevamente.',
        ];
    }
}
