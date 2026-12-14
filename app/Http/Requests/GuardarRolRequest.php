<?php

namespace App\Http\Requests;

use App\Models\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rol = $this->route('rol');

        return $rol instanceof Rol
            ? $this->user()->can('update', $rol)
            : $this->user()->can('create', Rol::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('roles')->ignore($this->route('rol'))],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'delicado' => ['nullable', 'boolean'],
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['integer', 'distinct', 'exists:permisos,id'],
        ];
    }

    /**
     * @return array{nombre: string, descripcion: ?string, delicado: bool}
     */
    public function datos(): array
    {
        return [
            'nombre' => $this->validated('nombre'),
            'descripcion' => $this->validated('descripcion'),
            'delicado' => $this->boolean('delicado'),
        ];
    }

    /**
     * @return list<int>
     */
    public function idsPermisos(): array
    {
        return array_map(intval(...), array_values($this->validated('permisos') ?? []));
    }
}
