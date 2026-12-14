<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarRolesUsuarioRequest extends FormRequest
{
    use SeleccionaRoles;

    public function authorize(): bool
    {
        return $this->user()->can('cambiarRoles', $this->route('usuario'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->reglasRoles();
    }
}
