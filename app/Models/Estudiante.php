<?php

namespace App\Models;

use App\Models\Concerns\TieneRun;
use App\Support\Run;
use Database\Factories\EstudianteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('estudiantes')]
#[Fillable(['run', 'nombre', 'curso', 'apoderado_id'])]
class Estudiante extends Model
{
    /** @use HasFactory<EstudianteFactory> */
    use HasFactory, TieneRun;

    /**
     * Por nombre o por RUN, con o sin puntos y guion.
     *
     * @param  Builder<Estudiante>  $consulta
     */
    #[Scope]
    protected function buscar(Builder $consulta, string $texto): void
    {
        $run = preg_replace('/[\s.\-]/', '', $texto);

        $consulta->where(function (Builder $q) use ($texto, $run) {
            $q->where('nombre', 'like', '%'.addcslashes($texto, '%_\\').'%');

            // Coincide aunque se escriba sin guion: 470000013 o 47000001-3
            if (preg_match('/^\d{4,9}[\dkK]?$/', $run)) {
                $q->orWhereRaw("REPLACE(run, '-', '') like ?", [strtoupper($run).'%']);
            }
        });
    }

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
