@php
    $titulo = $apoderado->exists ? 'Editar apoderado' : 'Registrar apoderado';
@endphp
<x-layouts.app :titulo="$titulo" :migas="['Apoderados' => route('personas.apoderados.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">{{ $titulo }}</h1>

    <form method="POST" action="{{ $apoderado->exists ? route('personas.apoderados.update', $apoderado) : route('personas.apoderados.store') }}" class="rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @if ($apoderado->exists)
            @method('PUT')
        @endif
        <x-campo nombre="run" etiqueta="RUN" :valor="$apoderado->exists ? $apoderado->runFormateado() : null" obligatorio maxlength="20" autocomplete="off" ayuda="Con dígito verificador. Ej.: 12.345.678-5" />
        <x-campo nombre="nombre" etiqueta="Nombre completo" :valor="$apoderado->nombre" obligatorio maxlength="255" autocomplete="off" />
        <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" :valor="$apoderado->telefono" maxlength="20" autocomplete="off" ayuda="Ej.: +56 9 1234 5678" />

        @if ($apoderado->exists)
            <x-casilla-activo :valor="$apoderado->activo">Desmárquela si ya no tiene estudiantes en la escuela. No podrá elegirse en registros nuevos, y su historial se conserva.</x-casilla-activo>
        @endif

        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('personas.apoderados.index')">Cancelar</x-boton>
        </div>
    </form>

    @if ($apoderado->exists)
        <p class="mt-6">
            <x-boton variante="secundario" :href="route('personas.estudiantes.create', ['apoderado_id' => $apoderado->id])">Registrar un estudiante a su cargo</x-boton>
        </p>
    @endif
</x-layouts.app>
