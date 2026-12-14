{{-- Botón que abre una confirmación (elemento dialog nativo) y, al aceptar, envía el formulario --}}
@props(['id', 'accion', 'boton', 'titulo', 'variante' => 'primario', 'metodo' => 'PUT', 'abierto' => false])
<x-boton type="button" :variante="$variante" data-abrir-modal="{{ $id }}">{{ $boton }}</x-boton>

<dialog id="{{ $id }}" @if ($abierto) data-abierto @endif aria-labelledby="{{ $id }}-titulo"
    class="m-auto w-full max-w-md rounded-xl border border-borde bg-white p-6 text-left text-texto backdrop:bg-marino/60">
    <h2 id="{{ $id }}-titulo" class="mb-2 text-xl font-semibold text-marino">{{ $titulo }}</h2>
    <form method="POST" action="{{ $accion }}">
        @csrf
        @method($metodo)
        <div class="mb-5">{{ $slot }}</div>
        <div class="flex flex-wrap justify-end gap-3">
            <x-boton type="button" variante="secundario" data-cerrar-modal>Cancelar</x-boton>
            <x-boton :variante="$variante">{{ $boton }}</x-boton>
        </div>
    </form>
</dialog>
