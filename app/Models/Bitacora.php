<?php

namespace App\Models;

use App\Enums\AccionBitacora;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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
     * Los registros reservados solo los ve Dirección (BRIEF §5).
     *
     * @param  Builder<Bitacora>  $consulta
     */
    #[Scope]
    protected function visiblesPara(Builder $consulta, User $usuario): void
    {
        $consulta->unless($usuario->tienePermiso('bitacora.ver_reservada'), fn (Builder $q) => $q->where('reservado', false));
    }

    /**
     * @param  Builder<Bitacora>  $consulta
     * @param  array<string, string>  $filtros
     */
    #[Scope]
    protected function filtrar(Builder $consulta, array $filtros): void
    {
        $consulta
            ->when($filtros['user_id'] ?? null, fn (Builder $q, string $usuario) => $q->where('user_id', $usuario))
            ->when($filtros['accion'] ?? null, fn (Builder $q, string $accion) => $q->where('accion', $accion))
            ->when($filtros['desde'] ?? null, fn (Builder $q, string $desde) => $q->where('created_at', '>=', Carbon::parse($desde)->startOfDay()))
            ->when($filtros['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->where('created_at', '<=', Carbon::parse($hasta)->endOfDay()));
    }

    /**
     * También los eliminados: la bitácora conserva su historia.
     *
     * @return BelongsTo<Documento, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Estudiante, $this>
     */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    /**
     * Cuenta sobre la que se realizó la acción.
     *
     * @return BelongsTo<User, $this>
     */
    public function afectado(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_afectado_id');
    }

    /**
     * @return BelongsTo<Rol, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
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
