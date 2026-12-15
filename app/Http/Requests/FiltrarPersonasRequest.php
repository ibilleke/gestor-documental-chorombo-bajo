<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarPersonasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('personas.ver');
    }

    /**
     * Una búsqueda inválida vuelve al mismo listado sin filtros.
     */
    protected function getRedirectUrl(): string
    {
        return $this->url();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['buscar' => ['nullable', 'string', 'max:100']];
    }
}
