<?php

namespace App\Models;

use App\Enums\TipoAcuerdo;
use Database\Factories\AcuerdoApoderadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('acuerdos_apoderados')]
#[Fillable(['documento_id', 'estudiante_id', 'tipo', 'ambito', 'fecha_firma'])]
class AcuerdoApoderado extends Model
{
    /** @use HasFactory<AcuerdoApoderadoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tipo' => TipoAcuerdo::class,
            'fecha_firma' => 'date',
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
     * @return BelongsTo<Estudiante, $this>
     */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }
}
