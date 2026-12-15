<x-layouts.app titulo="Solicitar permiso" :migas="['Permisos administrativos' => route('permisos-administrativos.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Solicitar permiso administrativo</h1>

    @if (! $funcionarios && ! $propio)
        <p class="rounded-xl border border-borde bg-white p-6">
            Su cuenta no está vinculada con una ficha de funcionario. Solicite a Administración que la vincule.
        </p>
    @elseif (! $funcionarios && ! $propio->activo)
        <p class="rounded-xl border border-borde bg-white p-6">Su ficha de funcionario está inactiva. Consulte a Administración.</p>
    @else
        <form method="POST" action="{{ route('permisos-administrativos.store') }}" enctype="multipart/form-data" data-pasos
            class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
            @csrf

            <x-paso numero="1" total="2" titulo="Datos del permiso">
                @if ($funcionarios)
                    <x-lista nombre="funcionario_id" etiqueta="Funcionario" vacio="Elija un funcionario" obligatorio :valor="$propio?->id" :opciones="$funcionarios" />
                @else
                    <p class="mb-5">Funcionario: <strong>{{ $propio->nombre }}</strong></p>
                @endif
                @if ($roles->count() > 1)
                    <x-lista nombre="rol_id" etiqueta="Emitido como" vacio="Elija un rol" obligatorio :opciones="$roles->pluck('nombre', 'id')" />
                @endif
                @include('permisos-administrativos.campos', ['permiso' => null])
            </x-paso>

            <x-paso numero="2" total="2" titulo="Respaldo firmado">
                <p class="mb-4">Puede adjuntarlo ahora o después, desde el detalle de la solicitud.</p>
                <x-adjuntar-archivo opcional />
                @if ($funcionarios)
                    <div class="mb-5">
                        <label class="flex min-h-11 items-center gap-3 font-semibold">
                            <input type="checkbox" name="autorizado_por_sostenedor" value="1" class="size-5" @checked(old('autorizado_por_sostenedor'))>
                            Ya fue autorizado por el sostenedor
                        </label>
                        <p class="text-sm text-ayuda">Solo para permisos de quien dirige la escuela. Exige adjuntar el respaldo y queda aprobado.</p>
                        @error('autorizado_por_sostenedor')
                            <p class="mt-1 text-sm font-semibold text-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </x-paso>

            <div class="flex flex-wrap gap-3">
                <x-boton data-guardar>Enviar solicitud</x-boton>
                <x-boton variante="secundario" :href="route('permisos-administrativos.index')">Cancelar</x-boton>
            </div>
        </form>
    @endif
</x-layouts.app>
