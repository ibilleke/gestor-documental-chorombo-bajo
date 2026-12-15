<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fichas de funcionarios, estudiantes y apoderados (BRIEF §15, D11).
 */
class PersonaService
{
    public function __construct(private BitacoraService $bitacora) {}

    /**
     * Registra una ficha nueva o actualiza una existente.
     *
     * @param  array<string, mixed>  $datos
     */
    public function guardar(User $autor, Funcionario|Estudiante|Apoderado $persona, array $datos): void
    {
        try {
            DB::transaction(function () use ($autor, $persona, $datos) {
                $esNueva = ! $persona->exists;
                $anterior = $persona->getOriginal();
                $persona->fill($datos);
                $campos = array_keys($persona->getDirty());
                $persona->save();

                $esNueva
                    ? $this->registrarEnBitacora(AccionBitacora::PersonaRegistrada, $autor, $persona)
                    : $this->registrarCambios($autor, $persona, $campos, $anterior);
            });
        } catch (UniqueConstraintViolationException) {
            // Dos personas guardaron a la vez: la validación previa no alcanza a detectarlo
            throw ValidationException::withMessages(['run' => 'Ya existe una ficha con ese RUN o con esa cuenta de usuario.']);
        }
    }

    /**
     * @param  list<string>  $campos
     * @param  array<string, mixed>  $anterior
     */
    private function registrarCambios(User $autor, Funcionario|Estudiante|Apoderado $persona, array $campos, array $anterior): void
    {
        // El cambio de apoderado va en un registro aparte, reservado a Dirección
        if (in_array('apoderado_id', $campos, true)) {
            $this->registrarEnBitacora(AccionBitacora::ApoderadoCambiado, $autor, $persona,
                "Apoderado: {$anterior['apoderado_id']} → {$persona->apoderado_id}");
        }

        $visibles = array_diff($campos, ['apoderado_id']);
        if ($visibles === []) {
            return;
        }

        $detalle = 'Campos: '.implode(', ', $visibles);
        if (in_array('activo', $visibles, true)) {
            $detalle .= $persona->activo ? '. Estado: inactivo → activo' : '. Estado: activo → inactivo';
        }
        if (in_array('dias_permiso_anuales', $visibles, true)) {
            $detalle .= ". Días al año: {$anterior['dias_permiso_anuales']} → {$persona->dias_permiso_anuales}";
        }
        if (in_array('user_id', $visibles, true)) {
            $detalle .= '. Cuenta: '.($anterior['user_id'] ?? 'ninguna').' → '.($persona->user_id ?? 'ninguna');
        }

        $this->registrarEnBitacora(AccionBitacora::PersonaEditada, $autor, $persona, $detalle);
    }

    /**
     * Identifica la ficha por su número, sin datos personales.
     */
    private function registrarEnBitacora(AccionBitacora $accion, User $autor, Funcionario|Estudiante|Apoderado $persona, ?string $detalle = null): void
    {
        $this->bitacora->registrar(
            $accion,
            $autor,
            detalle: class_basename($persona)." {$persona->id}".($detalle ? ". {$detalle}" : ''),
            estudiante: $persona instanceof Estudiante ? $persona : null,
        );
    }
}
