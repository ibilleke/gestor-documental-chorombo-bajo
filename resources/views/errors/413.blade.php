<x-layouts.guest titulo="Archivo demasiado grande">
    <div class="w-full max-w-md rounded-xl border border-borde bg-white p-8 text-center">
        <h1 class="mb-2 text-2xl font-semibold text-marino">El archivo es demasiado grande</h1>
        <p class="mb-6">El máximo es {{ App\Rules\ArchivoPermitido::MAXIMO_MB }} MB. Vuelva a la página anterior e intente con un archivo escaneado o fotografiado en menor calidad.</p>
        <x-boton :href="route('panel')">Volver al inicio</x-boton>
    </div>
</x-layouts.guest>
