<x-layouts.app titulo="Citaciones">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Citaciones</h1>
        @can('citaciones.crear')
            <x-boton :href="route('citaciones.create')">Registrar citación</x-boton>
        @endcan
    </div>

    <form method="GET" action="{{ route('citaciones.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <div class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-campo nombre="estudiante" etiqueta="Estudiante" ayuda="Nombre o RUN" :valor="$filtros['estudiante'] ?? null" maxlength="100" autocomplete="off" />
            <x-lista nombre="estado" etiqueta="Estado" vacio="Todos" :valor="$filtros['estado'] ?? null"
                :opciones="collect(App\Enums\EstadoCitacion::cases())->mapWithKeys(fn ($e) => [$e->value => $e->value])->put('sin_asistencia', 'Falta registrar asistencia')" />
            <x-lista nombre="motivo" etiqueta="Motivo" vacio="Todos" :valor="$filtros['motivo'] ?? null"
                :opciones="collect(App\Enums\MotivoCitacion::cases())->mapWithKeys(fn ($m) => [$m->value => $m->value])" />
            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Filtrar</x-boton>
            @if ($filtros)
                <x-boton variante="secundario" :href="route('citaciones.index')">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($citaciones->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay citaciones que coincidan con los filtros.' : 'Todavía no hay citaciones registradas.' }}
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha y hora</th>
                        <th scope="col" class="px-4 py-3">Estudiante y apoderado</th>
                        <th scope="col" class="px-4 py-3">Motivo</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($citaciones as $citacion)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 whitespace-nowrap font-semibold">{{ $citacion->fecha_hora->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3">
                                {{ $citacion->estudiante->nombre }}
                                @if ($citacion->documento->confidencial)
                                    <x-marca-confidencial class="mt-1 flex w-fit" />
                                @endif
                                <span class="block text-sm text-ayuda">Apoderado: {{ $citacion->apoderado->nombre }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $citacion->motivo->value }}</td>
                            <td class="px-4 py-3"><x-insignia-citacion :citacion="$citacion" /></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('documentos.show', $citacion->documento) }}" class="mr-3 font-semibold text-primario underline">Ver<span class="sr-only"> {{ $citacion->documento->titulo }}</span></a>
                                @if ($citacion->documento->archivo_ruta)
                                    <a href="{{ route('documentos.archivo', $citacion->documento) }}" class="font-semibold text-primario underline">Descargar<span class="sr-only"> {{ $citacion->documento->titulo }}</span></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $citaciones->links() }}</div>
    @endif
</x-layouts.app>
