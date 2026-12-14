<?php

namespace App\Http\Requests;

/**
 * Selección de roles en un formulario: siempre al menos uno (HU-01).
 */
trait SeleccionaRoles
{
    /**
     * @return array<string, mixed>
     */
    protected function reglasRoles(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'distinct', 'exists:roles,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['roles.required' => 'Seleccione al menos un rol.'];
    }

    /**
     * @return list<int>
     */
    public function idsRoles(): array
    {
        return array_map(intval(...), array_values($this->validated('roles')));
    }
}
