<?php

namespace App\Models;

use App\Models\Concerns\TieneEstadoActivo;
use App\Models\Concerns\TieneRun;
use Database\Factories\ApoderadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('apoderados')]
#[Fillable(['run', 'nombre', 'activo', 'telefono', 'user_id'])]
class Apoderado extends Model
{
    /** @use HasFactory<ApoderadoFactory> */
    use HasFactory, TieneEstadoActivo, TieneRun;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Estudiante, $this>
     */
    public function estudiantes(): HasMany
    {
        return $this->hasMany(Estudiante::class);
    }
}
