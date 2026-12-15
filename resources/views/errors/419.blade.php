<x-layouts.guest titulo="La página caducó">
    <div class="w-full max-w-md rounded-xl border border-borde bg-white p-8 text-center">
        <h1 class="mb-2 text-2xl font-semibold text-marino">La página caducó</h1>
        <p class="mb-6">Pasó mucho tiempo sin actividad y los datos no se guardaron. Vuelva a ingresar e intente nuevamente.</p>
        <x-boton :href="route('panel')">Volver al inicio</x-boton>
    </div>
</x-layouts.guest>
