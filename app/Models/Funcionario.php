<?php

namespace App\Models;

use App\Enums\EstadoPermisoAdministrativo;
use App\Models\Concerns\TieneEstadoActivo;
use App\Models\Concerns\TieneRun;
use Database\Factories\FuncionarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('funcionarios')]
#[Fillable(['run', 'nombre', 'activo', 'cargo', 'dias_permiso_anuales', 'user_id'])]
class Funcionario extends Model
{
    /** @use HasFactory<FuncionarioFactory> */
    use HasFactory, TieneEstadoActivo, TieneRun;

    protected function casts(): array
    {
        return [
            'dias_permiso_anuales' => 'float',
        ];
    }

    /**
     * Agrega los días aprobados y pendientes de un año calendario.
     *
     * @param  Builder<Funcionario>  $consulta
     */
    #[Scope]
    protected function conDiasPermiso(Builder $consulta, int $anio): void
    {
        $delAnio = fn (EstadoPermisoAdministrativo $estado) => fn (Builder $permisos) => $permisos
            ->vigentes()->where('estado', $estado)->whereYear('fecha_inicio', $anio);

        $consulta->withSum([
            'permisosAdministrativos as dias_aprobados' => $delAnio(EstadoPermisoAdministrativo::Aprobado),
            'permisosAdministrativos as dias_pendientes' => $delAnio(EstadoPermisoAdministrativo::Pendiente),
        ], 'dias');
    }

    /**
     * La suma de conDiasPermiso() es nula si el funcionario no tiene permisos ese año.
     *
     * @return Attribute<float, never>
     */
    protected function diasAprobados(): Attribute
    {
        return Attribute::get(fn (mixed $suma) => (float) $suma);
    }

    /**
     * @return Attribute<float, never>
     */
    protected function diasPendientes(): Attribute
    {
        return Attribute::get(fn (mixed $suma) => (float) $suma);
    }

    /**
     * Requiere haber consultado con conDiasPermiso(). Puede ser negativo si se redujeron los días anuales.
     */
    public function diasDisponibles(): float
    {
        return $this->dias_permiso_anuales - $this->dias_aprobados;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PermisoAdministrativo, $this>
     */
    public function permisosAdministrativos(): HasMany
    {
        return $this->hasMany(PermisoAdministrativo::class);
    }
}
