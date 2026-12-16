<?php

namespace App\Models;

use Database\Factories\PermisoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Table('permisos')]
#[Fillable(['nombre', 'descripcion', 'sensible'])]
class Permiso extends Model
{
    /** @use HasFactory<PermisoFactory> */
    use HasFactory;

    private const MODULOS = [
        'usuarios' => 'Usuarios',
        'roles' => 'Roles',
        'correspondencia' => 'Correspondencia',
        'permisos_administrativos' => 'Permisos administrativos',
        'citaciones' => 'Citaciones',
        'acuerdos' => 'Acuerdos con apoderados y Convivencia',
        'reuniones' => 'Reuniones comunales',
        'personas' => 'Funcionarios, estudiantes y apoderados',
        'documentos' => 'Documentos confidenciales',
        'bitacora' => 'Bitácora',
        'papelera' => 'Papelera',
        'portal' => 'Portal de apoderados (fuera de alcance)',
    ];

    protected function casts(): array
    {
        return [
            'sensible' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Rol, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'permiso_rol', 'permiso_id', 'rol_id')
            ->withTimestamps();
    }

    /**
     * Nombre legible del módulo al que pertenece el permiso (parte anterior al punto).
     */
    public function modulo(): string
    {
        $clave = Str::before($this->nombre, '.');

        return self::MODULOS[$clave] ?? Str::headline($clave);
    }
}
