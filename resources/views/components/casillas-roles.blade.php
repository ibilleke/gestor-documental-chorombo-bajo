{{-- Casillas para asignar roles. $pendientes: solicitudes sin resolver, indexadas por rol_id --}}
@props(['roles', 'seleccionados' => [], 'pendientes' => collect()])
@php $marcados = array_map(intval(...), (array) old('roles', $seleccionados)); @endphp
<fieldset class="mb-6">
    <legend class="mb-2 font-semibold">Roles <span class="text-sm font-normal text-error">* (al menos uno)</span></legend>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($roles as $rol)
            @php
                $pendiente = $pendientes->get($rol->id);
                $vigente = in_array($rol->id, $seleccionados, true);
            @endphp
            <label class="flex items-start gap-3 rounded-md border border-borde bg-white p-3 has-checked:border-primario has-checked:bg-suave">
                <input type="checkbox" name="roles[]" value="{{ $rol->id }}" class="mt-1 size-5 shrink-0 accent-primario"
                    @checked($pendiente ? $vigente : in_array($rol->id, $marcados, true)) @disabled($pendiente)>
                <span>
                    <span class="font-semibold">{{ $rol->nombre }}</span>
                    @if ($rol->esDelicado())
                        <x-insignia tono="advertencia">Delicado</x-insignia>
                    @endif
                    <span class="block text-sm text-ayuda">{{ $rol->descripcion }}</span>
                    @if ($pendiente)
                        <span class="block text-sm font-semibold text-advertencia">
                            {{ $pendiente->accion->value }}: pendiente de aprobación
                        </span>
                    @endif
                </span>
            </label>
            @if ($pendiente && $vigente)
                {{-- Una casilla deshabilitada no se envía: se conserva el rol vigente --}}
                <input type="hidden" name="roles[]" value="{{ $rol->id }}">
            @endif
        @endforeach
    </div>
    @error('roles')
        <p class="mt-2 text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</fieldset>
