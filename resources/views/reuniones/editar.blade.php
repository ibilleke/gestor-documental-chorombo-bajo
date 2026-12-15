<x-layouts.app titulo="Editar reunión" :migas="['Reuniones comunales' => route('reuniones.index'), $documento->titulo => route('documentos.show', $documento)]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Editar reunión comunal</h1>

    <form method="POST" action="{{ route('reuniones.update', $documento) }}" class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @method('PUT')
        @include('reuniones.campos')
        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('documentos.show', $documento)">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
