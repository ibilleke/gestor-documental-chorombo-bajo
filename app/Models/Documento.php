<?php

namespace App\Models;

use App\Enums\TipoDocumento;
use Database\Factories\DocumentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Datos comunes de todo documento. El detalle de cada tipo está en su propia tabla.
 */
#[Table('documentos')]
#[Fillable(['user_id', 'rol_id', 'tipo', 'titulo', 'fecha', 'archivo_ruta', 'archivo_nombre', 'tamano_kb', 'confidencial'])]
class Documento extends Model
{
    /** @use HasFactory<DocumentoFactory> */
    use HasFactory, SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected function casts(): array
    {
        return [
            'tipo' => TipoDocumento::class,
            'fecha' => 'date',
            'confidencial' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Los documentos de Convivencia son siempre confidenciales (HU-05)
        static::saving(function (Documento $documento) {
            if ($documento->tipo === TipoDocumento::Convivencia) {
                $documento->confidencial = true;
            }
        });
    }

    /**
     * Documentos que el usuario puede consultar. Mismas reglas que DocumentoPolicy::view().
     *
     * @param  Builder<Documento>  $consulta
     */
    #[Scope]
    protected function visiblesPara(Builder $consulta, User $usuario): void
    {
        $tipos = array_filter(TipoDocumento::cases(), fn (TipoDocumento $tipo) => $usuario->tienePermiso($tipo->permiso('ver')));

        $consulta->where(function (Builder $visibles) use ($tipos, $usuario) {
            $visibles->whereIn('tipo', $tipos);

            if ($usuario->tienePermiso('permisos_administrativos.crear')) {
                $visibles->orWhere(fn (Builder $propios) => $propios
                    ->where('tipo', TipoDocumento::PermisoAdministrativo)
                    ->whereRelation('permisoAdministrativo.funcionario', 'user_id', $usuario->id));
            }
        });

        if (! $usuario->tienePermiso('documentos.ver_confidenciales')) {
            $consulta->where(fn (Builder $permitidos) => $permitidos
                ->where('confidencial', false)
                ->orWhere('tipo', TipoDocumento::Convivencia));
        }
    }

    /**
     * Tamaño del archivo en KB o MB, con coma decimal.
     */
    /**
     * Estudiante al que se refiere el documento, en los módulos que tienen uno.
     */
    public function estudianteId(): ?int
    {
        return match ($this->tipo) {
            TipoDocumento::Convivencia => $this->acuerdoApoderado?->estudiante_id,
            TipoDocumento::Citacion => $this->citacion?->estudiante_id,
            default => null,
        };
    }

    public function tamanoLegible(): string
    {
        return $this->tamano_kb < 1024
            ? "{$this->tamano_kb} KB"
            : number_format($this->tamano_kb / 1024, 1, ',', '.').' MB';
    }

    /**
     * @return HasMany<Bitacora, $this>
     */
    public function bitacoras(): HasMany
    {
        return $this->hasMany(Bitacora::class);
    }

    /**
     * Usuario que registró el documento.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Rol con que se emitió.
     *
     * @return BelongsTo<Rol, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    /**
     * @return HasOne<Correspondencia, $this>
     */
    public function correspondencia(): HasOne
    {
        return $this->hasOne(Correspondencia::class);
    }

    /**
     * @return HasOne<PermisoAdministrativo, $this>
     */
    public function permisoAdministrativo(): HasOne
    {
        return $this->hasOne(PermisoAdministrativo::class);
    }

    /**
     * @return HasOne<Citacion, $this>
     */
    public function citacion(): HasOne
    {
        return $this->hasOne(Citacion::class);
    }

    /**
     * @return HasOne<AcuerdoApoderado, $this>
     */
    public function acuerdoApoderado(): HasOne
    {
        return $this->hasOne(AcuerdoApoderado::class);
    }

    /**
     * @return HasOne<ReunionComunal, $this>
     */
    public function reunionComunal(): HasOne
    {
        return $this->hasOne(ReunionComunal::class);
    }
}
