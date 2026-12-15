<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarFuncionarioRequest extends GuardarPersonaRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->reglasComunes('funcionarios', 'funcionario'),
            'cargo' => ['required', 'string', 'max:100'],
            // decimal descarta la notación científica (1e999999999), que agotaría la memoria al comparar
            'dias_permiso_anuales' => ['bail', 'required', 'numeric', 'decimal:0,2', 'between:0,30', 'multiple_of:0.5'],
            'user_id' => [
                'bail', 'nullable', 'integer', 'exists:users,id',
                Rule::unique('funcionarios')->ignore($this->route('funcionario')),
            ],
        ];
    }

    /**
     * La ficha vinculada impide aprobar los permisos propios: nadie cambia el vínculo de su cuenta.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validador) {
            $cuenta = $this->user()->id;
            $eraPropia = $this->route('funcionario')?->user_id === $cuenta;

            if ($eraPropia !== ((int) $this->input('user_id') === $cuenta)) {
                $validador->errors()->add('user_id', 'No puede vincular ni desvincular su propia cuenta. Debe hacerlo otra persona autorizada.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'dias_permiso_anuales.multiple_of' => 'Los días de permiso se indican en días o medios días (ej.: 6 o 6,5).',
            'user_id.unique' => 'Esa cuenta ya está vinculada a otro funcionario.',
        ];
    }
}
