<?php

namespace App\Models;

use App\Enums\AccionSolicitudRol;
use App\Enums\EstadoSolicitudRol;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('solicitudes_rol')]
#[Fillable(['user_id', 'rol_id', 'accion', 'estado', 'solicitada_por', 'resuelta_por', 'resuelta_en'])]
class SolicitudRol extends Model
{
    protected function casts(): array
    {
        return [
            'accion' => AccionSolicitudRol::class,
            'estado' => EstadoSolicitudRol::class,
            'resuelta_en' => 'datetime',
        ];
    }

    /**
     * Usuario al que se le asignaría o retiraría el rol.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Rol, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitada_por');
    }

    /**
     * @param  Builder<SolicitudRol>  $consulta
     */
    public function scopePendientes(Builder $consulta): void
    {
        $consulta->where('estado', EstadoSolicitudRol::Pendiente);
    }

    public function estaPendiente(): bool
    {
        return $this->estado === EstadoSolicitudRol::Pendiente;
    }
}
