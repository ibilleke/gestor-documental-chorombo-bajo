<?php

namespace App\Http\Requests;

class GuardarApoderadoRequest extends GuardarPersonaRequest
{
    /**
     * La cuenta del portal no se vincula aquí: requiere la aprobación de Dirección (BRIEF §15, D3 y D14).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->reglasComunes('apoderados', 'apoderado'),
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^\+?\d[\d ]{7,}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'telefono.regex' => 'El teléfono solo admite números y espacios (ej.: +56 9 1234 5678).'];
    }
}
