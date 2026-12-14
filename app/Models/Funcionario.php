<?php

namespace App\Models;

use App\Models\Concerns\TieneRun;
use Database\Factories\FuncionarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('funcionarios')]
#[Fillable(['run', 'nombre', 'cargo', 'dias_permiso_anuales', 'user_id'])]
class Funcionario extends Model
{
    /** @use HasFactory<FuncionarioFactory> */
    use HasFactory, TieneRun;

    protected function casts(): array
    {
        return [
            'dias_permiso_anuales' => 'float',
        ];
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
