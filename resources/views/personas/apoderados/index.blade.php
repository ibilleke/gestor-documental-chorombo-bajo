<x-listado-personas tipo="apoderados" registrar="Registrar apoderado" :personas="$apoderados" :buscar="$buscar" :estado="$estado">
    <thead class="bg-suave text-marino">
        <tr>
            <th scope="col" class="px-4 py-3">Nombre</th>
            <th scope="col" class="px-4 py-3">RUN</th>
            <th scope="col" class="px-4 py-3">Teléfono</th>
            <th scope="col" class="px-4 py-3">Estudiantes a cargo</th>
            @can('personas.gestionar')
                <th scope="col" class="px-4 py-3">Acción</th>
            @endcan
        </tr>
    </thead>
    <tbody>
        @foreach ($apoderados as $apoderado)
            <tr class="border-t border-borde">
                <td class="px-4 py-3 font-semibold">{{ $apoderado->nombre }} <x-insignia-ficha :activo="$apoderado->activo" /></td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $apoderado->runFormateado() }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $apoderado->telefono ?? 'Sin teléfono' }}</td>
                <td class="px-4 py-3">{{ $apoderado->estudiantes->map(fn ($pupilo) => "{$pupilo->nombre} ({$pupilo->curso})")->join(', ') ?: 'Ninguno' }}</td>
                @can('personas.gestionar')
                    <td class="px-4 py-3">
                        <a href="{{ route('personas.apoderados.edit', $apoderado) }}" class="font-semibold text-primario underline">Editar<span class="sr-only"> a {{ $apoderado->nombre }}</span></a>
                    </td>
                @endcan
            </tr>
        @endforeach
    </tbody>
</x-listado-personas>
