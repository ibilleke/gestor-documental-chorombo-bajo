<?php

namespace App\Http\Requests;

use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Rules\ArchivoPermitido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro y edición de una citación.
 */
class GuardarCitacionRequest extends FormRequest
{
    use EligePersona, EligeRolEmisor;

    protected function tipoDocumento(): TipoDocumento
    {
        return TipoDocumento::Citacion;
    }

    public function authorize(): bool
    {
        return $this->documento()
            ? $this->user()->can('update', $this->documento())
            : $this->user()->can('citaciones.crear');
    }

    protected function prepareForValidation(): void
    {
        abort_if($this->documento() && $this->documento()->tipo !== $this->tipoDocumento(), 404);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'funcionario_id' => ['required', 'integer', $this->fichaElegible('funcionarios', $this->documento()?->citacion->funcionario_id)],
            'motivo' => ['required', Rule::enum(MotivoCitacion::class)],
            'confidencial' => $this->user()->can('documentos.ver_confidenciales') ? ['boolean'] : ['prohibited'],
        ];

        // Una citación reprogramada o resuelta cambia de fecha solo con "Reprogramar"
        if (! $this->documento() || $this->documento()->citacion->estado === EstadoCitacion::Programada) {
            $reglas['fecha_hora'] = ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:'.today()->subYear()->toDateString(),
                'before_or_equal:'.today()->addYear()->toDateString()];
        }

        if (! $this->documento()) {
            $reglas['estudiante_id'] = ['required', 'integer', $this->fichaElegible('estudiantes')];
            $reglas['rol_id'] = $this->reglasRolEmisor();
            $reglas['archivo'] = ['bail', 'nullable', new ArchivoPermitido];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estudiante_id.required' => 'Elija el estudiante.',
            'estudiante_id.exists' => 'Elija un estudiante con ficha activa.',
            'funcionario_id.required' => 'Elija quién cita.',
            'funcionario_id.exists' => 'Elija un funcionario con ficha activa.',
            'motivo.required' => 'Elija el motivo.',
            'fecha_hora.required' => 'Indique la fecha y la hora.',
            'fecha_hora.after_or_equal' => 'La fecha es demasiado antigua.',
            'fecha_hora.before_or_equal' => 'La fecha es demasiado lejana.',
            'rol_id.required' => 'Indique con qué rol se emite el documento.',
            'archivo.uploaded' => 'No fue posible recibir el archivo. Verifique que no pese más de '.ArchivoPermitido::MAXIMO_MB.' MB e intente nuevamente.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        return [
            'estudiante_id' => $this->integer('estudiante_id'),
            'funcionario_id' => $this->integer('funcionario_id'),
            'fecha_hora' => $this->validated('fecha_hora'),
            'motivo' => $this->enum('motivo', MotivoCitacion::class),
            'confidencial' => $this->has('confidencial') ? $this->boolean('confidencial') : ($this->documento() ? null : false),
        ];
    }

    private function documento(): ?Documento
    {
        return $this->route('documento');
    }
}
