<x-layouts.app titulo="Registrar en Convivencia" :migas="['Convivencia' => route('convivencia.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Registrar en Convivencia</h1>
    <x-franja-confidencial />

    <form method="POST" action="{{ route('convivencia.store') }}" enctype="multipart/form-data" data-pasos
        class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf

        <x-paso numero="1" total="2" titulo="Datos del registro">
            @if ($roles->count() > 1)
                <x-lista nombre="rol_id" etiqueta="Emitido como" vacio="Elija un rol" obligatorio :opciones="$roles->pluck('nombre', 'id')" />
            @endif
            @include('convivencia.campos', ['detalle' => null, 'documento' => null])
        </x-paso>

        <x-paso numero="2" total="2" titulo="Adjuntar archivo">
            <p class="mb-4">Si el documento está en papel, escanéelo en PDF o tómele una foto nítida antes de continuar.</p>
            <x-adjuntar-archivo />
        </x-paso>

        <div class="flex flex-wrap gap-3">
            <x-boton data-guardar>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('convivencia.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
