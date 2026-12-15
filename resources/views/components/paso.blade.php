{{-- Paso de un formulario con data-pasos. Sin JavaScript se muestran todos los pasos seguidos --}}
@props(['numero', 'total', 'titulo'])
<fieldset data-paso class="mb-6">
    <legend tabindex="-1" class="mb-4 text-xl font-semibold text-marino focus:outline-none">
        <span class="block text-sm font-normal text-ayuda">Paso {{ $numero }} de {{ $total }}</span>
        {{ $titulo }}
    </legend>
    {{ $slot }}
</fieldset>
