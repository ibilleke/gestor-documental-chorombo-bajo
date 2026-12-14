<?php

namespace App\Models;

use App\Enums\AccionBitacora;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de auditoría. Solo se agrega: la aplicación nunca lo modifica ni lo elimina.
 */
#[Table('bitacoras')]
#[Fillable(['user_id', 'accion', 'documento_id', 'estudiante_id', 'user_afectado_id', 'rol_id', 'detalle', 'reservado'])]
class Bitacora extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'accion' => AccionBitacora::class,
            'reservado' => 'boolean',
        ];
    }

    /**
     * Usuario que realizó la acción.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
