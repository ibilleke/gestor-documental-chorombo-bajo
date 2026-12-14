<x-layouts.app titulo="Usuarios">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Usuarios</h1>
        @can('create', App\Models\User::class)
            <x-boton :href="route('usuarios.create')">Crear usuario</x-boton>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-xl border border-borde bg-white">
        <table class="w-full text-left">
            <thead class="bg-suave text-marino">
                <tr>
                    <th scope="col" class="px-4 py-3">Nombre</th>
                    <th scope="col" class="px-4 py-3">Correo electrónico</th>
                    <th scope="col" class="px-4 py-3">Roles</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3">Acción</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $usuario)
                    <tr class="border-t border-borde">
                        <td class="px-4 py-3 font-semibold">{{ $usuario->name }}</td>
                        <td class="px-4 py-3">{{ $usuario->email }}</td>
                        <td class="px-4 py-3">
                            {{ $usuario->roles->pluck('nombre')->join(', ') ?: 'Sin roles vigentes' }}
                            @foreach ($usuario->solicitudesRol as $solicitud)
                                <span class="block text-sm font-semibold text-advertencia">
                                    {{ $solicitud->accion->value }} {{ $solicitud->rol->nombre }}: pendiente de aprobación
                                </span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3">
                            @if ($usuario->activo)
                                <x-insignia tono="exito">Activo</x-insignia>
                            @elseif ($usuario->pendiente_aprobacion)
                                <x-insignia tono="advertencia">Pendiente de aprobación</x-insignia>
                            @else
                                <x-insignia tono="error">Desactivado</x-insignia>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('usuarios.edit', $usuario) }}" class="font-semibold text-primario underline">
                                Ver<span class="sr-only"> a {{ $usuario->name }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $usuarios->links() }}</div>
</x-layouts.app>
