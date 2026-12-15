<x-layouts.app titulo="Buscador">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Buscador</h1>

    <form method="GET" action="{{ route('buscador.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <x-campo nombre="texto" etiqueta="¿Qué documento busca?" ayuda="Palabras del título o del asunto, número de folio, emisor o destinatario"
            :valor="$filtros['texto'] ?? null" maxlength="100" autocomplete="off" />
        {{-- Plegados para que los resultados queden a la vista; abiertos si hay alguno aplicado --}}
        <details class="mb-5" @if (array_diff_key($filtros, ['texto' => 1])) open @endif>
            <summary class="w-fit cursor-pointer rounded-md py-2 font-semibold text-primario focus:outline-3 focus:outline-primario">Más filtros: tipo, fechas, estado y otros</summary>
            <div class="mt-4 grid gap-x-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-lista nombre="tipo" etiqueta="Tipo" vacio="Todos" :valor="$filtros['tipo'] ?? null" :opciones="$tipos" />
                <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
                <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
                @if ($estados)
                    <x-lista nombre="estado" etiqueta="Estado" vacio="Todos" :valor="$filtros['estado'] ?? null" :opciones="$estados" />
                @endif
                <x-lista nombre="rol_id" etiqueta="Rol emisor" vacio="Todos" :valor="$filtros['rol_id'] ?? null" :opciones="$roles" />
                <x-campo nombre="remitente" etiqueta="Remitente" ayuda="Quien emite, solicita o cita" :valor="$filtros['remitente'] ?? null" maxlength="100" autocomplete="off" />
                @canany(['citaciones.ver', 'acuerdos.ver'])
                    <x-campo nombre="estudiante" etiqueta="Estudiante" ayuda="Nombre o RUN" :valor="$filtros['estudiante'] ?? null" maxlength="100" autocomplete="off" />
                @endcanany
            </div>
        </details>
        <div class="flex flex-wrap gap-3">
            <x-boton>Buscar</x-boton>
            @if ($filtros)
                <x-boton variante="secundario" :href="route('buscador.index')">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($documentos->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay documentos que coincidan con la búsqueda. Pruebe con menos palabras o filtros.' : 'Todavía no hay documentos.' }}
        </p>
    @else
        <p class="mb-3 text-ayuda">
            {{ $filtros ? 'Resultados' : 'Documentos más recientes' }}: {{ $documentos->total() }} {{ $documentos->total() === 1 ? 'documento' : 'documentos' }}
        </p>
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha</th>
                        <th scope="col" class="px-4 py-3">Tipo</th>
                        <th scope="col" class="px-4 py-3">Documento</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Rol emisor</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documentos as $documento)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $documento->fecha->format('d-m-Y') }}</td>
                            <td class="px-4 py-3"><x-insignia>{{ $documento->tipo->value }}</x-insignia></td>
                            <td class="px-4 py-3">
                                <span class="font-semibold">{{ $documento->titulo }}</span>
                                @if ($detalle = $documento->correspondencia?->materia ?? $documento->acuerdoApoderado?->ambito)
                                    <span class="block text-sm text-ayuda">{{ $detalle }}</span>
                                @endif
                                @if ($documento->confidencial)
                                    <x-marca-confidencial class="mt-1 flex w-fit" />
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($documento->permisoAdministrativo)
                                    <x-insignia-permiso :estado="$documento->permisoAdministrativo->estado" />
                                @elseif ($documento->citacion)
                                    <x-insignia-citacion :citacion="$documento->citacion" />
                                @else
                                    <span class="text-ayuda">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $documento->rol->nombre }}</td>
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
