<x-layouts.app titulo="Correspondencia">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Correspondencia</h1>
        <div class="flex flex-wrap gap-3">
            @can('correspondencia.reservar_folio')
                <x-boton variante="secundario" :href="route('correspondencia.reservas')">Números reservados ({{ $reservados }})</x-boton>
            @endcan
            @can('correspondencia.crear')
                <x-boton variante="secundario" :href="route('correspondencia.create', ['recibida' => 1])">Registrar documento recibido</x-boton>
                <x-boton :href="route('correspondencia.create')">Registrar memo u oficio</x-boton>
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('correspondencia.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <div class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-lista nombre="clase" etiqueta="Tipo" vacio="Todos" :valor="$filtros['clase'] ?? null" :opciones="['Memo' => 'Memo', 'Oficio' => 'Oficio']" />
            <x-lista nombre="sentido" etiqueta="Origen" vacio="Todos" :valor="$filtros['sentido'] ?? null" :opciones="['Emitida' => 'Emitido', 'Recibida' => 'Recibido']" />
            <x-campo nombre="texto" etiqueta="Buscar" ayuda="Asunto, número, emisor o destinatario" :valor="$filtros['texto'] ?? null" maxlength="100" autocomplete="off" />
            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Filtrar</x-boton>
            @if ($filtros)
                <x-boton variante="secundario" :href="route('correspondencia.index')">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($documentos->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay documentos que coincidan con los filtros.' : 'Todavía no hay memos ni oficios registrados.' }}
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha</th>
                        <th scope="col" class="px-4 py-3">Documento</th>
                        <th scope="col" class="px-4 py-3">Asunto</th>
                        <th scope="col" class="px-4 py-3">Emisor o destinatario</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documentos as $documento)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $documento->fecha->format('d-m-Y') }}</td>
                            <td class="px-4 py-3 font-semibold whitespace-nowrap">
                                {{ $documento->correspondencia->identificacion() }}
                                @if ($documento->confidencial)
                                    <x-marca-confidencial class="mt-1 flex w-fit" />
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $documento->correspondencia->materia }}</td>
                            <td class="px-4 py-3">{{ $documento->correspondencia->esRecibida() ? 'De: '.$documento->correspondencia->emisor : 'Para: '.$documento->correspondencia->destinatario }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('documentos.show', $documento) }}" class="mr-3 font-semibold text-primario underline">Ver<span class="sr-only"> {{ $documento->correspondencia->identificacion() }}</span></a>
                                @if ($documento->archivo_ruta)
                                    <a href="{{ route('documentos.archivo', $documento) }}" class="font-semibold text-primario underline">Descargar<span class="sr-only"> {{ $documento->correspondencia->identificacion() }}</span></a>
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
