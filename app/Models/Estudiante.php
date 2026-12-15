<?php

namespace App\Models;

use App\Models\Concerns\TieneEstadoActivo;
use App\Models\Concerns\TieneRun;
use Database\Factories\EstudianteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('estudiantes')]
#[Fillable(['run', 'nombre', 'activo', 'curso', 'apoderado_id'])]
class Estudiante extends Model
{
    /** @use HasFactory<EstudianteFactory> */
    use HasFactory, TieneEstadoActivo, TieneRun;

    /**
     * @return BelongsTo<Apoderado, $this>
     */
    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class);
    }

    /**
     * @return HasMany<Citacion, $this>
     */
    public function citaciones(): HasMany
    {
        return $this->hasMany(Citacion::class);
    }

    /**
     * @return HasMany<AcuerdoApoderado, $this>
     */
    public function acuerdos(): HasMany
    {
        return $this->hasMany(AcuerdoApoderado::class);
    }
}
