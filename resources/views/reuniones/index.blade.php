<x-layouts.app titulo="Reuniones comunales">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Reuniones comunales</h1>
        <div class="flex flex-wrap gap-3">
            <x-boton variante="secundario" :href="route('reuniones.compromisos')">Compromisos pendientes</x-boton>
            @can('reuniones.crear')
                <x-boton :href="route('reuniones.create')">Registrar reunión</x-boton>
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('reuniones.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <div class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-lista nombre="tipo_red" etiqueta="Tipo de red" vacio="Todas" :valor="$filtros['tipo_red'] ?? null"
                :opciones="collect(App\Enums\TipoRed::cases())->mapWithKeys(fn ($t) => [$t->value => $t->value])" />
            <x-campo nombre="texto" etiqueta="Buscar" ayuda="Título" :valor="$filtros['texto'] ?? null" maxlength="100" autocomplete="off" />
            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Filtrar</x-boton>
            @if ($filtros)
                <x-boton variante="secundario" :href="route('reuniones.index')">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($documentos->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay reuniones que coincidan con los filtros.' : 'Todavía no hay reuniones registradas.' }}
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha</th>
                        <th scope="col" class="px-4 py-3">Reunión</th>
                        <th scope="col" class="px-4 py-3">Tipo de red</th>
                        <th scope="col" class="px-4 py-3">Compromisos pendientes</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documentos as $documento)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $documento->fecha->format('d-m-Y') }}</td>
                            <td class="px-4 py-3 font-semibold">
                                {{ $documento->titulo }}
                                @if ($documento->confidencial)
                                    <x-marca-confidencial class="mt-1 flex w-fit" />
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $documento->reunionComunal->tipo_red->value }}</td>
                            <td class="px-4 py-3">
                                {{ $documento->reunionComunal->pendientes }}
                                @if ($documento->reunionComunal->vencidos)
                                    <x-insignia tono="error" class="ml-1">{{ $documento->reunionComunal->vencidos }} {{ $documento->reunionComunal->vencidos === 1 ? 'vencido' : 'vencidos' }}</x-insignia>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('documentos.show', $documento) }}" class="mr-3 font-semibold text-primario underline">Ver<span class="sr-only"> {{ $documento->titulo }}</span></a>
                                @if ($documento->archivo_ruta)
                                    <a href="{{ route('documentos.archivo', $documento) }}" class="font-semibold text-primario underline">Descargar<span class="sr-only"> {{ $documento->titulo }}</span></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $documentos->links() }}</div>
    @endif
</x-layouts.app>
