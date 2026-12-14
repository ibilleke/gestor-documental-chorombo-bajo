<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ActualizarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('usuario'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->route('usuario'))],
            // La contraseña propia exige indicar la actual (CambiarClaveRequest)
            'password' => $this->user()->is($this->route('usuario'))
                ? ['prohibited']
                : ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * La contraseña vacía conserva la actual.
     *
     * @return array<string, string>
     */
    public function datos(): array
    {
        return array_filter($this->validated(), filled(...));
    }
}
