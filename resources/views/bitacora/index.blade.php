<x-layouts.app titulo="Bitácora">
    <h1 class="mb-2 text-2xl font-semibold text-marino">Bitácora</h1>
    <p class="mb-6 text-ayuda">Registro de las acciones realizadas en la plataforma. No se puede modificar.</p>

    <form method="GET" action="{{ route('bitacora.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <div class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-lista nombre="user_id" etiqueta="Usuario" vacio="Todos" :valor="$filtros['user_id'] ?? null" :opciones="$usuarios" />
            <x-lista nombre="accion" etiqueta="Acción" vacio="Todas" :valor="$filtros['accion'] ?? null" :opciones="$acciones" />
            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Filtrar</x-boton>
            @if ($filtros)
                <x-boton variante="secundario" :href="route('bitacora.index')">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($registros->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay registros que coincidan con los filtros.' : 'Todavía no hay registros.' }}
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha y hora</th>
                        <th scope="col" class="px-4 py-3">Usuario</th>
                        <th scope="col" class="px-4 py-3">Acción</th>
                        <th scope="col" class="px-4 py-3">Registro afectado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $registro)
                        {{-- El detalle de un documento confidencial también puede identificar a un estudiante --}}
                        @php $oculto = $registro->documento && auth()->user()->cannot('verTitulo', $registro->documento); @endphp
                        <tr class="border-t border-borde align-top">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $registro->created_at->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $registro->user?->name ?? 'Sin usuario' }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $registro->accion->etiqueta() }}</td>
                            <td class="px-4 py-3 break-words">
                                @if ($registro->documento)
                                    <x-titulo-documento :documento="$registro->documento" />
                                    @if ($registro->documento->trashed())
                                        <x-insignia tono="error" class="ml-1">En la papelera</x-insignia>
                                    @endif
                                @elseif ($registro->estudiante)
                                    <span class="block">Estudiante: {{ $registro->estudiante->nombre }}</span>
                                @endif
                                @if ($registro->afectado)
                                    <span class="block">Cuenta: {{ $registro->afectado->name }}</span>
                                @endif
                                @if ($registro->rol)
                                    <span class="block">Rol: {{ $registro->rol->nombre }}</span>
                                @endif
                                @if ($registro->detalle && ! $oculto)
                                    <span class="block text-sm text-ayuda">{{ $registro->detalle }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $registros->links() }}</div>
    @endif
</x-layouts.app>
