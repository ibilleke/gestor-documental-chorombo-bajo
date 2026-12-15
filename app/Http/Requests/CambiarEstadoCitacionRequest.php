<?php

namespace App\Http\Requests;

use App\Enums\EstadoCitacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Asistencia o reprogramación. El estado "Programada" solo lo asigna el registro.
 */
class CambiarEstadoCitacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('documento'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoCitacion::class)->except(EstadoCitacion::Programada)],
            'nueva_fecha_hora' => ['exclude_unless:estado,'.EstadoCitacion::Reprogramada->value,
                'required', 'date_format:Y-m-d\TH:i', 'after:now', 'before_or_equal:'.today()->addYear()->toDateString()],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validador) {
            $citacion = $this->route('documento')->citacion;

            // La asistencia se registra desde el día de la citación
            if ($this->input('estado') !== EstadoCitacion::Reprogramada->value && $citacion->fecha_hora->isAfter(today()->endOfDay())) {
                $validador->errors()->add('estado', 'La asistencia se registra desde el día de la citación. Si cambió la fecha, use "Reprogramada".');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.required' => 'Elija el resultado de la citación.',
            'nueva_fecha_hora.required' => 'Indique la nueva fecha y hora.',
            'nueva_fecha_hora.after' => 'La nueva fecha debe ser posterior a este momento.',
            'nueva_fecha_hora.before_or_equal' => 'La nueva fecha es demasiado lejana.',
        ];
    }
}
