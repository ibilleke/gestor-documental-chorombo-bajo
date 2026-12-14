<?php

namespace App\Models;

use App\Enums\ClaseCorrespondencia;
use Database\Factories\CorrespondenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('correspondencias')]
#[Fillable(['documento_id', 'clase', 'folio', 'anio_escolar', 'emisor', 'destinatario', 'materia', 'motivo_reserva', 'reservada_por'])]
class Correspondencia extends Model
{
    /** @use HasFactory<CorrespondenciaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'clase' => ClaseCorrespondencia::class,
            'folio' => 'integer',
            'anio_escolar' => 'integer',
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
     * @return BelongsTo<User, $this>
     */
    public function reservante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reservada_por');
    }

    /**
     * Número reservado que todavía no tiene un documento asociado (BRIEF §15, D6).
     */
    public function estaReservada(): bool
    {
        return $this->documento_id === null;
    }
}
