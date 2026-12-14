<?php

namespace App\Models;

use App\Enums\EstadoPermisoAdministrativo;
use Database\Factories\PermisoAdministrativoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('permisos_administrativos')]
#[Fillable(['documento_id', 'funcionario_id', 'fecha_inicio', 'fecha_termino', 'dias', 'estado', 'autorizado_por_sostenedor', 'resuelto_por', 'resuelto_en'])]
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
