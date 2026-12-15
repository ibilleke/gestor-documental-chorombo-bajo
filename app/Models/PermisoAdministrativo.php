<?php

namespace App\Models;

use App\Enums\EstadoPermisoAdministrativo;
use App\Services\PermisoAdministrativoService;
use Database\Factories\PermisoAdministrativoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('permisos_administrativos')]
#[Fillable(['documento_id', 'funcionario_id', 'fecha_inicio', 'fecha_termino', 'dias', 'estado', 'motivo_rechazo', 'autorizado_por_sostenedor', 'resuelto_por', 'resuelto_en'])]
class PermisoAdministrativo extends Model
{
    /** @use HasFactory<PermisoAdministrativoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_termino' => 'date',
            'dias' => 'float',
            'estado' => EstadoPermisoAdministrativo::class,
            'autorizado_por_sostenedor' => 'boolean',
            'resuelto_en' => 'datetime',
        ];
    }

    /**
     * Aprobados o pendientes, sin los eliminados: los que ocupan fechas y días.
     *
     * @param  Builder<PermisoAdministrativo>  $consulta
     */
    #[Scope]
    protected function vigentes(Builder $consulta): void
    {
        $consulta->where('estado', '!=', EstadoPermisoAdministrativo::Rechazado)->has('documento');
    }

    public function estaPendiente(): bool
    {
        return $this->estado === EstadoPermisoAdministrativo::Pendiente;
    }

    /**
     * "Del 18-12-2026 al 21-12-2026 (2 días)".
     */
    public function resumen(): string
    {
        $fechas = $this->fecha_inicio->equalTo($this->fecha_termino)
            ? $this->fecha_inicio->format('d-m-Y')
            : "Del {$this->fecha_inicio->format('d-m-Y')} al {$this->fecha_termino->format('d-m-Y')}";

        return $fechas.' ('.PermisoAdministrativoService::formatear($this->dias).($this->dias > 1 ? ' días)' : ' día)');
    }

    /**
     * @return BelongsTo<Documento, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }
}
