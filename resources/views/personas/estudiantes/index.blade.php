<x-listado-personas tipo="estudiantes" registrar="Registrar estudiante" :personas="$estudiantes" :buscar="$buscar" :estado="$estado">
    <thead class="bg-suave text-marino">
        <tr>
            <th scope="col" class="px-4 py-3">Nombre</th>
            <th scope="col" class="px-4 py-3">RUN</th>
            <th scope="col" class="px-4 py-3">Curso</th>
            <th scope="col" class="px-4 py-3">Apoderado</th>
            @can('personas.gestionar')
                <th scope="col" class="px-4 py-3">Acción</th>
            @endcan
        </tr>
    </thead>
    <tbody>
        @foreach ($estudiantes as $estudiante)
            <tr class="border-t border-borde">
                <td class="px-4 py-3 font-semibold">{{ $estudiante->nombre }} <x-insignia-ficha :activo="$estudiante->activo" /></td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $estudiante->runFormateado() }}</td>
                <td class="px-4 py-3">{{ $estudiante->curso }}</td>
                <td class="px-4 py-3">{{ $estudiante->apoderado->nombre }}<span class="block text-sm text-ayuda">{{ $estudiante->apoderado->telefono ?? 'Sin teléfono' }}</span></td>
                @can('personas.gestionar')
                    <td class="px-4 py-3">
                        <a href="{{ route('personas.estudiantes.edit', $estudiante) }}" class="font-semibold text-primario underline">Editar<span class="sr-only"> a {{ $estudiante->nombre }}</span></a>
                    </td>
                @endcan
            </tr>
        @endforeach
    </tbody>
</x-listado-personas>
