<x-listado-personas tipo="funcionarios" registrar="Registrar funcionario" :personas="$funcionarios" :buscar="$buscar" :estado="$estado">
    <thead class="bg-suave text-marino">
        <tr>
            <th scope="col" class="px-4 py-3">Nombre</th>
            <th scope="col" class="px-4 py-3">RUN</th>
            <th scope="col" class="px-4 py-3">Cargo</th>
            <th scope="col" class="px-4 py-3">Días de permiso al año</th>
            <th scope="col" class="px-4 py-3">Cuenta de usuario</th>
            @can('personas.gestionar')
                <th scope="col" class="px-4 py-3">Acción</th>
            @endcan
        </tr>
    </thead>
    <tbody>
        @foreach ($funcionarios as $funcionario)
            <tr class="border-t border-borde">
                <td class="px-4 py-3 font-semibold">{{ $funcionario->nombre }} <x-insignia-ficha :activo="$funcionario->activo" /></td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $funcionario->runFormateado() }}</td>
                <td class="px-4 py-3">{{ $funcionario->cargo }}</td>
                <td class="px-4 py-3">{{ str_replace('.', ',', (string) $funcionario->dias_permiso_anuales) }}</td>
                <td class="px-4 py-3">{{ $funcionario->user?->email ?? 'Sin cuenta' }}</td>
                @can('personas.gestionar')
                    <td class="px-4 py-3">
                        <a href="{{ route('personas.funcionarios.edit', $funcionario) }}" class="font-semibold text-primario underline">Editar<span class="sr-only"> a {{ $funcionario->nombre }}</span></a>
                    </td>
                @endcan
            </tr>
        @endforeach
    </tbody>
</x-listado-personas>
