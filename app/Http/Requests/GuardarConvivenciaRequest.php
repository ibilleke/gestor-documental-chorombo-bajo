<?php

namespace App\Http\Requests;

use App\Enums\TipoAcuerdo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Rules\ArchivoPermitido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro y edición de un documento de Convivencia.
 */
class GuardarConvivenciaRequest extends FormRequest
{
    use EligePersona, EligeRolEmisor;

    protected function tipoDocumento(): TipoDocumento
    {
        return TipoDocumento::Convivencia;
    }

    public function authorize(): bool
    {
        return $this->documento()
            ? $this->user()->can('update', $this->documento())
            : $this->user()->can('acuerdos.crear');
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
        $seFirma = $this->enum('tipo', TipoAcuerdo::class)?->seFirma() ?? false;
        $reglas = [
            'tipo' => ['required', Rule::enum(TipoAcuerdo::class)],
            'estudiante_id' => ['required', 'integer', $this->fichaElegible('estudiantes', $this->documento()?->acuerdoApoderado->estudiante_id)],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'ambito' => ['required', 'string', 'max:100'],
            'fecha_firma' => $seFirma
                ? ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha', 'before_or_equal:today']
                : ['prohibited'],
        ];

        if (! $this->documento()) {
            $reglas['rol_id'] = $this->reglasRolEmisor();
            $reglas['archivo'] = ['bail', 'required', new ArchivoPermitido];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Elija el tipo de registro.',
            'estudiante_id.required' => 'Elija el estudiante.',
            'estudiante_id.exists' => 'Elija un estudiante con ficha activa.',
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'fecha_firma.after_or_equal' => 'La fecha de firma no puede ser anterior a la fecha del documento.',
            'fecha_firma.before_or_equal' => 'La fecha de firma no puede ser posterior a hoy.',
            'fecha_firma.prohibited' => 'Solo los acuerdos y las entrevistas tienen fecha de firma.',
            'rol_id.required' => 'Indique con qué rol se emite el documento.',
            'archivo.required' => 'Adjunte el documento escaneado, fotografiado o en Word.',
            'archivo.uploaded' => 'No fue posible recibir el archivo. Verifique que no pese más de '.ArchivoPermitido::MAXIMO_MB.' MB e intente nuevamente.',
        ];
    }

    /**
     * @return array{tipo: TipoAcuerdo, estudiante_id: int, fecha: string, ambito: string, fecha_firma: ?string}
     */
    public function datos(): array
    {
        return [
            'tipo' => $this->enum('tipo', TipoAcuerdo::class),
            'estudiante_id' => $this->integer('estudiante_id'),
            'fecha' => $this->validated('fecha'),
            'ambito' => $this->validated('ambito'),
            'fecha_firma' => $this->validated('fecha_firma'),
        ];
    }

    private function documento(): ?Documento
    {
        return $this->route('documento');
    }
}
