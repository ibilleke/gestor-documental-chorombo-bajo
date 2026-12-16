<?php

namespace Tests\Concerns;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Usuarios y roles con sus relaciones ya cargadas, para probar reglas sin usar la base de datos.
 */
trait CreaUsuariosEnMemoria
{
    private static int $siguienteId = 1;

    private function rolCon(string ...$permisos): Rol
    {
        return (new Rol(['nombre' => 'Rol ficticio', 'delicado' => false]))->setRelation('permisos', new Collection(array_map(
            fn (string $nombre) => new Permiso(['nombre' => $nombre, 'sensible' => PermisoSeeder::CATALOGO[$nombre][1]]), $permisos,
        )));
    }

    /**
     * Rol con los permisos que recibe al instalar la plataforma.
     */
    private function rolBase(string $nombre): Rol
    {
        $permisos = RolSeeder::ROLES_BASE[$nombre][1];

        return $this->rolCon(...($permisos === '*' ? array_keys(PermisoSeeder::CATALOGO) : $permisos))->fill(['nombre' => $nombre]);
    }

    private function usuarioConRoles(Rol ...$roles): User
    {
        return (new User)->forceFill(['id' => self::$siguienteId++, 'activo' => true])
            ->setRelation('roles', new Collection($roles));
    }

    private function usuarioBase(string ...$nombres): User
    {
        return $this->usuarioConRoles(...array_map($this->rolBase(...), $nombres));
    }

    private function usuarioCon(string ...$permisos): User
    {
        return $this->usuarioConRoles($this->rolCon(...$permisos));
    }
}
