<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;

/**
 * Los 7 roles base (BRIEF §5) con sus permisos, según BRIEF §15:
 * decisiones del equipo (14-12-2026) y respuestas de la directora (16-12-2026).
 * Debe ejecutarse después de PermisoSeeder.
 */
class RolSeeder extends Seeder
{
    /**
     * Nombre => [descripción, permisos]. El valor '*' asigna todo el catálogo.
     *
     * @var array<string, array{0: string, 1: list<string>|string}>
     */
    public const ROLES_BASE = [
        'Dirección' => ['Supervisión transversal y aprobación institucional', '*'],
        'Administración' => ['Gestión operativa y técnica de la plataforma', [
            'permisos_administrativos.ver', 'permisos_administrativos.crear', 'permisos_administrativos.editar', 'permisos_administrativos.eliminar',
            'personas.ver', 'personas.gestionar',
            'reuniones.ver', 'reuniones.eliminar', 'bitacora.ver', 'papelera.ver', 'papelera.restaurar',
        ]],
        'Secretaría' => ['Correspondencia oficial y citaciones', [
            'correspondencia.ver', 'correspondencia.crear', 'correspondencia.editar', 'correspondencia.reservar_folio',
            'personas.ver',
            'citaciones.ver', 'citaciones.crear', 'citaciones.editar',
            'permisos_administrativos.crear', 'reuniones.ver',
        ]],
        'Jefatura de UTP' => ['Gestión técnico-pedagógica', [
            'correspondencia.ver', 'permisos_administrativos.crear',
            'reuniones.ver', 'reuniones.crear', 'reuniones.editar',
        ]],
        'Convivencia Escolar' => ['Casos de convivencia y apoderados', [
            'citaciones.ver', 'citaciones.crear', 'citaciones.editar',
            'acuerdos.ver', 'acuerdos.crear', 'acuerdos.editar',
            'permisos_administrativos.crear', 'reuniones.ver',
        ]],
        // Sin permisos: la directora indicó que los docentes no necesitan acceso (BRIEF §15, R1)
        'Docente' => ['Profesores que no integran el equipo directivo', []],
        'Apoderado' => ['Padres, madres o tutores', [
            'portal.ver_pupilos', 'portal.solicitar_documentos',
        ]],
    ];

    public function run(): void
    {
        $catalogo = Permiso::pluck('id', 'nombre');

        foreach (self::ROLES_BASE as $nombre => [$descripcion, $permisos]) {
            $rol = Rol::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);

            $ids = $permisos === '*' ? $catalogo->values() : $catalogo->only($permisos)->values();
            $rol->permisos()->sync($ids);

            // Un rol con un permiso sensible queda marcado como delicado
            $rol->load('permisos');
            $rol->update(['delicado' => $rol->esDelicado()]);
        }
    }
}
