<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarPersonasRequest extends FormRequest
{
    public const ESTADOS = ['activas' => 'Activas', 'inactivas' => 'Inactivas', 'todas' => 'Todas'];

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
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in(array_keys(self::ESTADOS))],
        ];
    }

    /**
     * Sin filtro se muestran las fichas activas.
     */
    public function estado(): string
    {
        return $this->validated('estado') ?? 'activas';
    }

    /**
     * @param  Builder<covariant Model>  $consulta
     */
    public function aplicar(Builder $consulta): void
    {
        $consulta
            ->when($this->validated('buscar'), fn (Builder $q, string $texto) => $q->buscar($texto))
            ->when($this->estado() !== 'todas', fn (Builder $q) => $q->where('activo', $this->estado() === 'activas'));
    }
}
