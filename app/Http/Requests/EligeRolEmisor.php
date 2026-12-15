<?php

namespace App\Http\Requests;

use App\Enums\TipoDocumento;
use App\Models\Rol;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Campo "Emitido como": obligatorio solo si más de un rol del usuario puede registrar ese tipo (DESIGN §5.4).
 */
trait EligeRolEmisor
{
    abstract protected function tipoDocumento(): TipoDocumento;

    /**
     * @return array<int, mixed>
     */
    protected function reglasRolEmisor(): array
    {
        $roles = $this->rolesHabilitados();

        return [Rule::requiredIf($roles->count() > 1), 'nullable', Rule::in($roles->modelKeys())];
    }

    /**
     * Rol elegido o el único habilitado para registrar.
     */
    public function rolEmisor(): Rol
    {
        return $this->rolesHabilitados()->find($this->validated('rol_id')) ?? $this->rolesHabilitados()->first();
    }

    /**
     * @return Collection<int, Rol>
     */
    private function rolesHabilitados(): Collection
    {
        return $this->user()->rolesCon($this->tipoDocumento()->permiso('crear'));
    }
}
