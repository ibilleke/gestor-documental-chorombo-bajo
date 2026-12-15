<?php

namespace App\Models;

use App\Enums\TipoRed;
use Database\Factories\ReunionComunalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('reuniones_comunales')]
#[Fillable(['documento_id', 'tipo_red', 'fecha'])]
class ReunionComunal extends Model
{
    /** @use HasFactory<ReunionComunalFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tipo_red' => TipoRed::class,
            'fecha' => 'date',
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
     * @return HasMany<Compromiso, $this>
     */
    public function compromisos(): HasMany
    {
        return $this->hasMany(Compromiso::class)->orderBy('fecha_limite')->orderBy('id');
    }
}
