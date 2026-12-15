<?php

namespace App\Http\Requests;

class GuardarEstudianteRequest extends GuardarPersonaRequest
{
    use EligePersona;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $estudiante = $this->route('estudiante');
        $quedaActivo = $this->has('activo') ? $this->boolean('activo') : ($estudiante->activo ?? true);

        return [
            ...$this->reglasComunes('estudiantes', 'estudiante'),
            'curso' => ['required', 'string', 'max:50'],
            'apoderado_id' => ['bail', 'required', 'integer',
                // Un estudiante activo no queda a cargo de un apoderado inactivo
                $this->fichaElegible('apoderados', $quedaActivo ? null : $estudiante?->apoderado_id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'apoderado_id.exists' => 'Elija un apoderado con ficha activa.'];
    }
}
