@php
    $titulo = $rol->exists ? "Configurar rol: {$rol->nombre}" : 'Crear rol';
    $hayEnvioPrevio = session()->hasOldInput();
    $marcados = array_map(intval(...), $hayEnvioPrevio ? (array) old('permisos', []) : $rol->permisos->modelKeys());
@endphp
<x-layouts.app :titulo="$titulo">
    <h1 class="mb-6 text-2xl font-semibold text-marino">{{ $titulo }}</h1>

    <form method="POST" action="{{ $rol->exists ? route('roles.update', $rol) : route('roles.store') }}"
        class="rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @if ($rol->exists)
            @method('PUT')
        @endif

        <x-campo nombre="nombre" etiqueta="Nombre del rol" :valor="$rol->nombre" obligatorio maxlength="100" />
        <x-campo nombre="descripcion" etiqueta="Descripción" :valor="$rol->descripcion" maxlength="255" />

        <div class="mb-6 rounded-md border border-advertencia-borde bg-advertencia-fondo p-4">
            <label class="flex items-center gap-3 font-semibold">
                <input type="checkbox" name="delicado" value="1" data-rol-delicado class="size-5 accent-primario"
                    @checked($hayEnvioPrevio ? old('delicado') : $rol->delicado)>
                Rol delicado: asignarlo o retirarlo requiere la aprobación de Dirección
            </label>
            <p id="aviso-delicado" class="mt-2 text-sm text-advertencia" hidden>
                Este rol es delicado porque incluye permisos sensibles.
            </p>
        </div>

        <h2 class="mb-4 text-xl font-semibold text-marino">Permisos por módulo</h2>
        <div class="mb-6 grid gap-5 lg:grid-cols-2">
            @foreach ($permisosPorModulo as $modulo => $permisos)
                <fieldset class="rounded-md border border-borde p-4">
                    <legend class="px-2 font-semibold text-marino">{{ $modulo }}</legend>
                    @foreach ($permisos as $permiso)
                        <label class="flex min-h-9 items-start gap-3 py-1">
                            <input type="checkbox" name="permisos[]" value="{{ $permiso->id }}" class="mt-0.5 size-5 shrink-0 accent-primario"
                                @if ($permiso->sensible) data-permiso-sensible @endif
                                @checked(in_array($permiso->id, $marcados, true))>
                            <span>
                                {{ $permiso->descripcion }}
                                @if ($permiso->sensible)
                                    <span class="text-sm font-semibold text-advertencia">(sensible)</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>

        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('roles.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
