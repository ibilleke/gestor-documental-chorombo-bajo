<x-layouts.app titulo="Editar solicitud"
    :migas="['Permisos administrativos' => route('permisos-administrativos.index'), $documento->titulo => route('documentos.show', $documento)]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Editar solicitud de permiso</h1>

    <form method="POST" action="{{ route('permisos-administrativos.update', $documento) }}" class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @method('PUT')
        <p class="mb-5">Funcionario: <strong>{{ $documento->permisoAdministrativo->funcionario->nombre }}</strong></p>
        @include('permisos-administrativos.campos', ['permiso' => $documento->permisoAdministrativo])
        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('documentos.show', $documento)">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
