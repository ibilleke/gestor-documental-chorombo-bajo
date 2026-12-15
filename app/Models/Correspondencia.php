<?php

namespace App\Models;

use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use Database\Factories\CorrespondenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('correspondencias')]
#[Fillable(['documento_id', 'sentido', 'clase', 'folio', 'numero_origen', 'anio_escolar', 'emisor', 'destinatario', 'materia', 'motivo_reserva', 'reservada_por'])]
class Correspondencia extends Model
{
    /** @use HasFactory<CorrespondenciaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sentido' => SentidoCorrespondencia::class,
            'clase' => ClaseCorrespondencia::class,
            'folio' => 'integer',
            'anio_escolar' => 'integer',
        ];
    }

    /**
     * @param  Builder<Correspondencia>  $consulta
     */
    #[Scope]
    protected function filtrar(Builder $consulta, ?string $clase, ?string $sentido, ?string $texto): void
    {
        $consulta
            ->when($clase, fn (Builder $q) => $q->where('clase', $clase))
            ->when($sentido, fn (Builder $q) => $q->where('sentido', $sentido))
            ->when($texto, fn (Builder $q) => $q->whereAny(
                ['materia', 'emisor', 'destinatario', 'numero_origen', 'folio'], 'like', '%'.addcslashes($texto, '%_\\').'%',
            ));
    }

    /**
     * "Oficio N° 15/2026" si es de la escuela; "Oficio recibido N° 345" si viene de otra institución.
     */
    public function identificacion(): string
    {
        if ($this->esRecibida()) {
            return "{$this->clase->value} recibido ".($this->numero_origen ? "N° {$this->numero_origen}" : 'sin número');
        }

        return "{$this->clase->value} N° {$this->folio}/{$this->anio_escolar}";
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

    public function esRecibida(): bool
    {
        return $this->sentido === SentidoCorrespondencia::Recibida;
    }

    /**
     * Número reservado que todavía no tiene un documento asociado (BRIEF §15, D6).
     */
    public function estaReservada(): bool
    {
        return $this->documento_id === null;
    }
}
