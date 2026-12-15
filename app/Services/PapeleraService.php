<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Models\Documento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Recupera documentos eliminados por error (HU-08; BRIEF §15, D10).
 */
class PapeleraService
{
    public function __construct(private PermisoAdministrativoService $permisos, private BitacoraService $bitacora) {}

    /**
     * Recibe el identificador para leer el documento ya bloqueado: si otra persona lo restauró, no se encuentra.
     */
    public function restaurar(User $autor, int $id): void
    {
        DB::transaction(function () use ($autor, $id) {
            $documento = Documento::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if ($documento->permisoAdministrativo) {
                $this->validarPermiso($documento);
            }

            $motivo = $documento->motivo_eliminacion;
            $documento->forceFill(['eliminado_por' => null, 'motivo_eliminacion' => null]);
            $documento->restore();

            $this->bitacora->registrar(
                AccionBitacora::DocumentoRestaurado, $autor, documento: $documento,
                detalle: $motivo ? "Se había eliminado por: {$motivo}" : null,
            );
        });
    }

    /**
     * Mientras el permiso estuvo en la papelera, sus días y sus fechas pudieron usarse en otro.
     */
    private function validarPermiso(Documento $documento): void
    {
        try {
            $this->permisos->validarRestauracion($documento->permisoAdministrativo);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['documento' => 'No se puede restaurar el permiso. '.$e->validator->errors()->first()]);
        }
    }
}
