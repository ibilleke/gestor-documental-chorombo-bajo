<?php

namespace App\Models;

use App\Enums\EstadoCompromiso;
use Database\Factories\CompromisoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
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
     * @return BelongsTo<ReunionComunal, $this>
     */
    public function reunionComunal(): BelongsTo
    {
        return $this->belongsTo(ReunionComunal::class);
    }
}
