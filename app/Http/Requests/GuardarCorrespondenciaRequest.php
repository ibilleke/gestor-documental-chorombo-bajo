<?php

namespace App\Http\Requests;

use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use App\Enums\TipoDocumento;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Rules\ArchivoPermitido;
use App\Services\CorrespondenciaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Registro y edición de un memo u oficio.
 */
class GuardarCorrespondenciaRequest extends FormRequest
{
    use EligeRolEmisor;

    private ?Correspondencia $reserva = null;

    protected function tipoDocumento(): TipoDocumento
    {
        return TipoDocumento::Correspondencia;
    }

    public function authorize(): bool
    {
        return $this->documento()
            ? $this->user()->can('update', $this->documento())
            : $this->user()->can('correspondencia.crear');
    }

    /**
     * El sentido no cambia después del registro. Un número reservado ya tiene clase y folio, y es
     * siempre de un documento emitido: no se aceptan otros valores.
     */
    protected function prepareForValidation(): void
    {
        if ($this->documento()) {
            abort_unless($this->documento()->tipo === TipoDocumento::Correspondencia, 404);
            $this->merge(['sentido' => $this->documento()->correspondencia->sentido->value]);

            return;
        }

        if (! $this->filled('reserva')) {
            $this->mergeIfMissing(['sentido' => SentidoCorrespondencia::Emitida->value]);

            return;
        }

        abort_unless($this->user()->can('correspondencia.reservar_folio'), 403);
        $this->reserva = Correspondencia::whereNull('documento_id')->findOrFail($this->integer('reserva'));
        $this->merge(['sentido' => SentidoCorrespondencia::Emitida->value, 'clase' => $this->reserva->clase->value, 'folio' => $this->reserva->folio]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'sentido' => ['required', Rule::enum(SentidoCorrespondencia::class)],
            'clase' => ['required', Rule::enum(ClaseCorrespondencia::class)],
            ...$this->esRecibida()
                ? ['folio' => ['prohibited'], 'numero_origen' => ['nullable', 'string', 'max:50']]
                : ['folio' => ['bail', 'required', 'integer', 'between:1,99999'], 'numero_origen' => ['prohibited']],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'materia' => ['required', 'string', 'max:255'],
            'emisor' => ['required', 'string', 'max:255'],
            'destinatario' => ['required', 'string', 'max:255'],
            'confidencial' => $this->user()->can('documentos.ver_confidenciales') ? ['boolean'] : ['prohibited'],
        ];

        if (! $this->documento()) {
            $reglas['rol_id'] = $this->reglasRolEmisor();
            $reglas['archivo'] = ['bail', 'required', new ArchivoPermitido];
        }

        return $reglas;
    }

    /**
     * @return array<int, callable>
     */
    public function after(CorrespondenciaService $correspondencia): array
    {
        return [function (Validator $validador) use ($correspondencia) {
            if ($validador->errors()->hasAny(['sentido', 'clase', 'folio', 'numero_origen', 'fecha', 'emisor'])) {
                return;
            }

            $anio = Carbon::parse($this->input('fecha'))->year;

            if ($this->esRecibida()) {
                $clase = $this->enum('clase', ClaseCorrespondencia::class);

                if ($this->filled('numero_origen') && $correspondencia->yaFueRecibida(
                    $clase, $this->input('numero_origen'), $this->input('emisor'), $anio, $this->documento()?->correspondencia,
                )) {
                    $validador->errors()->add('numero_origen', "Ya se registró el {$clase->value} N° {$this->input('numero_origen')} de {$this->input('emisor')} de {$anio}.");
                }

                return;
            }

            if ($this->reserva && $this->reserva->anio_escolar !== $anio) {
                $validador->errors()->add('fecha', "El número reservado corresponde a {$this->reserva->anio_escolar}. La fecha debe ser de ese año.");

                return;
            }

            $motivo = $correspondencia->motivoNoDisponible(
                $this->enum('clase', ClaseCorrespondencia::class), $this->integer('folio'), $anio,
                $this->reserva ?? $this->documento()?->correspondencia,
            );

            if ($motivo) {
                $validador->errors()->add('folio', $motivo);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha.before_or_equal' => 'La fecha del documento no puede ser posterior a hoy.',
            'archivo.required' => 'Elija el archivo que desea adjuntar.',
            'archivo.uploaded' => 'No fue posible recibir el archivo. Verifique que no pese más de '.ArchivoPermitido::MAXIMO_MB.' MB e intente nuevamente.',
            'rol_id.required' => 'Indique con qué rol se emite el documento.',
        ];
    }

    public function reserva(): ?Correspondencia
    {
        return $this->reserva;
    }

    /**
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        return [
            ...$this->safe(['fecha', 'materia', 'emisor', 'destinatario']),
            'clase' => $this->enum('clase', ClaseCorrespondencia::class),
            'sentido' => $this->enum('sentido', SentidoCorrespondencia::class),
            'folio' => $this->esRecibida() ? null : $this->integer('folio'),
            'numero_origen' => $this->esRecibida() ? $this->input('numero_origen') : null,
            'confidencial' => $this->boolean('confidencial'),
        ];
    }

    private function esRecibida(): bool
    {
        return $this->input('sentido') === SentidoCorrespondencia::Recibida->value;
    }

    private function documento(): ?Documento
    {
        return $this->route('documento');
    }
}
