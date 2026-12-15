@props(['estado'])
<x-insignia :tono="match ($estado) {
    App\Enums\EstadoPermisoAdministrativo::Pendiente => 'advertencia',
    App\Enums\EstadoPermisoAdministrativo::Aprobado => 'exito',
    App\Enums\EstadoPermisoAdministrativo::Rechazado => 'error',
}">{{ $estado->value }}</x-insignia>
