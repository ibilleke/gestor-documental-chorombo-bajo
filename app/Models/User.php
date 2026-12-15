<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'debe_cambiar_clave' => 'boolean',
            'activo' => 'boolean',
            'pendiente_aprobacion' => 'boolean',
        ];
    }

    /**
     * Roles asignados: un usuario puede tener uno o más (BRIEF §5).
     *
     * @return BelongsToMany<Rol, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_user', 'user_id', 'rol_id')
            ->withTimestamps();
    }

    /**
     * Solicitudes que afectan los roles de este usuario.
     *
     * @return HasMany<SolicitudRol, $this>
     */
    public function solicitudesRol(): HasMany
    {
        return $this->hasMany(SolicitudRol::class);
    }

    /**
     * Ficha de funcionario con que solicita sus permisos administrativos.
     *
     * @return HasOne<Funcionario, $this>
     */
    public function funcionario(): HasOne
    {
        return $this->hasOne(Funcionario::class);
    }

    /**
     * Roles del usuario que incluyen un permiso. Define con qué rol puede emitir un documento.
     *
     * @return Collection<int, Rol>
     */
    public function rolesCon(string $permiso): Collection
    {
        return $this->loadMissing('roles.permisos')->roles
            ->filter(fn (Rol $rol) => $rol->permisos->contains('nombre', $permiso))->values();
    }

    /**
     * Suma los permisos de todos los roles. Las relaciones quedan cargadas
     * en el modelo, por lo que se consultan una sola vez por solicitud.
     */
    public function tienePermiso(string $nombre): bool
    {
        if (! $this->activo) {
            return false;
        }

        return $this->loadMissing('roles.permisos')->roles
            ->contains(fn (Rol $rol) => $rol->permisos->contains('nombre', $nombre));
    }

    public function tieneRolDelicado(): bool
    {
        return $this->loadMissing('roles.permisos')->roles
            ->contains(fn (Rol $rol) => $rol->esDelicado());
    }
}
