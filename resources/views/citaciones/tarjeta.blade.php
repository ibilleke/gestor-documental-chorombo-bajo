{{-- Tarjeta del inicio (DESIGN §5.2) --}}
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <h2 class="mb-4 text-xl font-semibold text-marino">Citaciones de los próximos 7 días</h2>
    @if ($citaciones['sin_asistencia'] > 0)
        <p class="mb-4 rounded-md bg-advertencia-fondo px-4 py-2 font-semibold text-advertencia">
            <a href="{{ route('citaciones.index', ['estado' => 'sin_asistencia']) }}" class="hover:underline">
                Falta registrar la asistencia de {{ $citaciones['sin_asistencia'] }} {{ $citaciones['sin_asistencia'] === 1 ? 'citación' : 'citaciones' }}.
            </a>
        </p>
    @endif
    @forelse ($citaciones['proximas'] as $citacion)
        <p class="border-t border-borde py-2 first-of-type:border-t-0">
            <a href="{{ route('documentos.show', $citacion->documento) }}" class="font-semibold text-primario underline">{{ $citacion->fecha_hora->format('d-m-Y H:i') }}</a>
            · {{ $citacion->estudiante->nombre }} · {{ $citacion->motivo->value }}
        </p>
    @empty
        <p class="text-ayuda">No hay citaciones programadas.</p>
    @endforelse
    @can('citaciones.crear')
        <x-boton class="mt-4" :href="route('citaciones.create')">Registrar citación</x-boton>
    @endcan
</section>
