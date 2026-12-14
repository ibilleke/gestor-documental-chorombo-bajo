<x-layouts.guest titulo="Acceso no permitido">
    <div class="w-full max-w-md rounded-xl border border-borde bg-white p-8 text-center">
        <h1 class="mb-2 text-2xl font-semibold text-marino">Acceso no permitido</h1>
        <p class="mb-6">No tiene permiso para ver esta página. Si la necesita para su trabajo, solicite el acceso a Administración.</p>
        <x-boton :href="route('panel')">Volver al inicio</x-boton>
    </div>
</x-layouts.guest>
