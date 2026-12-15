<x-layouts.app titulo="Registrar reunión" :migas="['Reuniones comunales' => route('reuniones.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Registrar reunión comunal</h1>

    <form method="POST" action="{{ route('reuniones.store') }}" enctype="multipart/form-data" data-pasos
        class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf

        <x-paso numero="1" total="2" titulo="Datos de la reunión">
            @if ($roles->count() > 1)
                <x-lista nombre="rol_id" etiqueta="Emitido como" vacio="Elija un rol" obligatorio :opciones="$roles->pluck('nombre', 'id')" />
            @endif
            @include('reuniones.campos', ['documento' => null])
        </x-paso>

        <x-paso numero="2" total="2" titulo="Adjuntar archivo">
            <p class="mb-4">Minuta, orientaciones o presentación. Convierta las presentaciones a PDF antes de adjuntarlas. Los compromisos se agregan después, en el detalle.</p>
            <x-adjuntar-archivo />
        </x-paso>

        <div class="flex flex-wrap gap-3">
            <x-boton data-guardar>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('reuniones.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
