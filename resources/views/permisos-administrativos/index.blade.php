@php $veTodos = auth()->user()->can('permisos_administrativos.ver'); @endphp
<x-layouts.app titulo="Permisos administrativos">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Permisos administrativos</h1>
        <div class="flex flex-wrap gap-3">
            @if ($veTodos)
                <x-boton variante="secundario" :href="route('permisos-administrativos.resumen')">Días por funcionario</x-boton>
            @endif
            @can('create', App\Models\PermisoAdministrativo::class)
                <x-boton :href="route('permisos-administrativos.create')">Solicitar permiso</x-boton>
            @endcan
        </div>
    </div>

    @if ($saldo)
        <x-saldo-permisos :saldo="$saldo" titulo="Mis días en {{ today()->year }}" class="mb-6" />
    @endif

    <form method="GET" action="{{ route('permisos-administrativos.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <div class="grid gap-x-4 sm:grid-cols-3">
            <x-lista nombre="estado" etiqueta="Estado" vacio="Todos" :valor="$filtros['estado'] ?? null"
                :opciones="collect(App\Enums\EstadoPermisoAdministrativo::cases())->mapWithKeys(fn ($e) => [$e->value => $e->value])" />
            <x-campo nombre="anio" etiqueta="Año" tipo="number" min="2000" max="2100" :valor="$filtros['anio'] ?? null" />
            @if ($veTodos)
                <x-campo nombre="nombre" etiqueta="Funcionario" maxlength="100" autocomplete="off" :valor="$filtros['nombre'] ?? null" />
            @endif
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Filtrar</x-boton>
            @if ($filtros)
                <x-boton variante="secundario" :href="route('permisos-administrativos.index')">Limpiar filtros</x-boton>
            @endif
        </div>
    </form>

    @if ($permisos->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            {{ $filtros ? 'No hay permisos que coincidan con los filtros.' : 'Todavía no hay permisos registrados.' }}
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Funcionario</th>
                        <th scope="col" class="px-4 py-3">Fechas y días</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($permisos as $permiso)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 font-semibold">{{ $permiso->funcionario->nombre }}</td>
                            <td class="px-4 py-3">{{ $permiso->resumen() }}</td>
                            <td class="px-4 py-3"><x-insignia-permiso :estado="$permiso->estado" /></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('documentos.show', $permiso->documento) }}" class="mr-3 font-semibold text-primario underline">Ver<span class="sr-only"> {{ $permiso->documento->titulo }}</span></a>
                                @if ($permiso->documento->archivo_ruta)
                                    <a href="{{ route('documentos.archivo', $permiso->documento) }}" class="font-semibold text-primario underline">Descargar<span class="sr-only"> {{ $permiso->documento->titulo }}</span></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $permisos->links() }}</div>
    @endif
</x-layouts.app>
