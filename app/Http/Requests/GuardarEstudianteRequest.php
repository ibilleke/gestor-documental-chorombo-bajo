<?php

namespace App\Http\Requests;

class GuardarEstudianteRequest extends GuardarPersonaRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->reglasComunes('estudiantes', 'estudiante'),
            'curso' => ['required', 'string', 'max:50'],
            'apoderado_id' => ['bail', 'required', 'integer', 'exists:apoderados,id'],
        ];
    }
}
