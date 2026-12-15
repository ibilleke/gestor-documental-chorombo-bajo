<?php

namespace App\Models;

use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use Database\Factories\CitacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('citaciones')]
#[Fillable(['documento_id', 'estudiante_id', 'apoderado_id', 'funcionario_id', 'fecha_hora', 'motivo', 'estado'])]
class Citacion extends Model
{
    /** @use HasFactory<CitacionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'motivo' => MotivoCitacion::class,
            'estado' => EstadoCitacion::class,
        ];
    }

    /**
     * Programadas o reprogramadas cuya fecha ya pasó: falta registrar si el apoderado asistió.
     *
     * @param  Builder<Citacion>  $consulta
     */
    #[Scope]
    protected function sinAsistencia(Builder $consulta): void
    {
        $consulta->whereIn('estado', [EstadoCitacion::Programada, EstadoCitacion::Reprogramada])->where('fecha_hora', '<', now());
    }

    /**
     * @param  Builder<Citacion>  $consulta
     */
    #[Scope]
    protected function proximas(Builder $consulta, int $dias = 7): void
    {
        $consulta->whereIn('estado', [EstadoCitacion::Programada, EstadoCitacion::Reprogramada])
            ->whereBetween('fecha_hora', [now(), now()->addDays($dias)->endOfDay()]);
    }

    public function faltaAsistencia(): bool
    {
        return in_array($this->estado, [EstadoCitacion::Programada, EstadoCitacion::Reprogramada], true) && $this->fecha_hora->isPast();
    }

    /**
     * @return BelongsTo<Documento, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    /**
     * @return BelongsTo<Estudiante, $this>
     */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    /**
     * @return BelongsTo<Apoderado, $this>
     */
    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class);
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }
}
