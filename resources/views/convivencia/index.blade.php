<x-layouts.app titulo="Convivencia">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Convivencia</h1>
        @can('acuerdos.crear')
            <x-boton :href="route('convivencia.create', $estudiante ? ['estudiante_id' => $estudiante->id] : [])">Registrar en Convivencia</x-boton>
        @endcan
    </div>
    <x-franja-confidencial />

    @if ($estudiante)
        <p class="mb-6 rounded-md bg-suave px-4 py-3">
            Registros de <strong>{{ $estudiante->nombre }}</strong> ({{ $estudiante->runFormateado() }}, {{ $estudiante->curso }}).
            <a href="{{ route('convivencia.index') }}" class="ml-2 font-semibold text-primario underline">Ver todos</a>
        </p>
    @endif

    <form method="GET" action="{{ route('convivencia.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        @if ($estudiante)
            <input type="hidden" name="estudiante_id" value="{{ $estudiante->id }}">
        @endif
        <div class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-4">
            @unless ($estudiante)
                <x-campo nombre="estudiante" etiqueta="Estudiante" ayuda="Nombre o RUN" :valor="$filtros['estudiante'] ?? null" maxlength="100" autocomplete="off" />
            @endunless
            <x-lista nombre="tipo" etiqueta="Tipo" vacio="Todos" :valor="$filtros['tipo'] ?? null"
                :opciones="collect(App\Enums\TipoAcuerdo::cases())->mapWithKeys(fn ($t) => [$t->value => $t->value])" />
            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Buscar</x-boton>
            @if (array_diff_key($filtros, ['estudiante_id' => 1]))
                <x-boton variante="secundario" :href="route('convivencia.index', $estudiante ? ['estudiante_id' => $estudiante->id] : [])">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($registros->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay registros que coincidan con la búsqueda.' : 'Todavía no hay registros de Convivencia.' }}
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha</th>
                        <th scope="col" class="px-4 py-3">Tipo</th>
                        <th scope="col" class="px-4 py-3">Estudiante</th>
                        <th scope="col" class="px-4 py-3">Ámbito</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $registro)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $registro->documento->fecha->format('d-m-Y') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $registro->tipo->value }}</td>
                            <td class="px-4 py-3">{{ $registro->estudiante->nombre }}<span class="block text-sm text-ayuda">{{ $registro->estudiante->curso }}</span></td>
                            <td class="px-4 py-3">{{ $registro->ambito }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('documentos.show', $registro->documento) }}" class="mr-3 font-semibold text-primario underline">Ver<span class="sr-only"> {{ $registro->documento->titulo }}</span></a>
                                @if ($registro->documento->archivo_ruta)
                                    <a href="{{ route('documentos.archivo', $registro->documento) }}" class="font-semibold text-primario underline">Descargar<span class="sr-only"> {{ $registro->documento->titulo }}</span></a>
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
