@php
    $titulo = $estudiante->exists ? 'Editar estudiante' : 'Registrar estudiante';
@endphp
<x-layouts.app :titulo="$titulo" :migas="['Estudiantes' => route('personas.estudiantes.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">{{ $titulo }}</h1>

    <form method="POST" action="{{ $estudiante->exists ? route('personas.estudiantes.update', $estudiante) : route('personas.estudiantes.store') }}" class="rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @if ($estudiante->exists)
            @method('PUT')
        @endif
        <x-campo nombre="run" etiqueta="RUN" :valor="$estudiante->exists ? $estudiante->runFormateado() : null" obligatorio maxlength="20" autocomplete="off" ayuda="Con dígito verificador. Ej.: 12.345.678-5" />
        <x-campo nombre="nombre" etiqueta="Nombre completo" :valor="$estudiante->nombre" obligatorio maxlength="255" autocomplete="off" />
        <x-campo nombre="curso" etiqueta="Curso" :valor="$estudiante->curso" obligatorio maxlength="50" autocomplete="off" list="cursos" ayuda="Ej.: 3° básico" />
        <datalist id="cursos">
            @foreach ($cursos as $curso)
                <option value="{{ $curso }}"></option>
            @endforeach
        </datalist>
        <x-lista nombre="apoderado_id" etiqueta="Apoderado" vacio="Elija un apoderado" obligatorio :valor="$estudiante->apoderado_id ?? $elegido" :opciones="$apoderados"
            ayuda="Si no aparece, regístrelo primero en Apoderados." />

        @if ($estudiante->exists)
            <x-casilla-activo :valor="$estudiante->activo">Desmárquela si el estudiante dejó la escuela. No podrá elegirse en registros nuevos, y su historial se conserva.</x-casilla-activo>
        @endif

        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('personas.estudiantes.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
