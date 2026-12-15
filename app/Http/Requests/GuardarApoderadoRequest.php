<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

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
     * Las citaciones se dirigen al apoderado del estudiante: no puede quedar inactivo con pupilos activos.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validador) {
            if ($this->has('activo') && ! $this->boolean('activo')
                && $this->route('apoderado')?->estudiantes()->where('activo', true)->exists()) {
                $validador->errors()->add('activo', 'Tiene estudiantes activos a su cargo. Cambie primero el apoderado de esos estudiantes o marque sus fichas como inactivas.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'telefono.regex' => 'El teléfono solo admite números y espacios (ej.: +56 9 1234 5678).'];
    }
}
