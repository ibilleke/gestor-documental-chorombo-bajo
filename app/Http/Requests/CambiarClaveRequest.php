<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CambiarClaveRequest extends FormRequest
{
    /**
     * Cada persona cambia solo su propia contraseña (la ruta no recibe un usuario).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'clave_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:clave_actual', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['password.different' => 'La contraseña nueva debe ser distinta de la actual.'];
    }
}
