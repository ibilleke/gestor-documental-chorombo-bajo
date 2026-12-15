<?php

namespace App\Http\Requests;

use App\Enums\EstadoCitacion;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuscarDocumentosRequest extends FormRequest
{
    /**
     * Un filtro inválido vuelve al buscador sin filtros.
     */
    protected $redirectRoute = 'buscador.index';

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Documento::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'texto' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::enum(TipoDocumento::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'rol_id' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::in(array_column([...EstadoPermisoAdministrativo::cases(), ...EstadoCitacion::cases()], 'value'))],
            'remitente' => ['nullable', 'string', 'max:100'],
            'estudiante' => ['nullable', 'string', 'max:100'],
        ];
    }
}
