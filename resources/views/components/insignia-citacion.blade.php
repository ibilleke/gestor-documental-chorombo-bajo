@props(['citacion'])
@if ($citacion->faltaAsistencia())
    <x-insignia tono="advertencia">Falta registrar asistencia</x-insignia>
@else
    <x-insignia :tono="match ($citacion->estado) {
        App\Enums\EstadoCitacion::Asistio => 'exito',
        App\Enums\EstadoCitacion::NoAsistio => 'error',
        default => 'neutro',
    }">{{ $citacion->estado->value }}</x-insignia>
@endif
