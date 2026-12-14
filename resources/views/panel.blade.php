<x-layouts.app titulo="Inicio">
    <h1 class="mb-2 text-2xl font-semibold text-marino">Inicio</h1>
    <p class="mb-6 text-ayuda">Sesión iniciada como {{ auth()->user()->name }}.</p>

    {{-- Las tarjetas de cada módulo documental se agregan junto con su módulo (DESIGN §5.2) --}}
    <div class="flex flex-wrap gap-3">
        @can('create', App\Models\User::class)
            <x-boton :href="route('usuarios.create')">Crear usuario</x-boton>
        @endcan
        @can('viewAny', App\Models\SolicitudRol::class)
            <x-boton variante="secundario" :href="route('solicitudes-rol.index')">Revisar solicitudes de rol</x-boton>
        @endcan
    </div>
</x-layouts.app>
