<?php

namespace App\Http\Requests;

use App\Rules\RunValido;
use App\Support\Run;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos comunes de funcionarios, estudiantes y apoderados.
 */
abstract class GuardarPersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('personas.gestionar');
    }

    /**
     * El RUN se compara en el mismo formato en que se guarda, para detectar duplicados.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('run'))) {
            $this->merge(['run' => Run::normalizar($this->input('run'))]);
        }
    }

    /**
     * @param  string  $tabla  Tabla donde el RUN es único
     * @param  string  $parametro  Parámetro de la ruta con la ficha que se edita
     * @return array<string, mixed>
     */
    protected function reglasComunes(string $tabla, string $parametro): array
    {
        return [
            'run' => ['bail', 'required', new RunValido, Rule::unique($tabla)->ignore($this->route($parametro))],
            'nombre' => ['required', 'string', 'max:255'],
            // Una ficha nueva siempre queda activa
            ...($this->route($parametro) ? ['activo' => ['sometimes', 'required', 'boolean']] : []),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['run.unique' => 'Ya existe una ficha con ese RUN. Revise también las fichas inactivas.'];
    }
}
