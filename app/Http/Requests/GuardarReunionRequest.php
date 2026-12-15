<?php

namespace App\Http\Requests;

use App\Enums\TipoDocumento;
use App\Enums\TipoRed;
use App\Models\Documento;
use App\Rules\ArchivoPermitido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro y edición de una reunión comunal.
 */
class GuardarReunionRequest extends FormRequest
{
    use EligeRolEmisor;

    protected function tipoDocumento(): TipoDocumento
    {
        return TipoDocumento::ReunionComunal;
    }

    public function authorize(): bool
    {
        return $this->documento()
            ? $this->user()->can('update', $this->documento())
            : $this->user()->can('reuniones.crear');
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
            'titulo' => ['required', 'string', 'max:255'],
            'tipo_red' => ['required', Rule::enum(TipoRed::class)],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'confidencial' => $this->user()->can('documentos.ver_confidenciales') ? ['boolean'] : ['prohibited'],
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
            'titulo.required' => 'Indique un título que describa el material.',
            'tipo_red.required' => 'Elija el tipo de red.',
            'fecha.before_or_equal' => 'La fecha de la reunión no puede ser posterior a hoy.',
            'rol_id.required' => 'Indique con qué rol se emite el documento.',
            'archivo.required' => 'Adjunte la minuta o el material de la reunión.',
            'archivo.uploaded' => 'No fue posible recibir el archivo. Verifique que no pese más de '.ArchivoPermitido::MAXIMO_MB.' MB e intente nuevamente.',
        ];
    }

    /**
     * @return array{titulo: string, tipo_red: TipoRed, fecha: string, confidencial: ?bool}
     */
    public function datos(): array
    {
        return [
            'titulo' => $this->validated('titulo'),
            'tipo_red' => $this->enum('tipo_red', TipoRed::class),
            'fecha' => $this->validated('fecha'),
            'confidencial' => $this->has('confidencial') ? $this->boolean('confidencial') : ($this->documento() ? null : false),
        ];
    }

    private function documento(): ?Documento
    {
        return $this->route('documento');
    }
}
