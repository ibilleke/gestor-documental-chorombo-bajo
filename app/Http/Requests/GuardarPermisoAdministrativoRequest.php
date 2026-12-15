<?php

namespace App\Http\Requests;

use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Rules\ArchivoPermitido;
use App\Services\PermisoAdministrativoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Solicitud y edición de un permiso administrativo. Los días disponibles los revisa el servicio.
 */
class GuardarPermisoAdministrativoRequest extends FormRequest
{
    use EligePersona, EligeRolEmisor;

    protected function tipoDocumento(): TipoDocumento
    {
        return TipoDocumento::PermisoAdministrativo;
    }

    public function authorize(): bool
    {
        return $this->documento()
            ? $this->user()->can('update', $this->documento())
            : $this->user()->can('create', PermisoAdministrativo::class);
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
        $gestiona = $this->user()->can('registrarDeOtros', PermisoAdministrativo::class);
        $reglas = [
            // Solo quien gestiona los permisos registra los de fechas pasadas
            'fecha_inicio' => ['required', 'date_format:Y-m-d',
                'after_or_equal:'.($gestiona ? today()->subYear()->startOfYear() : today())->toDateString(),
                'before_or_equal:'.today()->addYear()->endOfYear()->toDateString()],
            'fecha_termino' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            // decimal descarta la notación científica (1e999999999), que agotaría la memoria al comparar
            'dias' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0.5', 'multiple_of:0.5'],
        ];

        if (! $this->documento()) {
            $reglas['funcionario_id'] = $gestiona ? ['required', 'integer', $this->fichaElegible('funcionarios')] : ['prohibited'];
            $reglas['rol_id'] = $this->reglasRolEmisor();
            $reglas['autorizado_por_sostenedor'] = $gestiona ? ['boolean'] : ['prohibited'];
            $reglas['archivo'] = ['bail', 'nullable', 'required_if_accepted:autorizado_por_sostenedor', new ArchivoPermitido];
        }

        return $reglas;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validador) {
            if ($validador->errors()->isNotEmpty()) {
                return;
            }

            $inicio = Carbon::parse($this->input('fecha_inicio'));
            $termino = Carbon::parse($this->input('fecha_termino'));
            $habiles = PermisoAdministrativoService::diasHabiles($inicio, $termino);

            if ($inicio->year !== $termino->year) {
                $validador->errors()->add('fecha_termino', 'El permiso debe terminar el mismo año en que comienza. Registre una solicitud por cada año.');
            } elseif ($habiles === 0) {
                $validador->errors()->add('fecha_inicio', 'Las fechas elegidas no incluyen días hábiles.');
            } elseif ($this->float('dias') > $habiles) {
                $validador->errors()->add('dias', "Entre esas fechas hay {$habiles} días hábiles como máximo.");
            }

            if (! $this->documento() && ! $this->funcionario()) {
                $validador->errors()->add('funcionario_id', 'Su cuenta no está vinculada con una ficha de funcionario. Solicítelo a Administración.');
            }

            if (! $this->documento() && $this->funcionario()?->activo === false) {
                $validador->errors()->add('funcionario_id', 'Su ficha de funcionario está inactiva. Consulte a Administración.');
            }

            if ($this->boolean('autorizado_por_sostenedor') && ! $this->funcionario()?->user?->tienePermiso('permisos_administrativos.aprobar')) {
                $validador->errors()->add('autorizado_por_sostenedor', 'Solo los permisos de quien dirige la escuela los autoriza el sostenedor.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha_inicio.after_or_equal' => $this->user()->can('registrarDeOtros', PermisoAdministrativo::class)
                ? 'La fecha de inicio es demasiado antigua.'
                : 'La fecha de inicio no puede ser anterior a hoy. Si el permiso ya ocurrió, debe registrarlo Administración.',
            'fecha_inicio.before_or_equal' => 'La fecha de inicio es demasiado lejana.',
            'fecha_termino.after_or_equal' => 'La fecha de término debe ser igual o posterior a la de inicio.',
            'dias.min' => 'Indique al menos media jornada (0,5).',
            'dias.multiple_of' => 'Indique días completos o medias jornadas (por ejemplo, 1 o 0,5).',
            'funcionario_id.required' => 'Elija el funcionario.',
            'funcionario_id.exists' => 'Elija un funcionario con ficha activa.',
            'rol_id.required' => 'Indique con qué rol se emite el documento.',
            'archivo.required_if_accepted' => 'Adjunte el respaldo de la autorización del sostenedor.',
            'archivo.uploaded' => 'No fue posible recibir el archivo. Verifique que no pese más de '.ArchivoPermitido::MAXIMO_MB.' MB e intente nuevamente.',
        ];
    }

    /**
     * Persona que usará el permiso: la elegida por quien gestiona o la propia.
     */
    public function funcionario(): ?Funcionario
    {
        return $this->user()->can('registrarDeOtros', PermisoAdministrativo::class)
            ? Funcionario::find($this->input('funcionario_id'))
            : $this->user()->funcionario;
    }

    /**
     * @return array{fecha_inicio: string, fecha_termino: string, dias: float}
     */
    public function datos(): array
    {
        return [...$this->safe(['fecha_inicio', 'fecha_termino']), 'dias' => $this->float('dias')];
    }

    private function documento(): ?Documento
    {
        return $this->route('documento');
    }
}
