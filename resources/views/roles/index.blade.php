<x-layouts.app titulo="Roles">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Roles</h1>
        <x-boton :href="route('roles.create')">Crear rol</x-boton>
    </div>

    <div class="overflow-x-auto rounded-xl border border-borde bg-white">
        <table class="w-full text-left">
            <thead class="bg-suave text-marino">
                <tr>
                    <th scope="col" class="px-4 py-3">Rol</th>
                    <th scope="col" class="px-4 py-3">Permisos</th>
                    <th scope="col" class="px-4 py-3">Usuarios</th>
                    <th scope="col" class="px-4 py-3">Acción</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $rol)
                    <tr class="border-t border-borde">
                        <td class="px-4 py-3">
                            <span class="font-semibold">{{ $rol->nombre }}</span>
                            @if ($rol->esDelicado())
                                <x-insignia tono="advertencia">Delicado</x-insignia>
                            @endif
                            <span class="block text-sm text-ayuda">{{ $rol->descripcion }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $rol->permisos->count() }}</td>
                        <td class="px-4 py-3">{{ $rol->users_count }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('roles.edit', $rol) }}" class="font-semibold text-primario underline">
                                Configurar<span class="sr-only"> el rol {{ $rol->nombre }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
