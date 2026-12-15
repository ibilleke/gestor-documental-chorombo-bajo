<?php

namespace App\Models;

use App\Enums\EstadoCompromiso;
use Database\Factories\CompromisoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('compromisos')]
#[Fillable(['reunion_comunal_id', 'descripcion', 'fecha_limite', 'estado'])]
class Compromiso extends Model
{
    /** @use HasFactory<CompromisoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'fecha_limite' => 'date',
            'estado' => EstadoCompromiso::class,
        ];
    }

    /**
     * Días de anticipación con que se avisa un compromiso por vencer (propuesta del equipo, DESIGN §6).
     */
    public const DIAS_AVISO = 7;

    /**
     * @param  Builder<Compromiso>  $consulta
     */
    #[Scope]
    protected function vencidos(Builder $consulta): void
    {
        $consulta->where('estado', EstadoCompromiso::Pendiente)->where('fecha_limite', '<', today());
    }

    /**
     * Vencidos o que vencen dentro del plazo de aviso.
     *
     * @param  Builder<Compromiso>  $consulta
     */
    #[Scope]
    protected function porVencer(Builder $consulta): void
    {
        $consulta->where('estado', EstadoCompromiso::Pendiente)->where('fecha_limite', '<=', today()->addDays(self::DIAS_AVISO));
    }

    /**
     * cumplido, vencido, proximo o pendiente.
     */
    public function situacion(): string
    {
        return match (true) {
            $this->estado === EstadoCompromiso::Cumplido => 'cumplido',
            $this->fecha_limite->lt(today()) => 'vencido',
            $this->fecha_limite->lte(today()->addDays(self::DIAS_AVISO)) => 'proximo',
            default => 'pendiente',
        };
    }

    /**
     * @return BelongsTo<ReunionComunal, $this>
     */
    public function reunionComunal(): BelongsTo
    {
        return $this->belongsTo(ReunionComunal::class);
    }
}
