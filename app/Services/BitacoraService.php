<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Rol;
use App\Models\User;

class BitacoraService
{
    /**
     * No incluir en el detalle contraseñas ni datos personales de estudiantes o apoderados.
     */
    public function registrar(
        AccionBitacora $accion,
        ?User $autor,
        ?User $afectado = null,
        ?Rol $rol = null,
        ?string $detalle = null,
        ?Documento $documento = null,
        ?Estudiante $estudiante = null,
    ): Bitacora {
        return Bitacora::create([
            'user_id' => $autor?->id,
            'accion' => $accion,
            'documento_id' => $documento?->id,
            // Permite saber quién accedió a los datos de cada estudiante
            'estudiante_id' => $estudiante?->id ?? $documento?->estudianteId(),
            'user_afectado_id' => $afectado?->id,
            'rol_id' => $rol?->id,
            'detalle' => $detalle,
            'reservado' => $accion->esReservada(),
        ]);
    }
}
